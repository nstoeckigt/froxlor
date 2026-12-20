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

namespace Nstoeckigt\PanelProxy\Providers;

use Froxlor\Core\Events\Node\NodeCertificateRenewed;
use Froxlor\Core\Events\Node\NodeSetupSucceeded;
use Froxlor\Core\Models\Node;
use Froxlor\Core\Services\Node\Setup\NodeServiceContext;
use Froxlor\Core\Services\Node\Setup\NodeServiceRegistry;
use Froxlor\Core\Support\Audit;
use Froxlor\Core\Support\IntegrityChecks;
use Froxlor\Core\Support\ManagedFiles;
use Froxlor\Core\Support\NodeCertificate;
use Froxlor\Core\Support\NodePorts;
use Froxlor\Core\Support\NodeRoles;
use Froxlor\Core\Support\NodeUninstall;
use Froxlor\Core\Support\PackageServiceProvider;
use Illuminate\Support\Facades\Event;
use Nstoeckigt\PanelProxy\NodeServices\ApachePanelProxyProvider;
use Nstoeckigt\PanelProxy\NodeServices\NginxPanelProxyProvider;
use Nstoeckigt\PanelProxy\NodeServices\PanelProxyProvider;
use Nstoeckigt\PanelProxy\Support\PanelProxy;

/**
 * Service separation of the fork (v2: system.enable_service_ports / panel_webserver): the panel
 * on its own web server instance and ports of a node, nginx or Apache, separate from the customer
 * webserver of froxlor/web. A node gets it with the node role "panel-proxy"; the node service
 * wizard picks the web server (provider) and its settings.
 */
class PanelProxyServiceProvider extends PackageServiceProvider
{
    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'panel-proxy');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'panel-proxy');

        // node role (registered even while disabled, so nodes keep their role assignment)
        NodeRoles::register(PanelProxy::ROLE, fn () => trans('panel-proxy::generic.node_role'), [PanelProxy::ROLE]);
        // its ports for froxlor/firewall (only asked while the package is enabled)
        NodePorts::register($this->packageName(), fn (Node $node, ?string $panelAddress) => PanelProxy::ports($node));

        if (! $this->isEnabled()) {
            return;
        }

        // the panel host name is part of the node certificate (HTTP-01 through froxlor/web's
        // challenge directory on a web node, acme.sh on port 80 otherwise)
        NodeCertificate::addNames(fn (Node $node) => PanelProxy::certificateNames($node));

        // a new node certificate: only the panel instance is reloaded (its prepare script links it)
        Event::listen(NodeCertificateRenewed::class, function (NodeCertificateRenewed $event) {
            $provider = PanelProxy::provider($event->node);
            if ($provider !== null && $event->node->adapter()->exec('systemctl reload '.escapeshellarg($provider->unitName())) === false) {
                Audit::warning('panel reverse proxy of node "'.$event->node->name.'" could not be reloaded for the new certificate');
            }
        });

        // the files the node setup wrote, for the drift check of the node (ManagedFiles)
        Event::listen(NodeSetupSucceeded::class, fn (NodeSetupSucceeded $event) => self::trackFiles($event->node));

        // settings of froxlor/web can change after the setup: the check shows overlaps then
        IntegrityChecks::register('panel-proxy.separation', 'panel-proxy::generic.integrity_check',
            [self::class, 'integrityProblems'], null, $this->packageName());
    }

    public function registerNodeServices(NodeServiceRegistry $registry): void
    {
        if ($this->isEnabled()) {
            $registry->register(NginxPanelProxyProvider::class);
            $registry->register(ApachePanelProxyProvider::class);
        }
    }

    /**
     * Uninstall: without purge the instances keep running unmanaged; with purge their files are
     * removed and the units stopped (the distribution packages stay installed).
     */
    public function uninstalling(bool $purge): void
    {
        NodeUninstall::run(PanelProxy::ROLE, [PanelProxy::ROLE], $purge, function (Node $node) {
            $providers = [app(NginxPanelProxyProvider::class), app(ApachePanelProxyProvider::class)];
            $units = implode(' ', array_map(fn (PanelProxyProvider $provider) => $provider->unitName(), $providers));

            return [
                'paths' => array_merge(...array_map(fn (PanelProxyProvider $provider) => $provider->purgePaths(), $providers)),
                // the units stay loaded after their files are gone, so they can still be stopped
                'commands' => ['systemctl stop '.$units.' 2>/dev/null; systemctl daemon-reload'],
            ];
        });
    }

    /**
     * Reports the files of the panel instance of the node to ManagedFiles (part "panel-proxy"),
     * none when the node has no panel proxy (any more).
     */
    public static function trackFiles(Node $node): void
    {
        $provider = PanelProxy::provider($node);
        try {
            $files = $provider ? $provider->files(NodeServiceContext::forNode($node, $provider)) : [];
        } catch (\Throwable $e) {
            report($e);
            $files = [];
        }
        ManagedFiles::replace($node, PanelProxy::ROLE, $files);
    }

    /**
     * @return array<int, string>
     */
    public static function integrityProblems(): array
    {
        $problems = [];
        foreach (Node::query()->withRole(PanelProxy::ROLE)->get() as $node) {
            $provider = PanelProxy::provider($node);
            $settings = $provider ? PanelProxy::settings($node, $provider) : null;
            if ($settings === null) {
                continue;
            }
            $values = [];
            foreach (['http_port', 'https_port'] as $name) {
                $values[$name] = $settings->integer($name);
            }
            foreach (['upstream', 'certificate_file', 'certificate_key_file'] as $name) {
                $values[$name] = $settings->string($name);
            }
            foreach (PanelProxy::problems($node, $provider, $values) as $problem) {
                $problems[] = trans('panel-proxy::generic.integrity_node', ['node' => $node->name, 'problem' => $problem]);
            }
            if (! $node->getSetting('node.certificate', Node::getTypeSetting('node.certificate', false))
                && $settings->string('certificate_file') === PanelProxyProvider::NODE_CERTIFICATE) {
                $problems[] = trans('panel-proxy::generic.integrity_no_certificate', ['node' => $node->name]);
            }
        }

        return $problems;
    }
}
