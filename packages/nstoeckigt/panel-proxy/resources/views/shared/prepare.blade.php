{{--
    SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
    SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception

    Part of nstoeckigt/froxlor-panel-proxy, an unofficial froxlor extension package of the fork
    https://github.com/nstoeckigt/froxlor (not by the froxlor Team). Values are validated by the
    setting definitions of the provider before they get here, so they are written unescaped.
--}}
#!/bin/sh
# managed by froxlor (nstoeckigt/froxlor-panel-proxy), changes will be overwritten
# Prepares the {!! $label !!} instance of the froxlor panel before every start and reload: its own
# runtime directory and the TLS certificate (the node certificate, the snakeoil certificate of the
# distribution until there is one). Never touches the customer webserver.
set -eu
umask 022
mkdir -p {!! $runtime_dir !!}
chmod 0755 {!! $runtime_dir !!}
@if ($state_dir)
mkdir -p {!! $state_dir !!}
chmod 0755 {!! $state_dir !!}
@endif
if [ -s {!! $certificate_file !!} ] && [ -s {!! $certificate_key_file !!} ]; then
    ln -sfn {!! $certificate_file !!} {!! $tls_certificate !!}
    ln -sfn {!! $certificate_key_file !!} {!! $tls_key !!}
else
    if [ ! -s {!! $snakeoil_certificate !!} ] || [ ! -s {!! $snakeoil_key !!} ]; then
        make-ssl-cert generate-default-snakeoil
    fi
    ln -sfn {!! $snakeoil_certificate !!} {!! $tls_certificate !!}
    ln -sfn {!! $snakeoil_key !!} {!! $tls_key !!}
fi
