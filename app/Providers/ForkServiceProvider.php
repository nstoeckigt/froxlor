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

namespace App\Providers;

use App\Fork\VersionCheckInterceptor;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;

/**
 * Runtime changes of the fork in the application shell (no upstream package is patched).
 */
class ForkServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Every request of Laravel's HTTP client (Http facade) to upstream's version server is
        // answered locally; see VersionCheckInterceptor.
        $this->app->make(HttpFactory::class)->globalMiddleware(
            $this->app->make(VersionCheckInterceptor::class)
        );
    }
}
