<!-- fork: nstoeckigt -->
> [!IMPORTANT]
> **This is an unofficial fork of Froxlor:
> [nstoeckigt/froxlor](https://github.com/nstoeckigt/froxlor), maintained by
> Nico Stöckigt.** It is based on upstream
> [Froxlor](https://github.com/Froxlor/Froxlor) (2.x line, branch `v2`) by the
> Froxlor Team and adds changes that are **not** part of upstream Froxlor:
>
> - **Service separation**: the Froxlor panel can run on its own webserver and
>   ports, separate from the webserver serving the customer vhosts
> - additional distribution configs (Debian forky; Ubuntu plucky, questing,
>   resolute, stonking) and further fixes, see [`debian/changelog`](debian/changelog)
> - its own Debian package (`froxlor_<version>-dev_all.deb`)
>
> **The Froxlor Team is not responsible for this fork and does not support
> it.** Please do not report problems with this fork to upstream Froxlor
> (GitHub, forum, Discord). Instead:
>
> - Issues: https://github.com/nstoeckigt/froxlor/issues
> - Security reports: see [SECURITY.md](SECURITY.md)
> - Packages: the `.deb` files attached to the fork's
>   [GitHub releases](https://github.com/nstoeckigt/froxlor/releases) -
>   **not** deb.froxlor.org or files.froxlor.org, which ship upstream Froxlor
>   without the fork's changes
>
> The badges, links and installation instructions below are upstream
> Froxlor's and refer to upstream Froxlor, not to this fork.
<!-- /fork -->

[![Froxlor-CI](https://github.com/Froxlor/Froxlor/actions/workflows/build-mariadb.yml/badge.svg?branch=v2)](https://github.com/Froxlor/Froxlor/actions/workflows/build-mariadb.yml)
[![Froxlor-CI](https://github.com/Froxlor/Froxlor/actions/workflows/build-mysql.yml/badge.svg?branch=v2)](https://github.com/Froxlor/Froxlor/actions/workflows/build-mysql.yml)
[![Discord](https://badgen.net/badge/icon/discord?icon=discord&label)](https://discord.froxlor.org)

# Froxlor

<!-- fork: nstoeckigt -->
*The following sections describe upstream Froxlor. For this fork, see the
notice at the top.*
<!-- /fork -->

The server administration software for your needs.
Developed by experienced server administrators, this panel simplifies the effort of managing your hosting platform.

## Installation

<!-- fork: nstoeckigt -->
**Fork package:** download `froxlor_<version>_all.deb` from the fork's
[releases](https://github.com/nstoeckigt/froxlor/releases) and install it
with `apt install ./froxlor_<version>_all.deb`. It installs to
`/usr/share/froxlor`; then run the web installer or
`/usr/share/froxlor/bin/froxlor-cli froxlor:install`. The instructions below
install **upstream** Froxlor, without the fork's changes.
<!-- /fork -->

### Fast install

1. Ensure that your webserver serves /var/www/html
2. Extract froxlor into /var/www/html
3. Point your browser to http://[ip-of-webserver]/froxlor
4. Follow the installer
5. Login as administrator
6. Have fun!

If you have chosen to do the configuration by hand during the installation, you have to complete some more steps:

1. Adjust "System > Settings" according to your needs
2. Choose your distribution under "System > Configuration"
3. Follow the steps for your services

### Detailed installation

https://docs.froxlor.org/latest/general/installation/

## Help

<!-- fork: nstoeckigt -->
The places below are upstream Froxlor's community channels. Questions about
this fork belong to https://github.com/nstoeckigt/froxlor/issues, not there.
<!-- /fork -->

You may find help in the following places:

### Discord

The froxlor community discord server can be found here: https://discord.froxlor.org

### Forum

The community is located on https://forum.froxlor.org/

### Documentation

The documentation may be found at https://docs.froxlor.org/

## License

May be found in [COPYING](COPYING)

## Downloads

<!-- fork: nstoeckigt -->
The downloads and the apt repository below are **upstream Froxlor's**
(official upstream releases, without the fork's changes). Packages of this
fork are only available from https://github.com/nstoeckigt/froxlor/releases.
<!-- /fork -->

### Tarball

https://files.froxlor.org/releases/froxlor-latest.tar.gz [MD5](https://files.froxlor.org/releases/froxlor-latest.tar.gz.md5) [SHA1](https://files.froxlor.org/releases/froxlor-latest.tar.gz.sha1)

### Debian / Ubuntu repository

[HowTo](https://docs.froxlor.org/latest/general/installation/apt-package.html)

#### Debian

```
apt -y install apt-transport-https lsb-release ca-certificates curl gnupg
curl -sSLo /usr/share/keyrings/deb.froxlor.org-froxlor.gpg https://deb.froxlor.org/froxlor.gpg
sh -c 'echo "deb [signed-by=/usr/share/keyrings/deb.froxlor.org-froxlor.gpg] https://deb.froxlor.org/debian $(lsb_release -sc) main" > /etc/apt/sources.list.d/froxlor.list'
```

#### Ubuntu

```
apt -y install apt-transport-https lsb-release ca-certificates curl gnupg
curl -sSLo /usr/share/keyrings/deb.froxlor.org-froxlor.gpg https://deb.froxlor.org/froxlor.gpg
sh -c 'echo "deb [signed-by=/usr/share/keyrings/deb.froxlor.org-froxlor.gpg] https://deb.froxlor.org/ubuntu $(lsb_release -sc) main" > /etc/apt/sources.list.d/froxlor.list'
```

## Contributing

[see here](.github/CONTRIBUTING.md)

<!-- fork: nstoeckigt -->
## Credits

Froxlor is developed by the Froxlor Team (https://froxlor.org,
https://github.com/Froxlor/Froxlor). All credit for Froxlor itself goes to
them; the responsibility for the changes made in this fork lies solely with
the fork maintainer.
<!-- /fork -->
