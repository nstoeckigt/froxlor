{{--
    SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
    SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception

    Part of nstoeckigt/froxlor-panel-proxy, an unofficial froxlor extension package of the fork
    https://github.com/nstoeckigt/froxlor (not by the froxlor Team). Values are validated by the
    setting definitions of the provider before they get here, so they are written unescaped.
--}}
# managed by froxlor (nstoeckigt/froxlor-panel-proxy), changes will be overwritten
# Own Apache instance for the froxlor panel, separate from the customer webserver (froxlor/web):
# it loads nothing from /etc/apache2 and runs as its own unit, so neither apache2.service (which
# froxlor/web replaces by a unit that does nothing) nor the Apaches in the jails are affected.
ServerRoot /usr/lib/apache2
DefaultRuntimeDir {!! $runtime_dir !!}
PidFile {!! $runtime_dir !!}/apache2.pid
Timeout 300
KeepAlive On

@foreach (['mpm_event', 'authz_core', 'alias', 'headers', 'proxy', 'proxy_http', 'socache_shmcb', 'ssl'] as $module)
LoadModule {!! $module !!}_module /usr/lib/apache2/modules/mod_{!! $module !!}.so
@endforeach

User www-data
Group www-data
ServerName {!! $hostname !!}
ServerTokens Prod
ServerSignature Off
TraceEnable Off

ErrorLog syslog:daemon
LogLevel warn
LogFormat "%h %l %u %t \"%r\" %>s %O \"%{Referer}i\" \"%{User-Agent}i\"" combined
CustomLog "|/usr/bin/logger -t froxlor-panel-proxy -p daemon.info" combined

SSLProtocol all -SSLv3 -TLSv1 -TLSv1.1
SSLHonorCipherOrder off
SSLSessionCache shmcb:{!! $runtime_dir !!}/ssl_scache(512000)
SSLSessionCacheTimeout 300

Listen {!! $http_port !!}
Listen {!! $https_port !!} https

<VirtualHost *:{!! $http_port !!}>
    ServerName {!! $hostname !!}
@if ($http_redirect)
    Redirect permanent / {!! $https_url !!}/
@else
@include('panel-proxy::apache.proxy', ['proto' => 'http', 'port' => $http_port])
@endif
</VirtualHost>

<VirtualHost *:{!! $https_port !!}>
    ServerName {!! $hostname !!}
    SSLEngine on
    SSLCertificateFile {!! $tls_certificate !!}
    SSLCertificateKeyFile {!! $tls_key !!}
    Header always set Strict-Transport-Security "max-age=31536000"
@include('panel-proxy::apache.proxy', ['proto' => 'https', 'port' => $https_port])
</VirtualHost>
