    ProxyRequests Off
    ProxyPreserveHost On
    ProxyTimeout 300
    RequestHeader set X-Forwarded-Proto "{!! $proto !!}"
    RequestHeader set X-Forwarded-Port "{!! $port !!}"
@if ($upstream_scheme === 'https')
    SSLProxyEngine on
@endif
    ProxyPass / {!! $upstream !!}/ upgrade=websocket
    ProxyPassReverse / {!! $upstream !!}/
{{-- (header at the end: Blade drops the whitespace after a comment, which would eat the indentation)
    SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
    SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception

    Part of nstoeckigt/froxlor-panel-proxy, an unofficial froxlor extension package of the fork
    https://github.com/nstoeckigt/froxlor (not by the froxlor Team). Values are validated by the
    setting definitions of the provider before they get here, so they are written unescaped.
--}}
