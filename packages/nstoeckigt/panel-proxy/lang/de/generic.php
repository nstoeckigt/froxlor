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

return [
    'node_role' => 'Panel-Reverse-Proxy',
    'integrity_check' => 'Panel-Reverse-Proxy: Ports und Verzeichnisse getrennt vom Kunden-Webserver',
    'integrity_node' => 'Node ":node": :problem',
    'integrity_no_certificate' => 'Node ":node": Der Panel-Reverse-Proxy nutzt ein selbstsigniertes Zertifikat, weil das Zertifikat des Nodes ausgeschaltet ist.',
    'port_http' => 'froxlor-Panel über :server (HTTP)',
    'port_https' => 'froxlor-Panel über :server (HTTPS)',
    'port_http_reason' => 'Das froxlor-Panel auf eigenem Port, weitergeleitet auf HTTPS.',
    'port_https_reason' => 'Das froxlor-Panel auf eigenem Port, getrennt von den Websites.',
    'problem_same_port' => 'HTTP und HTTPS des Panels können nicht beide Port :port nutzen.',
    'problem_web_port' => 'Port :port gehört zum Kunden-Webserver dieses Nodes; bitte einen anderen Port für das Panel wählen.',
    'problem_upstream' => 'Die Adresse des Panels muss http(s)://host[:port] lauten.',
    'problem_upstream_loop' => 'Die Adresse des Panels zeigt auf Port :port dieses Proxys selbst.',
    'problem_path' => 'Der Pfad ":path" darf kein ".." enthalten.',
    'problem_shared_dir' => ':path liegt in oder enthält :web, ein Verzeichnis des Kunden-Webservers: Panel und Kunden-Webserver teilen sich nie Verzeichnisse.',
];
