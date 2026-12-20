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

namespace Nstoeckigt\PanelProxy\NodeServices;

/**
 * The panel on its own Apache instance (froxlor-panel-proxy-apache.service,
 * /etc/froxlor-panel-proxy-apache.conf), next to the customer webserver of froxlor/web (nginx on
 * 80/443, Apache per environment inside the jails). The distribution's apache2.service is kept from
 * starting at boot unless it runs: on a node with web.server=apache froxlor/web has already replaced
 * it by a unit that does nothing, on any other node it would take the ports of nginx.
 */
final class ApachePanelProxyProvider extends PanelProxyProvider
{
    public function server(): string
    {
        return 'apache';
    }

    public function label(): string
    {
        return 'Apache 2.4';
    }

    protected function serverPackages(): array
    {
        return ['apache2'];
    }

    protected function distributionUnit(): string
    {
        return 'apache2.service';
    }

    protected function testCommand(): array
    {
        return ['/usr/sbin/apache2', '-t', '-f', $this->configPath()];
    }

    protected function renderConfig(array $data): string
    {
        return self::clean(view('panel-proxy::apache.config', $data)->render());
    }

    protected function renderUnit(array $data): string
    {
        return self::clean(view('panel-proxy::apache.unit', $data)->render());
    }
}
