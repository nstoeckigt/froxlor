# froxlor's Security Policy

<!-- fork: nstoeckigt -->
> [!IMPORTANT]
> **This repository is the unofficial fork
> [nstoeckigt/froxlor](https://github.com/nstoeckigt/froxlor), not upstream
> Froxlor.** The Froxlor Team is not responsible for this fork.
>
> **Reporting a vulnerability in this fork:** report it privately via the
> fork's [GitHub Security Advisories](https://github.com/nstoeckigt/froxlor/security/advisories/new).
> This applies to vulnerabilities in fork-only code (e.g. service separation,
> the fork's distribution configs) and in the fork's Debian packages
> (`froxlor_*-dev_all.deb` from https://github.com/nstoeckigt/froxlor/releases).
> Please do not open public issues for security problems.
>
> **Vulnerabilities that also affect upstream Froxlor** (i.e. reproducible on
> an official upstream release) should additionally be reported to upstream
> Froxlor as described in upstream's policy below. Please do not send
> reports about fork-only code or fork packages to the Froxlor Team.
>
> Supported in this fork: only the latest `-dev` build of the fork's `main`
> branch.
>
> Everything below is **upstream Froxlor's** security policy; "we" there
> means the Froxlor Team and the links refer to upstream Froxlor.
<!-- /fork -->

Welcome and thanks for taking interest in [froxlor](https://froxlor.org)!

We are mostly interested in reports by actual froxlor users but all high quality contributions are welcome.

Please try your best to describe a clear and realistic impact for your report and please don't open any public issues on GitHub or social media, we're doing our best to respond through [GitHub Security Advisories](https://github.com/froxlor/froxlor/security/advisories) as quickly as we can.

With that, good luck hacking us ;)

## Supported versions

- ️✅ **2.3.x**  (`main` and `v2.3` git-branch)
- ️❌ <=2.2.x
- ❌ other git-branches

## Qualifying Vulnerabilities

### Vulnerabilities we really care about
- SQL injection bugs
- server-side code execution bugs
- cross-site scripting vulnerabilities
- cross-site request forgery vulnerabilities
- authentication and authorization flaws
- sensitive information disclosure

### Vulnerabilities we accept

Only reproducible issues on a default/clean setup from the latest stable release of a supported version will be accepted.

## Non-Qualifying Vulnerabilities

- Reports from automated tools or scanners
- Theoretical attacks without proof of exploitability
- Attacks that are the result of a third party library should be reported to the library maintainers
- Social engineering
- Attacks that require disabling security features or reducing the security level of the environment
- Exploits by an admin user itself (privileged user and implicitly trusted)
- Reflected file download
- Physical attacks
- Weak SSL/TLS/SSH algorithms or protocols
- Attacks involving physical access to a user’s device, or involving a device or network that’s already seriously compromised (eg man-in-the-middle).
- The user attacks themselves
- anything in `/doc`
- anything in `/tests`

## Reporting a Vulnerability

<!-- fork: nstoeckigt -->
*Upstream Froxlor's reporting channel. For this fork, report via
https://github.com/nstoeckigt/froxlor/security/advisories/new (see the notice
at the top).*
<!-- /fork -->

If you think you have found a vulnerability in froxlor, please report it privately via [GitHub Security Advisories](https://github.com/froxlor/froxlor/security/advisories/new). This is the only channel we accept security reports through; please do not report vulnerabilities via email, public issues, pull requests or social media. Also, please give us appropriate time to fix the issue and build update-packages before publishing anything into the wild.
