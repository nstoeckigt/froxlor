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
    'node_role' => 'Panel reverse proxy',
    'integrity_check' => 'Panel reverse proxy: ports and directories separate from the customer webserver',
    'integrity_node' => 'Node ":node": :problem',
    'integrity_no_certificate' => 'Node ":node": the panel reverse proxy uses a self-signed certificate, because the certificate of the node is switched off.',
    'port_http' => 'froxlor panel via :server (HTTP)',
    'port_https' => 'froxlor panel via :server (HTTPS)',
    'port_http_reason' => 'The froxlor panel on its own port, redirected to HTTPS.',
    'port_https_reason' => 'The froxlor panel on its own port, separate from the websites.',
    'problem_same_port' => 'HTTP and HTTPS of the panel cannot both use port :port.',
    'problem_web_port' => 'Port :port belongs to the customer webserver of this node; choose another port for the panel.',
    'problem_upstream' => 'The address of the panel must be http(s)://host[:port].',
    'problem_upstream_loop' => 'The address of the panel points to port :port of this proxy itself.',
    'problem_path' => 'The path ":path" must not contain "..".',
    'problem_shared_dir' => ':path lies in or contains :web, a directory of the customer webserver: panel and customer webserver never share directories.',
];
