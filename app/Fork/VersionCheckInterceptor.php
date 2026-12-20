<?php

/*
 * SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
 * SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
 *
 * This file is part of the unofficial froxlor fork https://github.com/nstoeckigt/froxlor
 * (not maintained by the froxlor Team).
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

namespace App\Fork;

use Composer\InstalledVersions;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Client\Factory as HttpFactory;
use Psr\Http\Message\RequestInterface;
use Throwable;

/**
 * Guzzle middleware for Laravel's HTTP client (registered as global middleware by
 * App\Providers\ForkServiceProvider).
 *
 * upstream's version check (froxlor/core VersionCheck, @internal) asks
 * https://version.froxlor.org/froxlor/api/v3/<release>/testing. A fork build must not ask the
 * froxlor Team's server, so every request to that host is answered here, in the server's JSON
 * format ({error, message} or {has_latest, version, info}), without sending anything. All other
 * requests pass through unchanged.
 */
class VersionCheckInterceptor
{
    public const INTERCEPTED_HOST = 'version.froxlor.org';

    public const USER_AGENT = 'froxlor-fork-release-check';

    public function __construct(
        private readonly Config $config,
        private readonly HttpFactory $http,
    ) {}

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler) {
            if (! self::isIntercepted($request->getUri()->getHost())) {
                return $handler($request, $options);
            }

            return Create::promiseFor(new Response(
                200,
                ['Content-Type' => 'application/json'],
                json_encode($this->answer(), JSON_UNESCAPED_SLASHES)
            ));
        };
    }

    public static function isIntercepted(string $host): bool
    {
        return strtolower(rtrim($host, '.')) === self::INTERCEPTED_HOST;
    }

    /**
     * The answer in the format of upstream's version server. Never throws.
     *
     * @return array<string, mixed>
     */
    public function answer(): array
    {
        try {
            $mode = strtolower((string) $this->config->get('fork.version_check.mode', 'off'));

            return $mode === 'github' ? $this->githubAnswer() : $this->offAnswer();
        } catch (Throwable $e) {
            return self::error('Fork version check failed: '.$e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function offAnswer(): array
    {
        return [
            'has_latest' => true,
            'version' => $this->currentVersion(),
            'info' => 'Unofficial fork build of froxlor (nstoeckigt/froxlor): updates are published at '
                .$this->config->get('fork.version_check.releases_url', 'https://github.com/nstoeckigt/froxlor/releases')
                .', not by the froxlor Team.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function githubAnswer(): array
    {
        $api = (string) $this->config->get('fork.version_check.releases_api');
        $prefix = (string) $this->config->get('fork.version_check.tag_prefix', 'v3.');
        $includePrereleases = (bool) $this->config->get('fork.version_check.include_prereleases', false);
        $timeout = (int) $this->config->get('fork.version_check.timeout', 3);

        $apiHost = (string) parse_url($api, PHP_URL_HOST);
        if (! str_starts_with($api, 'https://') || $apiHost === '' || self::isIntercepted($apiHost)) {
            return self::error('Fork version check: FORK_RELEASES_API must be an https URL of the fork, got "'.$api.'".');
        }

        $current = $this->currentVersion();
        $currentComparable = self::comparable($current, $prefix);
        if ($currentComparable === null) {
            return self::error('Fork version check: the installed version "'.$current
                .'" is not a release version; set FORK_CURRENT_VERSION.');
        }

        // Generic user agent: no froxlor/upstream user agent, no installation data.
        $response = $this->http->withHeaders([
            'User-Agent' => self::USER_AGENT,
            'Accept' => 'application/vnd.github+json',
        ])->timeout($timeout)->connectTimeout($timeout)->get($api, ['per_page' => 100]);

        if (! $response->successful()) {
            return self::error('Fork version check: '.$api.' answered HTTP '.$response->status().'.');
        }

        $releases = $response->json();
        if (! is_array($releases) || ! array_is_list($releases)) {
            return self::error('Fork version check: unexpected answer from '.$api.'.');
        }

        $latest = null;
        foreach ($releases as $release) {
            if (! is_array($release) || ! empty($release['draft'])) {
                continue;
            }
            if (! $includePrereleases && ! empty($release['prerelease'])) {
                continue;
            }
            $tag = (string) ($release['tag_name'] ?? '');
            if (! str_starts_with($tag, $prefix)) {
                continue;
            }
            $version = self::comparable($tag, $prefix);
            if ($version === null) {
                continue;
            }
            if ($latest === null || version_compare($version, $latest['version'], '>')) {
                $latest = ['version' => $version, 'tag' => $tag, 'url' => (string) ($release['html_url'] ?? '')];
            }
        }

        if ($latest === null) {
            return [
                'has_latest' => true,
                'version' => $current,
                'info' => 'No fork release with tag prefix "'.$prefix.'" published yet at '.$api.'.',
            ];
        }

        if (version_compare($latest['version'], $currentComparable, '>')) {
            return [
                'has_latest' => false,
                'version' => $latest['version'],
                'info' => 'Fork release '.$latest['tag'].' is available'
                    .($latest['url'] !== '' ? ': '.$latest['url'] : '').'.',
            ];
        }

        return [
            'has_latest' => true,
            'version' => $current,
            'info' => 'This is the latest fork release (newest: '.$latest['tag'].').',
        ];
    }

    /**
     * Version of this installation: FORK_CURRENT_VERSION, else the Composer version of the
     * application (root package) - read through Composer, not through froxlor's @internal
     * FroxlorVersion.
     */
    private function currentVersion(): string
    {
        $configured = trim((string) $this->config->get('fork.version_check.current_version', ''));
        if ($configured !== '') {
            return $configured;
        }

        try {
            return (string) (InstalledVersions::getRootPackage()['pretty_version'] ?? 'unknown');
        } catch (Throwable) {
            return 'unknown';
        }
    }

    /**
     * Strip the tag prefix (if present) and a leading "v"; null if the rest is no release version.
     */
    private static function comparable(string $version, string $prefix): ?string
    {
        // The prefix (e.g. "v3.") is part of the version, so keep everything after a leading "v".
        if ($prefix !== '' && str_starts_with($version, $prefix)) {
            $version = substr($version, strlen(rtrim($prefix, '0123456789.')));
        }
        $version = ltrim($version, 'vV');

        return preg_match('/^\d+(\.\d+)+/', $version) === 1 ? $version : null;
    }

    /**
     * @return array{error: true, message: string}
     */
    private static function error(string $message): array
    {
        return ['error' => true, 'message' => $message];
    }
}
