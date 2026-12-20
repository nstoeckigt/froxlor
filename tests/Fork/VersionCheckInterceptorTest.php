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

namespace Tests\Fork;

use Froxlor\Core\Services\Support\VersionCheck;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * No database needed: extends Laravel's TestCase directly instead of Tests\TestCase.
 */
class VersionCheckInterceptorTest extends TestCase
{
    private const UPSTREAM_URL = 'https://version.froxlor.org/froxlor/api/v3/3.0.0/testing';

    private const RELEASES_API = 'https://api.github.com/repos/nstoeckigt/froxlor/releases';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'fork.version_check.releases_api' => self::RELEASES_API,
            'fork.version_check.tag_prefix' => 'v3.',
            'fork.version_check.include_prereleases' => false,
            'fork.version_check.current_version' => '3.0.1',
        ]);
    }

    public function test_off_mode_answers_locally_without_network(): void
    {
        config(['fork.version_check.mode' => 'off']);
        Http::preventStrayRequests();

        // The upstream call as froxlor/core VersionCheck makes it.
        $response = Http::withHeader('User-Agent', 'Froxlor/3.0.1')->get(self::UPSTREAM_URL);

        $this->assertSame(200, $response->status());
        $this->assertTrue($response->json('has_latest'));
        $this->assertSame('3.0.1', $response->json('version'));
        $this->assertStringContainsString('https://github.com/nstoeckigt/froxlor/releases', $response->json('info'));
        $this->assertStringContainsString('not by the froxlor Team', $response->json('info'));
        Http::assertNothingSent();
    }

    public function test_unknown_mode_falls_back_to_off(): void
    {
        config(['fork.version_check.mode' => 'nonsense']);
        Http::preventStrayRequests();

        $this->assertTrue(Http::get(self::UPSTREAM_URL)->json('has_latest'));
        Http::assertNothingSent();
    }

    public function test_host_match_is_case_insensitive(): void
    {
        config(['fork.version_check.mode' => 'off']);
        Http::preventStrayRequests();

        $this->assertTrue(Http::get('https://VERSION.Froxlor.org./froxlor/api/v3/x/testing')->json('has_latest'));
        Http::assertNothingSent();
    }

    public function test_github_mode_reports_newer_release(): void
    {
        config(['fork.version_check.mode' => 'github']);
        Http::preventStrayRequests();
        Http::fake([self::RELEASES_API.'*' => Http::response([
            ['tag_name' => 'v3.0.5', 'draft' => false, 'prerelease' => true, 'html_url' => 'https://example.test/pre'],
            ['tag_name' => 'v3.0.3', 'draft' => false, 'prerelease' => false, 'html_url' => 'https://github.com/nstoeckigt/froxlor/releases/tag/v3.0.3'],
            ['tag_name' => 'v3.0.2', 'draft' => false, 'prerelease' => false, 'html_url' => ''],
            ['tag_name' => 'v3.0.9', 'draft' => true, 'prerelease' => false, 'html_url' => ''],
            ['tag_name' => 'v2.3.19+ss-1', 'draft' => false, 'prerelease' => false, 'html_url' => ''],
        ])]);

        $response = Http::get(self::UPSTREAM_URL);

        $this->assertFalse($response->json('has_latest'));
        $this->assertSame('3.0.3', $response->json('version'));
        $this->assertStringContainsString('releases/tag/v3.0.3', $response->json('info'));

        // Only GitHub was asked, with a generic user agent; nothing went to version.froxlor.org.
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), self::RELEASES_API)
            && $request->hasHeader('User-Agent', 'froxlor-fork-release-check'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'version.froxlor.org'));
    }

    public function test_github_mode_reports_up_to_date_on_equal_version(): void
    {
        config(['fork.version_check.mode' => 'github']);
        Http::preventStrayRequests();
        Http::fake([self::RELEASES_API.'*' => Http::response([
            ['tag_name' => 'v3.0.1', 'draft' => false, 'prerelease' => false, 'html_url' => ''],
            ['tag_name' => 'v3.0.0', 'draft' => false, 'prerelease' => false, 'html_url' => ''],
        ])]);

        $response = Http::get(self::UPSTREAM_URL);

        $this->assertTrue($response->json('has_latest'));
        $this->assertSame('3.0.1', $response->json('version'));
    }

    public function test_github_mode_returns_error_on_http_failure(): void
    {
        config(['fork.version_check.mode' => 'github']);
        Http::preventStrayRequests();
        Http::fake([self::RELEASES_API.'*' => Http::response(['message' => 'rate limited'], 403)]);

        $response = Http::get(self::UPSTREAM_URL);

        $this->assertSame(200, $response->status());
        $this->assertTrue($response->json('error'));
        $this->assertStringContainsString('403', $response->json('message'));
    }

    public function test_github_mode_returns_error_on_connection_failure(): void
    {
        config(['fork.version_check.mode' => 'github']);
        Http::preventStrayRequests();
        Http::fake([self::RELEASES_API.'*' => Http::failedConnection()]);

        $response = Http::get(self::UPSTREAM_URL);

        $this->assertTrue($response->json('error'));
        $this->assertIsString($response->json('message'));
    }

    public function test_github_mode_returns_error_for_development_version(): void
    {
        config(['fork.version_check.mode' => 'github', 'fork.version_check.current_version' => '3.x-dev']);
        Http::preventStrayRequests();

        $response = Http::get(self::UPSTREAM_URL);

        $this->assertTrue($response->json('error'));
        Http::assertNothingSent();
    }

    public function test_github_mode_refuses_the_intercepted_host_as_releases_api(): void
    {
        config([
            'fork.version_check.mode' => 'github',
            'fork.version_check.releases_api' => 'https://version.froxlor.org/releases',
        ]);
        Http::preventStrayRequests();

        $response = Http::get(self::UPSTREAM_URL);

        $this->assertTrue($response->json('error'));
        Http::assertNothingSent();
    }

    /**
     * End to end with upstream's (@internal) caller; only the test uses it, the fork code does not.
     */
    public function test_upstream_version_check_gets_the_local_answers(): void
    {
        Http::preventStrayRequests();

        config(['fork.version_check.mode' => 'off']);
        $this->assertSame(0, VersionCheck::checkVersion()['code']);

        config(['fork.version_check.mode' => 'github']);
        Http::fake([self::RELEASES_API.'*' => Http::response([
            ['tag_name' => 'v3.1.0', 'draft' => false, 'prerelease' => false, 'html_url' => ''],
        ])]);
        $this->assertSame(['code' => 1, 'msg' => '3.1.0'], VersionCheck::checkVersion());

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'version.froxlor.org'));
    }

    public function test_other_hosts_are_not_intercepted(): void
    {
        config(['fork.version_check.mode' => 'off']);
        Http::fake([
            'packages.froxlor.org/*' => Http::response(['packages' => []]),
            'froxlor.org/*' => Http::response(['site' => true]),
        ]);

        $this->assertSame(['packages' => []], Http::get('https://packages.froxlor.org/packages.json')->json());
        $this->assertSame(['site' => true], Http::get('https://froxlor.org/version.json')->json());
        Http::assertSentCount(2);
    }
}
