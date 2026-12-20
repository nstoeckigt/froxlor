{{--
    SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
    SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception

    Part of nstoeckigt/froxlor-panel-proxy, an unofficial froxlor extension package of the fork
    https://github.com/nstoeckigt/froxlor (not by the froxlor Team). Values are validated by the
    setting definitions of the provider before they get here, so they are written unescaped.
--}}
# managed by froxlor (nstoeckigt/froxlor-panel-proxy), changes will be overwritten
# The froxlor panel on its own nginx instance; the nginx of the distribution (nginx.service, the
# customer webserver of froxlor/web) is a different unit and is never reloaded by it.
[Unit]
Description=froxlor panel reverse proxy (own nginx instance, nstoeckigt/froxlor-panel-proxy)
Documentation=https://github.com/nstoeckigt/froxlor/tree/v3/packages/nstoeckigt/panel-proxy
After=network-online.target
Wants=network-online.target

[Service]
Type=forking
PIDFile={!! $runtime_dir !!}/nginx.pid
ExecStartPre=/bin/sh {!! $prepare !!}
ExecStartPre=/usr/sbin/nginx -t -q -c {!! $config !!}
ExecStart=/usr/sbin/nginx -c {!! $config !!}
ExecReload=/bin/sh {!! $prepare !!}
ExecReload=/usr/sbin/nginx -t -q -c {!! $config !!}
ExecReload=/usr/sbin/nginx -c {!! $config !!} -s reload
ExecStop=-/sbin/start-stop-daemon --quiet --stop --retry QUIT/5 --pidfile {!! $runtime_dir !!}/nginx.pid
TimeoutStopSec=5
KillMode=mixed
Restart=on-failure
RestartSec=5

[Install]
WantedBy=multi-user.target
