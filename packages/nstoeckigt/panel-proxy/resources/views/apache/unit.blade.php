{{--
    SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
    SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception

    Part of nstoeckigt/froxlor-panel-proxy, an unofficial froxlor extension package of the fork
    https://github.com/nstoeckigt/froxlor (not by the froxlor Team). Values are validated by the
    setting definitions of the provider before they get here, so they are written unescaped.
--}}
# managed by froxlor (nstoeckigt/froxlor-panel-proxy), changes will be overwritten
# The froxlor panel on its own Apache instance. Not apache2.service (froxlor/web replaces it by a
# unit that does nothing) and not apache2@.service (it needs a configuration directory
# /etc/apache2-<instance>, which the node setup of froxlor cannot create).
[Unit]
Description=froxlor panel reverse proxy (own Apache instance, nstoeckigt/froxlor-panel-proxy)
Documentation=https://github.com/nstoeckigt/froxlor/tree/v3/packages/nstoeckigt/panel-proxy
After=network-online.target
Wants=network-online.target

[Service]
Type=forking
Environment=APACHE_STARTED_BY_SYSTEMD=true
PIDFile={!! $runtime_dir !!}/apache2.pid
ExecStartPre=/bin/sh {!! $prepare !!}
ExecStartPre=/usr/sbin/apache2 -t -f {!! $config !!}
ExecStart=/usr/sbin/apache2 -f {!! $config !!} -k start
ExecReload=/bin/sh {!! $prepare !!}
ExecReload=/usr/sbin/apache2 -t -f {!! $config !!}
ExecReload=/usr/sbin/apache2 -f {!! $config !!} -k graceful
ExecStop=/usr/sbin/apache2 -f {!! $config !!} -k graceful-stop
TimeoutStopSec=10
PrivateTmp=true
Restart=on-abnormal

[Install]
WantedBy=multi-user.target
