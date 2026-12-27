# Security policy

## Supported versions

Security fixes go into the latest release only. Please update to it before reporting.

| Version | Supported |
|---|---|
| 0.1.x | Yes |

## Reporting a problem

Please **do not** open a public issue, pull request or discussion for a security problem.

Report it privately with
[GitHub's private reporting form](https://github.com/kiajahan/product-price-reader/security/advisories/new).
Only the maintainer can see it.

Helpful things to include:

- the library version and your PHP version
- what an attacker could do, for example with a page they control
- a small piece of HTML that shows the problem

You will get a reply in the report. Once a fix is released, the advisory is published
and you are credited, unless you ask not to be.

## Scope

In scope: the code in this repository. Pages passed to the library are untrusted, so a page
that makes it hang, crash or use far too much memory counts.
