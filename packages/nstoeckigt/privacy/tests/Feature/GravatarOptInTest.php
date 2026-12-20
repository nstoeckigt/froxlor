<?php

/*
 * SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
 * SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
 *
 * This file is part of nstoeckigt/froxlor-privacy, an unofficial extension package for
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

namespace Nstoeckigt\Privacy\Tests\Feature;

use Froxlor\Core\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Nstoeckigt\Privacy\Support\Gravatar;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GravatarOptInTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // the CSRF check is only skipped automatically with APP_ENV=testing
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function admin(): User
    {
        return User::query()->where('email', config('dev.email'))->firstOrFail();
    }

    private function customer(): User
    {
        return User::query()->where('email', 'dev2@froxlor.org')->firstOrFail();
    }

    private function gravatarUrl(User $user): string
    {
        return 'https://www.gravatar.com/avatar/'.md5(strtolower(trim($user->email)));
    }

    public static function users(): array
    {
        return [
            'administrator' => ['admin'],
            'customer' => ['customer'],
        ];
    }

    #[DataProvider('users')]
    public function test_gravatar_is_off_by_default(string $who): void
    {
        $user = $this->{$who}();
        $this->assertFalse(Gravatar::enabledFor($user));

        $html = $this->actingAs($user)->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsStringIgnoringCase('gravatar.com', $html);
        // the navbar falls back to the initials
        $this->assertStringContainsString("src: ''", $html);
        $this->assertStringContainsString("fallback: '".$user->acronym."'", $html);

        $this->actingAs($user)->get(route('nstoeckigt-privacy.avatar.edit'))->assertOk()
            ->assertSee(trans('nstoeckigt-privacy::generic.state_off'))
            ->assertDontSee('gravatar.com/avatar');
    }

    #[DataProvider('users')]
    public function test_opt_in_needs_consent_and_shows_the_gravatar(string $who): void
    {
        $user = $this->{$who}();

        $this->actingAs($user)->put(route('nstoeckigt-privacy.avatar.update'), ['gravatar' => '1'])
            ->assertSessionHasErrors('consent');
        $this->assertFalse(Gravatar::enabledFor($user));

        $this->actingAs($user)->put(route('nstoeckigt-privacy.avatar.update'), ['gravatar' => '1', 'consent' => '1'])
            ->assertRedirect(route('nstoeckigt-privacy.avatar.edit'))
            ->assertSessionHasNoErrors();
        $this->assertTrue(Gravatar::enabledFor($user));
        $this->assertNotNull(Gravatar::consentedAt($user));

        $this->actingAs($user)->get('/')->assertOk()->assertSee($this->gravatarUrl($user), false);
    }

    #[DataProvider('users')]
    public function test_opt_out_revokes_the_consent(string $who): void
    {
        $user = $this->{$who}();
        Gravatar::enable($user);
        $this->actingAs($user)->get('/')->assertOk()->assertSee($this->gravatarUrl($user), false);

        $this->actingAs($user)->put(route('nstoeckigt-privacy.avatar.update'), ['gravatar' => '0'])
            ->assertRedirect(route('nstoeckigt-privacy.avatar.edit'));

        $this->assertFalse(Gravatar::enabledFor($user));
        $this->assertSame(0, DB::table(Gravatar::TABLE)->where('user_id', $user->getKey())->count());
        $html = $this->actingAs($user)->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsStringIgnoringCase('gravatar.com', $html);
    }

    public function test_the_opt_in_form_shows_the_privacy_notice_in_english(): void
    {
        app()->setLocale('en');
        $this->actingAs($this->admin())->get(route('nstoeckigt-privacy.avatar.edit'))->assertOk()
            ->assertSee('Privacy notice')
            ->assertSee('gravatar.com, a service of Automattic Inc. (USA)')
            ->assertSee('IP address')
            ->assertSee('MD5 hash of your e-mail address')
            ->assertSee('can often be traced back')
            ->assertSee('voluntary')
            ->assertSee('revoke your consent at any time')
            ->assertSee('name="consent"', false);
    }

    public function test_the_opt_in_form_shows_the_privacy_notice_in_german(): void
    {
        // froxlor/core ships only English so far, so the user's locale cannot select German yet:
        // render the form with the German locale directly
        $user = $this->admin();
        $this->actingAs($user);
        app()->setLocale('de');
        $html = view('nstoeckigt-privacy::avatar', ['user' => $user, 'consentedAt' => null, 'errors' => new ViewErrorBag])->render();

        foreach (['Datenschutzhinweis', 'gravatar.com, einem Dienst der Automattic Inc. (USA)', 'IP-Adresse',
            'MD5-Hash Ihrer E-Mail-Adresse', 'oft auf die E-Mail-Adresse zurückführen', 'freiwillig',
            'jederzeit auf dieser Seite mit Wirkung für die Zukunft widerrufen', 'Gravatar einschalten'] as $text) {
            $this->assertStringContainsString(e($text), $html);
        }
        $this->assertStringContainsString('name="consent"', $html);
    }

    public function test_only_the_own_avatar_of_an_opted_in_viewer_survives(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        [$own] = Gravatar::hashes($admin);
        [$other] = Gravatar::hashes($customer);
        $content = "src: 'https://www.gravatar.com/avatar/{$own}?d=identicon&amp;s=64' "
            .json_encode(['html' => "https://secure.gravatar.com/avatar/{$other}?s=64"])
            ." <img src=\"//gravatar.com/avatar/{$own}\">";

        // nobody opted in: everything goes, also JSON-escaped (Livewire) and protocol-relative URLs
        $this->assertStringNotContainsString('gravatar.com', Gravatar::strip($content, $admin));
        $this->assertStringNotContainsString('gravatar.com', Gravatar::strip($content, null));

        // the viewer opted in: only the viewer's own avatar stays
        Gravatar::enable($admin);
        Gravatar::enable($customer);
        $stripped = Gravatar::strip($content, $admin);
        $this->assertStringContainsString("https://www.gravatar.com/avatar/{$own}?d=identicon&amp;s=64", $stripped);
        $this->assertStringContainsString("//gravatar.com/avatar/{$own}", $stripped);
        $this->assertStringNotContainsString($other, $stripped);
    }

    public function test_deleting_a_user_removes_the_consent(): void
    {
        $user = User::query()->create([
            'first_name' => 'Gravatar',
            'last_name' => 'Optin',
            'email' => 'gravatar-'.str()->ulid().'@froxlor.test',
            'password' => 'Correct-Password-1',
        ]);
        Gravatar::enable($user);
        $this->assertTrue(Gravatar::enabledFor($user));

        $user->delete();

        $this->assertSame(0, DB::table(Gravatar::TABLE)->where('user_id', $user->getKey())->count());
    }

    public function test_the_page_is_in_the_user_menu(): void
    {
        $this->actingAs($this->customer())->get('/')->assertOk()
            ->assertSee(route('nstoeckigt-privacy.avatar.edit'), false)
            ->assertSee(trans('nstoeckigt-privacy::generic.nav'));
    }
}
