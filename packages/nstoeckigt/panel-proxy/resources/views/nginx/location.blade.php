        location / {
            proxy_pass {!! $upstream !!};
            proxy_http_version 1.1;
            proxy_set_header Host $host;
            proxy_set_header X-Real-IP $remote_addr;
            proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
            proxy_set_header X-Forwarded-Host $host;
            proxy_set_header X-Forwarded-Proto {!! $proto !!};
            proxy_set_header X-Forwarded-Port {!! $port !!};
            proxy_set_header Upgrade $http_upgrade;
            proxy_set_header Connection $connection_upgrade;
            proxy_read_timeout 300s;
            proxy_buffering off;
@if ($upstream_scheme === 'https')
            proxy_ssl_server_name on;
@endif
        }
{{-- (header at the end: Blade drops the whitespace after a comment, which would eat the indentation)
    SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
    SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception

    Part of nstoeckigt/froxlor-panel-proxy, an unofficial froxlor extension package of the fork
    https://github.com/nstoeckigt/froxlor (not by the froxlor Team). Values are validated by the
    setting definitions of the provider before they get here, so they are written unescaped.
--}}
