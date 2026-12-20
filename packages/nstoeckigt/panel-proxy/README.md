<!--
SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
-->

# nstoeckigt/froxlor-panel-proxy

**Unofficial extension package for froxlor v3**, maintained in the fork
[nstoeckigt/froxlor](https://github.com/nstoeckigt/froxlor) (branch `v3`) by Nico Stöckigt.
It is **not** made, reviewed or supported by the froxlor Team; report issues to
<https://github.com/nstoeckigt/froxlor/issues>, not to froxlor.

It is the v3 counterpart of the fork's "service separation" of froxlor 2.x: the froxlor panel
is reachable through **its own web server instance on its own ports** of a node, separate from the
customer webserver of `froxlor/web`, with either web server:

| Panel proxy | Customer webserver (`froxlor/web`) |
| --- | --- |
| nginx instance `froxlor-panel-proxy-nginx.service` | nginx (`nginx.service`, 80/443) with Apache or nginx per environment in the jails |
| Apache instance `froxlor-panel-proxy-apache.service` | same |

Both instances reverse-proxy to the panel (default `http://127.0.0.1:8000`, the panel container).

## How it works

- Node role **"Panel reverse proxy"** (`panel-proxy`) with the service role `panel-proxy`. In the
  node service wizard you pick the role, then the web server (provider
  `nstoeckigt/froxlor-panel-proxy:nginx` or `:apache`), then its settings:

  | Setting | Default | |
  | --- | --- | --- |
  | `hostname` | host name of the node | panel host name, added to the node certificate |
  | `http_port` | 8080 | redirects to HTTPS (or proxies, `http_redirect` off) |
  | `https_port` | 8043 | |
  | `http_redirect` | on | |
  | `upstream` | `http://127.0.0.1:8000` | `http(s)://host[:port]` of the panel |
  | `certificate_file` / `certificate_key_file` | `/etc/ssl/froxlor-node/fullchain.pem` / `privkey.pem` | the node certificate of froxlor |

- The node setup installs `nginx` or `apache2` plus `ssl-cert`, writes three files directly in
  `/etc` and the unit (`/etc/froxlor-panel-proxy-<server>.conf`,
  `/etc/froxlor-panel-proxy-<server>-prepare.sh`,
  `/etc/systemd/system/froxlor-panel-proxy-<server>.service`), tests the configuration and
  enables/starts or reloads **only** that unit. The instance loads nothing from `/etc/nginx`
  (except `mime.types`) or `/etc/apache2`.
- The setup is refused (the wizard shows the reason) when the ports are equal, are used by the
  customer webserver (80/443 on a web node, the IPs/ports of `froxlor/web`), the upstream points
  back to the proxy, or any file or directory of the instance lies in or contains a directory of
  the customer webserver (`web.config_dir`, `web.htpasswd_dir`, `web.ssl_dir`, `web.log_dir`,
  `web.acme_challenge_dir`, `/etc/nginx`, `/etc/apache2`, …). An integrity check reports such
  overlaps when `froxlor/web` settings change later.
- TLS: the panel host name is added to the node certificate (enable it on the node). Until it is
  issued the instance uses the snakeoil certificate; a renewal reloads only the panel instance.
- The ports are offered to `froxlor/firewall` (`NodePorts`).
- Uninstall with purge removes the files and stops the units; the distribution packages stay.

The panel has to trust the proxy for `X-Forwarded-*` (`TRUSTED_PROXIES` /
`FROXLOR_TRUSTED_PROXIES` of the container), otherwise it builds `http://` URLs.

## Installation (fork branch `v3`)

The fork's application `composer.json` already has a `path` repository for `packages/nstoeckigt/*`
and requires this package. Elsewhere add the directory as a local (path) repository in the package
management of froxlor and install `nstoeckigt/froxlor-panel-proxy` there.

## Tests

From the application root (needs the test database of the application):

```bash
vendor/bin/phpunit --testsuite "Fork Packages"
```

## License

`LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception`, like froxlor. The package
uses only the public extension API of froxlor (`froxlor/core` `docs/extension-package-api.md`).
