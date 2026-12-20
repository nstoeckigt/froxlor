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

namespace Nstoeckigt\Privacy\Providers;

use Froxlor\Core\Http\Middleware\EnsureIsInstalled;
use Froxlor\Core\Models\User;
use Froxlor\Core\Support\PackageServiceProvider;
use Froxlor\UI\Pushable\UserDropdownLink;
use Froxlor\UI\Support\UI;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Nstoeckigt\Privacy\Http\Controllers\AvatarController;
use Nstoeckigt\Privacy\Http\Middleware\StripGravatarUrls;
use Nstoeckigt\Privacy\Support\Gravatar;

/**
 * Privacy defaults of the fork: Gravatar avatars only after each user's own opt-in.
 */
class PrivacyServiceProvider extends PackageServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'nstoeckigt-privacy');

        if (! $this->isEnabled()) {
            return;
        }

        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'nstoeckigt-privacy');

        // every page and Livewire update of the panel: no gravatar.com URL without opt-in
        $this->app->make(Router::class)->pushMiddlewareToGroup('web', StripGravatarUrls::class);

        Route::middleware(['web', 'auth', EnsureIsInstalled::class])
            ->prefix('profile/avatar')
            ->name('nstoeckigt-privacy.avatar.')
            ->group(function () {
                Route::get('/', [AvatarController::class, 'edit'])->name('edit');
                Route::put('/', [AvatarController::class, 'update'])->name('update');
            });

        UI::push('user', items: [
            UserDropdownLink::make('nstoeckigt-privacy-avatar')
                ->label(fn () => trans('nstoeckigt-privacy::generic.nav'))
                ->route(fn () => route('nstoeckigt-privacy.avatar.edit')),
        ]);

        // a deleted user's consent goes with the user
        User::deleted(fn (User $user) => Gravatar::disable($user));
    }
}
