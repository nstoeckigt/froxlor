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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-user privacy choices of nstoeckigt/froxlor-privacy. A row exists only while the user
     * has Gravatar switched on (opt-in); revoking deletes it.
     */
    public function up(): void
    {
        Schema::create('nstoeckigt_privacy_preferences', function (Blueprint $table) {
            // the user's ULID; no foreign key: the users table of froxlor/core is not part of
            // the public API (the package removes the row on the User "deleted" event)
            $table->ulid('user_id')->primary();
            $table->boolean('gravatar')->default(false);
            $table->timestamp('gravatar_consented_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nstoeckigt_privacy_preferences');
    }
};
