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

return [
    'nav' => 'Avatar & privacy',
    'title' => 'Avatar & privacy',
    'back' => 'Back to the profile',
    'state_off' => 'Gravatar is off. Your avatar shows your initials, and nothing is loaded from gravatar.com.',
    'state_on' => 'Gravatar is on (you agreed on :date). Your avatar is loaded from gravatar.com.',
    'notice_title' => 'Privacy notice',
    'notice' => 'If you switch Gravatar on, your browser loads your avatar from gravatar.com, a service of Automattic Inc. (USA), on every page view of the panel. This transmits your IP address, browser data (such as user agent and language) and an MD5 hash of your e-mail address to Automattic; such hashes can often be traced back to the e-mail address. Automattic may process these data in the USA.',
    'notice_voluntary' => 'Switching Gravatar on is voluntary. Without your consent nothing is requested from gravatar.com. You can revoke your consent at any time on this page with effect for the future.',
    'consent' => 'I have read the privacy notice and agree that my avatar is loaded from gravatar.com.',
    'consent_required' => 'Please confirm the privacy notice to switch Gravatar on.',
    'enable' => 'Switch Gravatar on',
    'disable' => 'Switch Gravatar off (revoke consent)',
    'enabled' => 'Gravatar is switched on.',
    'disabled' => 'Gravatar is switched off. Nothing is loaded from gravatar.com any more.',
];
