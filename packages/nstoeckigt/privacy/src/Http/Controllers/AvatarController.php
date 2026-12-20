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

namespace Nstoeckigt\Privacy\Http\Controllers;

use Froxlor\Core\Http\Controllers\Controller;
use Froxlor\Core\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Nstoeckigt\Privacy\Support\Gravatar;

/**
 * The own avatar setting of every user (administrators and customers): Gravatar is off until
 * the user agrees to the privacy notice, and can be switched off again at any time.
 */
class AvatarController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('nstoeckigt-privacy::avatar', [
            'user' => $user,
            'consentedAt' => Gravatar::consentedAt($user),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($request->boolean('gravatar')) {
            $request->validate(
                ['consent' => ['accepted']],
                ['consent.accepted' => trans('nstoeckigt-privacy::generic.consent_required')],
            );
            Gravatar::enable($user);
            Audit::info('user "'.$user->email.'" enabled Gravatar avatars (consent to the privacy notice)');
            $status = ['success', trans('nstoeckigt-privacy::generic.enabled')];
        } else {
            Gravatar::disable($user);
            Audit::info('user "'.$user->email.'" disabled Gravatar avatars');
            $status = ['success', trans('nstoeckigt-privacy::generic.disabled')];
        }

        return redirect()->route('nstoeckigt-privacy.avatar.edit')->with('status', $status);
    }
}
