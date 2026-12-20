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

namespace Nstoeckigt\PanelProxy\Support;

use Froxlor\Core\Models\Node;
use Froxlor\Core\Services\Node\Setup\ServiceSettings;
use Froxlor\Core\Support\NodePorts;
use Froxlor\Web\Models\IpPort;
use Nstoeckigt\PanelProxy\NodeServices\ApachePanelProxyProvider;
use Nstoeckigt\PanelProxy\NodeServices\NginxPanelProxyProvider;
use Nstoeckigt\PanelProxy\NodeServices\PanelProxyProvider;
use Throwable;

/**
 * What the panel proxy of a node is (provider, settings) and what it must never touch: the ports
 * and directories of the customer webserver of froxlor/web (the lesson of the fork's v2 line:
 * panel and customer webserver never share configuration directories).
 */
final class PanelProxy
{
    public const PACKAGE = 'nstoeckigt/froxlor-panel-proxy';

    /** node role and service role of the package */
    public const ROLE = 'panel-proxy';

    /** @var array<int, class-string<PanelProxyProvider>> */
    public const PROVIDERS = [NginxPanelProxyProvider::class, ApachePanelProxyProvider::class];

    /**
     * Directories of the customer webserver on a node: the node settings of froxlor/web (read
     * with the defaults froxlor/web uses) and the directories of the distribution's web servers
     * that froxlor/web's nginx and Apache load their configuration from.
     */
    public const WEB_SETTINGS = [
        'web.config_dir' => '/etc/nginx/sites-enabled',
        'web.htpasswd_dir' => '/etc/froxlor/htpasswd',
        'web.ssl_dir' => '/etc/ssl/froxlor',
        'web.log_dir' => '/var/log/froxlor',
        'web.acme_challenge_dir' => '/var/www/froxlor-acme',
    ];

    public const WEB_FIXED_DIRS = ['/etc/nginx', '/etc/apache2', '/etc/froxlor-nginx', '/etc/froxlor-apache'];

    /**
     * The panel proxy provider chosen for the node, null when the node has none.
     */
    public static function provider(Node $node): ?PanelProxyProvider
    {
        if (! $node->hasRole(self::ROLE)) {
            return null;
        }
        // the provider the node service wizard chose for the service role (setup_selection)
        $key = ($node->setup_selection ?? [])[self::ROLE] ?? null;
        foreach (self::PROVIDERS as $class) {
            $provider = app($class);
            if ($provider->key() === $key) {
                return $provider;
            }
        }

        return null;
    }

    /**
     * The settings of the panel proxy of the node, null when the node has none or they are invalid.
     */
    public static function settings(Node $node, ?PanelProxyProvider $provider = null): ?ServiceSettings
    {
        $provider ??= self::provider($node);
        if ($provider === null) {
            return null;
        }
        try {
            return ServiceSettings::resolve($node, $provider);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The ports of the panel proxy for froxlor/firewall (NodePorts).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function ports(Node $node): array
    {
        $provider = self::provider($node);
        $settings = $provider ? self::settings($node, $provider) : null;
        if ($settings === null) {
            return [];
        }

        return [
            [
                'key' => 'http',
                'label' => trans('panel-proxy::generic.port_http', ['server' => $provider->label()]),
                'ports' => (string) $settings->integer('http_port'),
                'protocol' => 'tcp',
                'sources' => NodePorts::ANYWHERE,
                'recommended' => true,
                'reason' => trans('panel-proxy::generic.port_http_reason'),
            ],
            [
                'key' => 'https',
                'label' => trans('panel-proxy::generic.port_https', ['server' => $provider->label()]),
                'ports' => (string) $settings->integer('https_port'),
                'protocol' => 'tcp',
                'sources' => NodePorts::ANYWHERE,
                'recommended' => true,
                'reason' => trans('panel-proxy::generic.port_https_reason'),
            ],
        ];
    }

    /**
     * The panel host name for the certificate of the node (NodeCertificate::addNames()).
     *
     * @return array<int, string>
     */
    public static function certificateNames(Node $node): array
    {
        $settings = self::settings($node);
        if ($settings === null) {
            return [];
        }
        $hostname = strtolower($settings->string('hostname'));

        // a name without a dot (localhost) gets no certificate of Let's Encrypt
        return str_contains($hostname, '.') ? [$hostname] : [];
    }

    /**
     * Why the panel proxy cannot be set up on the node with these settings; empty when it can.
     *
     * @param  array{http_port: int, https_port: int, upstream: string, certificate_file: string, certificate_key_file: string}  $values
     * @return array<int, string>
     */
    public static function problems(Node $node, PanelProxyProvider $provider, array $values): array
    {
        $problems = [];
        $http = (int) $values['http_port'];
        $https = (int) $values['https_port'];

        if ($http === $https) {
            $problems[] = trans('panel-proxy::generic.problem_same_port', ['port' => $http]);
        }

        // the customer webserver: its IPs/ports (froxlor/web), and 80/443 on a web node in any case
        foreach (array_unique([$http, $https]) as $port) {
            if (in_array($port, self::webPorts($node), true)) {
                $problems[] = trans('panel-proxy::generic.problem_web_port', ['port' => $port]);
            }
        }

        // the proxy must not answer its own requests
        $upstream = self::parseUpstream($values['upstream']);
        if ($upstream === null) {
            $problems[] = trans('panel-proxy::generic.problem_upstream');
        } elseif (in_array($upstream['port'], [$http, $https], true) && self::isLocal($upstream['host'])) {
            $problems[] = trans('panel-proxy::generic.problem_upstream_loop', ['port' => $upstream['port']]);
        }

        foreach (['certificate_file', 'certificate_key_file'] as $name) {
            if (str_contains($values[$name], '..')) {
                $problems[] = trans('panel-proxy::generic.problem_path', ['path' => $values[$name]]);
            }
        }

        // never write into what the customer webserver reads or writes
        foreach ($provider->ownedPaths() as $own) {
            foreach (self::webDirectories($node) as $web) {
                if (self::overlaps($own, $web)) {
                    $problems[] = trans('panel-proxy::generic.problem_shared_dir', ['path' => $own, 'web' => $web]);
                }
            }
        }

        return array_values(array_unique($problems));
    }

    /**
     * @return array<int, int>
     */
    public static function webPorts(Node $node): array
    {
        $ports = $node->hasRole('web') ? [80, 443] : [];
        if (class_exists(IpPort::class)) {
            try {
                $ports = [...$ports, ...IpPort::query()->where('node_id', $node->getKey())->pluck('port')->map(fn ($port) => (int) $port)->all()];
            } catch (Throwable) {
                // froxlor/web installed but not migrated yet
            }
        }

        return array_values(array_unique($ports));
    }

    /**
     * @return array<int, string>
     */
    public static function webDirectories(Node $node): array
    {
        $dirs = self::WEB_FIXED_DIRS;
        foreach (self::WEB_SETTINGS as $path => $default) {
            $value = trim((string) $node->getSetting($path, Node::getTypeSetting($path, $default)));
            if ($value !== '') {
                $dirs[] = $value;
            }
        }

        return array_values(array_unique(array_map(fn (string $dir) => rtrim($dir, '/') ?: '/', $dirs)));
    }

    /**
     * Whether one path is the other or lies inside it (by path components).
     */
    public static function overlaps(string $a, string $b): bool
    {
        $a = rtrim($a, '/') ?: '/';
        $b = rtrim($b, '/') ?: '/';

        return $a === $b || $a === '/' || $b === '/' || str_starts_with($a, $b.'/') || str_starts_with($b, $a.'/');
    }

    /**
     * @return array{scheme: string, host: string, port: int}|null
     */
    public static function parseUpstream(string $url): ?array
    {
        if (! preg_match('~^(https?)://(\[[0-9A-Fa-f:.]+\]|[A-Za-z0-9.-]+)(?::([0-9]{1,5}))?/?$~D', $url, $m)) {
            return null;
        }
        $port = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : ($m[1] === 'https' ? 443 : 80);
        if ($port < 1 || $port > 65535) {
            return null;
        }

        return ['scheme' => $m[1], 'host' => strtolower($m[2]), 'port' => $port];
    }

    private static function isLocal(string $host): bool
    {
        return in_array($host, ['localhost', '[::1]', '[::]', '0.0.0.0'], true) || str_starts_with($host, '127.');
    }
}
