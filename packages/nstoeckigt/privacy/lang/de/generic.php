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
    'nav' => 'Avatar & Datenschutz',
    'title' => 'Avatar & Datenschutz',
    'back' => 'Zurück zum Profil',
    'state_off' => 'Gravatar ist ausgeschaltet. Ihr Avatar zeigt Ihre Initialen, und von gravatar.com wird nichts geladen.',
    'state_on' => 'Gravatar ist eingeschaltet (zugestimmt am :date). Ihr Avatar wird von gravatar.com geladen.',
    'notice_title' => 'Datenschutzhinweis',
    'notice' => 'Wenn Sie Gravatar einschalten, lädt Ihr Browser bei jedem Seitenaufruf des Panels Ihren Avatar von gravatar.com, einem Dienst der Automattic Inc. (USA). Dabei werden Ihre IP-Adresse, Browserdaten (etwa User-Agent und Sprache) und ein MD5-Hash Ihrer E-Mail-Adresse an Automattic übermittelt; solche Hashes lassen sich oft auf die E-Mail-Adresse zurückführen. Automattic kann diese Daten in den USA verarbeiten.',
    'notice_voluntary' => 'Das Einschalten ist freiwillig. Ohne Ihre Einwilligung wird nichts von gravatar.com abgerufen. Sie können Ihre Einwilligung jederzeit auf dieser Seite mit Wirkung für die Zukunft widerrufen.',
    'consent' => 'Ich habe den Datenschutzhinweis gelesen und bin einverstanden, dass mein Avatar von gravatar.com geladen wird.',
    'consent_required' => 'Bitte bestätigen Sie den Datenschutzhinweis, um Gravatar einzuschalten.',
    'enable' => 'Gravatar einschalten',
    'disable' => 'Gravatar ausschalten (Einwilligung widerrufen)',
    'enabled' => 'Gravatar ist eingeschaltet.',
    'disabled' => 'Gravatar ist ausgeschaltet. Von gravatar.com wird nichts mehr geladen.',
];
