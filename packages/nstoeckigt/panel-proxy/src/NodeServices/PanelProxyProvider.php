<?php

/*
 * SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
 * SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
 *
 * This file is part of nstoeckigt/froxlor-panel-proxy, an unofficial extension package for
 * froxlor maintained in the fork https://github.com/nstoeckigt/froxlor (not by the froxlor Team).
 *
 * This library is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version, with the froxlor
 * Extension Package Exception (see LICENSE-EXCEPTION).
 *
 * This library is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU
 * Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public
 * License along with this library. If not, see
 * <https://www.gnu.org/licenses/>.
 */

namespace Nstoeckigt\PanelProxy\NodeServices;

use Froxlor\Core\Models\Node;
use Froxlor\Core\Services\Node\Setup\NodeServiceContext;
use Froxlor\Core\Services\Node\Setup\Providers\PackagedServiceProvider;
use Froxlor\Core\Services\Node\Setup\ProvidesNodeDefaults;
use Froxlor\Core\Services\Node\Setup\ServicePlan;
use Froxlor\Core\Services\Node\Setup\SettingDefinition;
use InvalidArgumentException;
use Nstoeckigt\PanelProxy\Support\PanelProxy;

/**
 * The froxlor panel on its own web server instance of the node, separate from the customer
 * webserver of froxlor/web: an own systemd unit with one configuration file directly in /etc (the
 * node setup only writes into existing directories), reverse proxying to the panel (by default the
 * panel container on 127.0.0.1:8000). HTTP on its own port redirects to HTTPS on its own port.
 *
 * The TLS certificate is the node certificate of froxlor (the panel host name is added to it); a
 * small prepare script links it, or the snakeoil certificate of the distribution until there is one,
 * into the runtime directory of the instance before every start and reload.
 */
abstract class PanelProxyProvider extends PackagedServiceProvider implements ProvidesNodeDefaults
{
    public const HOSTNAME_PATTERN = '/^(?=.{1,253}$)[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$/D';

    public const UPSTREAM_PATTERN = '~^https?://(\[[0-9A-Fa-f:.]+\]|[A-Za-z0-9.-]+)(:[0-9]{1,5})?/?$~D';

    public const FILE_PATTERN = '~^/[A-Za-z0-9._/-]+$~D';

    public const SNAKEOIL_CERTIFICATE = '/etc/ssl/certs/ssl-cert-snakeoil.pem';

    public const SNAKEOIL_KEY = '/etc/ssl/private/ssl-cert-snakeoil.key';

    /**
     * TODO(public-api): the location of the node certificate is NodeCertificate::DIR /
     * NodeCertificate::paths(), which are not #[PublicApi]; see docs/fork-v3-porting.md, "Gaps in
     * the public API". Until then they are setting defaults the administration can change.
     */
    public const NODE_CERTIFICATE = '/etc/ssl/froxlor-node/fullchain.pem';

    public const NODE_CERTIFICATE_KEY = '/etc/ssl/froxlor-node/privkey.pem';

    /** "nginx" or "apache" */
    abstract public function server(): string;

    /** Name of the web server for people. */
    abstract public function label(): string;

    /** The distribution packages of the web server. */
    abstract protected function serverPackages(): array;

    /** The systemd unit of the distribution's own instance of that web server. */
    abstract protected function distributionUnit(): string;

    /** The configuration test of the instance. */
    abstract protected function testCommand(): array;

    /**
     * @param  array<string, mixed>  $data
     */
    abstract protected function renderConfig(array $data): string;

    /**
     * @param  array<string, mixed>  $data
     */
    abstract protected function renderUnit(array $data): string;

    /** Directory below /var/lib the instance keeps temporary files in, null when it needs none. */
    protected function stateDir(): ?string
    {
        return null;
    }

    public function key(): string
    {
        return PanelProxy::PACKAGE.':'.$this->server();
    }

    public function role(): string
    {
        return PanelProxy::ROLE;
    }

    public function package(): string
    {
        return PanelProxy::PACKAGE;
    }

    public function revision(): string
    {
        return '1';
    }

    public function settings(): array
    {
        return [
            'hostname' => SettingDefinition::text('localhost', self::HOSTNAME_PATTERN),
            'http_port' => SettingDefinition::integer(8080, 1, 65535),
            'https_port' => SettingDefinition::integer(8043, 1, 65535),
            // off: HTTP is proxied as well instead of redirected to HTTPS
            'http_redirect' => SettingDefinition::boolean(true),
            'upstream' => SettingDefinition::text('http://127.0.0.1:8000', self::UPSTREAM_PATTERN),
            'certificate_file' => SettingDefinition::text(self::NODE_CERTIFICATE, self::FILE_PATTERN),
            'certificate_key_file' => SettingDefinition::text(self::NODE_CERTIFICATE_KEY, self::FILE_PATTERN),
        ];
    }

    /**
     * The panel host name defaults to the host name of the node.
     */
    public function nodeDefaults(Node $node): array
    {
        $hostname = strtolower((string) $node->hostname);

        return preg_match(self::HOSTNAME_PATTERN, $hostname) ? ['hostname' => $hostname] : [];
    }

    public function unitName(): string
    {
        return 'froxlor-panel-proxy-'.$this->server().'.service';
    }

    public function configPath(): string
    {
        return '/etc/froxlor-panel-proxy-'.$this->server().'.conf';
    }

    public function unitPath(): string
    {
        return '/etc/systemd/system/'.$this->unitName();
    }

    public function preparePath(): string
    {
        return '/etc/froxlor-panel-proxy-'.$this->server().'-prepare.sh';
    }

    public function runtimeDir(): string
    {
        return '/run/froxlor-panel-proxy-'.$this->server();
    }

    /**
     * Everything the instance writes or owns on the node (configuration, unit, runtime and state
     * directories); none of it may be or lie in a directory of the customer webserver.
     *
     * @return array<int, string>
     */
    public function ownedPaths(): array
    {
        return array_values(array_filter([
            $this->configPath(),
            $this->unitPath(),
            $this->preparePath(),
            $this->runtimeDir(),
            $this->stateDir(),
        ]));
    }

    /**
     * Paths removed from the node when the package is uninstalled with purge.
     *
     * @return array<int, string>
     */
    public function purgePaths(): array
    {
        return [...$this->ownedPaths(), '/etc/systemd/system/multi-user.target.wants/'.$this->unitName()];
    }

    protected function packages(NodeServiceContext $context): array
    {
        // ssl-cert: the snakeoil certificate until the node certificate is issued
        return [...$this->serverPackages(), 'ssl-cert'];
    }

    protected function units(NodeServiceContext $context): array
    {
        return [$this->unitName()];
    }

    protected function onChange(): string
    {
        // only the instance of the panel is reloaded, never the customer webserver
        return 'reload';
    }

    /**
     * Refuses settings that would mix the panel with the customer webserver: the node service
     * wizard shows the message as the reason the services cannot be planned, nothing is stored.
     */
    protected function configure(ServicePlan $plan, NodeServiceContext $context): ServicePlan
    {
        $node = Node::query()->find($context->nodeId);
        if ($node !== null && ($problems = PanelProxy::problems($node, $this, $this->values($context))) !== []) {
            throw new InvalidArgumentException(implode(' ', $problems));
        }

        foreach ($this->files($context) as $path => $content) {
            $plan = $plan->config($path, $content);
        }
        $plan = $plan
            ->validateCommand(['/usr/bin/systemctl', 'daemon-reload'])
            ->validateCommand(['/bin/sh', $this->preparePath()])
            ->validateCommand($this->testCommand());

        // the distribution's own instance must not start at boot (it would take ports 80/443) unless
        // it is in use: on a web node froxlor/web manages it, the panel proxy never touches it there
        if (! $this->distributionUnitInUse($context)) {
            $unit = $this->distributionUnit();
            $plan = $plan->validateCommand(['/bin/sh', '-c',
                'systemctl is-active --quiet '.$unit.' || systemctl disable --quiet '.$unit.' 2>/dev/null || true']);
        }

        return $plan;
    }

    /**
     * The files the setup writes (path => content), for the drift check of froxlor (ManagedFiles).
     *
     * @return array<string, string>
     */
    public function files(NodeServiceContext $context): array
    {
        $data = $this->templateData($context);

        return [
            $this->configPath() => $this->renderConfig($data),
            $this->unitPath() => $this->renderUnit($data),
            $this->preparePath() => $this->renderPrepare($data),
        ];
    }

    protected function distributionUnitInUse(NodeServiceContext $context): bool
    {
        return false;
    }

    /**
     * @return array{hostname: string, http_port: int, https_port: int, http_redirect: bool, upstream: string, certificate_file: string, certificate_key_file: string}
     */
    protected function values(NodeServiceContext $context): array
    {
        $settings = $context->settings;

        return [
            'hostname' => strtolower($settings->string('hostname')),
            'http_port' => $settings->integer('http_port'),
            'https_port' => $settings->integer('https_port'),
            'http_redirect' => $settings->boolean('http_redirect'),
            'upstream' => rtrim($settings->string('upstream'), '/'),
            'certificate_file' => $settings->string('certificate_file'),
            'certificate_key_file' => $settings->string('certificate_key_file'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function templateData(NodeServiceContext $context): array
    {
        $values = $this->values($context);
        $upstream = PanelProxy::parseUpstream($values['upstream']) ?? throw new InvalidArgumentException('Invalid upstream of the panel.');

        return $values + [
            'upstream_scheme' => $upstream['scheme'],
            'upstream_host' => $upstream['host'],
            'upstream_port' => $upstream['port'],
            'https_url' => 'https://'.$values['hostname'].($values['https_port'] === 443 ? '' : ':'.$values['https_port']),
            'server' => $this->server(),
            'label' => $this->label(),
            'unit' => $this->unitName(),
            'config' => $this->configPath(),
            'prepare' => $this->preparePath(),
            'runtime_dir' => $this->runtimeDir(),
            'state_dir' => $this->stateDir(),
            'tls_certificate' => $this->runtimeDir().'/tls.crt',
            'tls_key' => $this->runtimeDir().'/tls.key',
            'snakeoil_certificate' => self::SNAKEOIL_CERTIFICATE,
            'snakeoil_key' => self::SNAKEOIL_KEY,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function renderPrepare(array $data): string
    {
        return self::clean(view('panel-proxy::shared.prepare', $data)->render());
    }

    /**
     * Rendered template without the blank lines the template comments leave.
     */
    protected static function clean(string $rendered): string
    {
        return preg_replace("/\n{3,}/", "\n\n", trim($rendered))."\n";
    }
}
