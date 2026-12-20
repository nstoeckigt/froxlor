{{--
    SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
    SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception

    Part of nstoeckigt/froxlor-panel-proxy, an unofficial froxlor extension package of the fork
    https://github.com/nstoeckigt/froxlor (not by the froxlor Team). Values are validated by the
    setting definitions of the provider before they get here, so they are written unescaped.
--}}
# managed by froxlor (nstoeckigt/froxlor-panel-proxy), changes will be overwritten
# Own nginx instance for the froxlor panel, separate from the customer webserver (froxlor/web):
# it loads nothing from /etc/nginx except mime.types.
user www-data;
worker_processes auto;
pid {!! $runtime_dir !!}/nginx.pid;
error_log syslog:server=unix:/dev/log,tag=froxlor_panel_proxy warn;

events {
    worker_connections 768;
}

http {
    include /etc/nginx/mime.types;
    default_type application/octet-stream;
    server_tokens off;
    sendfile on;
    tcp_nopush on;
    access_log syslog:server=unix:/dev/log,tag=froxlor_panel_proxy combined;
    client_max_body_size 128m;

    client_body_temp_path {!! $state_dir !!}/body;
    proxy_temp_path {!! $state_dir !!}/proxy;
    fastcgi_temp_path {!! $state_dir !!}/fastcgi;
    uwsgi_temp_path {!! $state_dir !!}/uwsgi;
    scgi_temp_path {!! $state_dir !!}/scgi;

    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:FroxlorPanelProxy:10m;
    ssl_session_timeout 1d;

    map $http_upgrade $connection_upgrade {
        default upgrade;
        '' close;
    }

    server {
        listen {!! $http_port !!} default_server;
        listen [::]:{!! $http_port !!} default_server;
        server_name {!! $hostname !!};
@if ($http_redirect)
        return 301 {!! $https_url !!}$request_uri;
@else
@include('panel-proxy::nginx.location', ['proto' => 'http', 'port' => $http_port])
@endif
    }

    server {
        listen {!! $https_port !!} ssl default_server;
        listen [::]:{!! $https_port !!} ssl default_server;
        http2 on;
        server_name {!! $hostname !!};
        ssl_certificate {!! $tls_certificate !!};
        ssl_certificate_key {!! $tls_key !!};
        add_header Strict-Transport-Security "max-age=31536000" always;

@include('panel-proxy::nginx.location', ['proto' => 'https', 'port' => $https_port])
    }
}
