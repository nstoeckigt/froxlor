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

use Froxlor\Core\Models\Node;
use Froxlor\Core\Services\Node\Setup\NodeServiceContext;

/**
 * The panel on its own nginx instance (froxlor-panel-proxy-nginx.service,
 * /etc/froxlor-panel-proxy-nginx.conf). The customer webserver of froxlor/web is the nginx of the
 * distribution (nginx.service, /etc/nginx): a different unit with different files.
 */
final class NginxPanelProxyProvider extends PanelProxyProvider
{
    public function server(): string
    {
        return 'nginx';
    }

    public function label(): string
    {
        return 'nginx';
    }

    protected function serverPackages(): array
    {
        return ['nginx'];
    }

    protected function distributionUnit(): string
    {
        return 'nginx.service';
    }

    protected function stateDir(): ?string
    {
        return '/var/lib/froxlor-panel-proxy-nginx';
    }

    protected function testCommand(): array
    {
        return ['/usr/sbin/nginx', '-t', '-q', '-c', $this->configPath()];
    }

    /**
     * On a web node nginx.service is the customer webserver of froxlor/web: never touched here.
     */
    protected function distributionUnitInUse(NodeServiceContext $context): bool
    {
        return (bool) Node::query()->find($context->nodeId)?->hasRole('web');
    }

    protected function renderConfig(array $data): string
    {
        return self::clean(view('panel-proxy::nginx.config', $data)->render());
    }

    protected function renderUnit(array $data): string
    {
        return self::clean(view('panel-proxy::nginx.unit', $data)->render());
    }
}
