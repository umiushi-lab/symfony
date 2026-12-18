# Symfony 2.7 components with security fixes, for EC-CUBE 3.0.x

[![tests](https://github.com/umiushi-lab/symfony/actions/workflows/tests.yml/badge.svg?branch=eccube3%2F2.7)](https://github.com/umiushi-lab/symfony/actions/workflows/tests.yml) [![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/umiushi-lab/symfony/badge)](https://scorecard.dev/viewer/?uri=github.com/umiushi-lab/symfony)

EC-CUBE 3.0.18 requires Symfony `>=2.7,<2.8`. Symfony 2.7 reached its end of life in 2019. This package carries eleven components at 2.7.52 with the security fixes published since then backported.

## Fixed

| Component | Advisories |
|---|---|
| http-foundation | CVE-2025-64500, CVE-2026-135801 (2.7.52-p2: a bypass of the CVE-2025-64500 fix), CVE-2024-50345, CVE-2019-18888, CVE-2026-118514, GHSA-5mx8-mwrp-5693, CVE-2026-149622, CVE-2026-149603, CVE-2026-149601 (2.7.52-p6) |
| http-kernel | CVE-2022-24894, CVE-2019-18887, CVE-2026-133743 (with http-foundation), CVE-2026-149617, CVE-2026-149623, CVE-2026-149628, CVE-2026-149618, CVE-2026-149630 (2.7.52-p6) |
| routing | CVE-2026-45065, CVE-2026-48784, CVE-2026-133746 (a bypass of the CVE-2026-45065 fix), CVE-2026-133754, CVE-2026-149619 (2.7.52-p6) |
| validator | CVE-2024-50343, CVE-2026-123125 |
| yaml | CVE-2026-45133, CVE-2026-109413, CVE-2026-45304, CVE-2026-45305, CVE-2026-123792 |
| serializer | CVE-2026-118515, CVE-2026-149611, CVE-2026-149615 (2.7.52-p6) |
| twig-bridge | CVE-2023-46734 |
| dom-crawler | CVE-2026-45071, CVE-2026-151724 (2.7.52-p6) |
| config | CVE-2026-123824 |
| process | CVE-2024-51736, CVE-2026-24739 (Windows only; not exercised, the test environment is Linux) |

Not applicable to 2.7 (the code does not exist): CVE-2026-45077 (monolog-bridge has no `server:log` command or handler), CVE-2026-121623 (serializer has no `DataUriNormalizer`), CVE-2026-133761 (serializer has no `CsvEncoder`), CVE-2026-133752 (serializer has no `#[Ignore]`/`@Ignore` and no discriminator map; with `object_to_populate`, the `@Groups` of a child class only add to those of its parents in 2.7, so the requested class never allows more than the populated one). CVE-2026-123339 is listed for http-kernel 2.8.44 and later only, but 2.7.52 has the same `SubRequestHandler`; its upstream fix is the one CVE-2026-133743 completes, and with the CVE-2026-133743 backport `SubRequestHandler` no longer trusts 127.0.0.1 or changes the trusted header names globally, so the main request cannot pick up those settings while a fragment is rendered.

Also not applicable to 2.7, checked for 2.7.52-p6 (advisories published up to 2026-12-16): CVE-2026-151726 (http-foundation's `PdoSessionHandler` takes no database URL in 2.7), CVE-2026-151222 (2.7 has no `HeaderUtils::parseQuery()`; its `Request::normalizeQueryString()` keeps every pair and sorts them, which gave `a=1&a=2` and `a=2&a=1` the same `HttpCache` key while PHP reads `a` as 2 and 1. No advisory covers that; since 2.7.52-p6 it reads the parameters as PHP does, as upstream has since 4.1, and keeps as sent the query strings in which PHP merges two names, such as `a.b` and `a_b`), CVE-2026-150267 (no `MarshallingSessionHandler`), CVE-2026-149602 (2.7 has no `HeaderUtils::split()`; it reads the `for=` values of `Forwarded` with a pattern that does not follow quoted strings, so the hop the proxy appended stays last), CVE-2026-149620 (routing has no localized routes or `{!_locale}`), CVE-2026-149621 (the fix is in FrameworkBundle's `RedirectController`, which this package does not ship, and in the localized-route code of routing), CVE-2026-151725 (serializer has no types), CVE-2026-149609 (no `CsvEncoder`), CVE-2026-149614 and CVE-2026-149636 (no collection of denormalization errors), CVE-2026-151744 (validator's `ImageValidator` does not decode images in 2.7: it has no corrupted-image detection).

EC-CUBE 3.0.18-p7 and later require `symfony/http-kernel` `^2.8.52` (a Dependabot update; EC-CUBE's own code does not use anything new in 2.8). This package provides http-kernel 2.7.52 with the fixes, so change that line of the shop's `composer.json` back to `">=2.7,<2.8"` before installing it. 2.8.52 itself still has CVE-2026-133743, CVE-2026-123339 and CVE-2022-24894.

monolog-bridge is included unchanged so that the whole set comes from one place.

Where this differs from upstream:

- yaml: the 2.7 parser copies nested blocks at each nesting level. Instead of the upstream in-place reader, the summed size of the open nested blocks is bounded (about 16 MB), on top of the upstream limits on nesting depth and aliases.
- http-kernel: `UriSigner` compares in constant time without requiring `symfony/polyfill-php56`.
- serializer: 2.7 has no `DataUriNormalizer`; the object normalizers refuse to build `SplFileInfo` objects.
- http-kernel: 2.7 names its trusted headers globally instead of a header set. The requests built by `SubRequestHandler` carry the name of their client IP header in the `SYMFONY_SUB_REQUEST_CLIENT_IP_HEADER` server parameter, and only they trust 127.0.0.1; neither the trusted proxies nor the trusted header names are changed globally any more while a fragment or a cached request is handled.
- routing: when a generated path is refused (dot segments, characters forbidden in a host) and `strict_requirements` is off, `generate()` returns `null`, as it already does in 2.7 for a parameter that does not match its requirement (upstream returns `''`).
- dom-crawler: with libxml older than 2.12, `addXmlContent()` leaves out documents that declare entities or attribute lists (upstream does the same); with libxml 2.12 and later they load as before.
- serializer: `XmlEncoder::decode()` refuses a document type before parsing; 2.7 has no option to ignore document types, so this applies to every document.
- http-foundation: `Request::normalizeQueryString()` (the query string of `getUri()`, `getQueryString()` and the `HttpCache` keys) reads the parameters as PHP does and sorts them, as upstream does since 4.1: a repeated name keeps its last value, `foo` becomes `foo=`, and `foo[]=1` becomes `foo%5B0%5D=1`. Unlike upstream, a query string in which PHP merges two names (`a.b` and `a_b`) is kept as it was sent. `HeaderUtils` holds only `parseQuery()`, copied from later versions.
- http-kernel: `UriSigner` uses that `HeaderUtils::parseQuery()`; `HttpCache` reads the raw Cache-Control directives with reflection. ESI and SSI bodies are still evaluated as PHP in 2.7, so the CDATA sections and comments masked while tags are processed are put back escaped.

The other Symfony 2.7 components EC-CUBE uses (form, security, console and so on) have no applicable advisory and stay on the official packages.

## Install

Requires Composer 2. In the shop's project root:

```
composer require umiushi-lab/symfony:^2.7.52
```

The package `replace`s the eleven `symfony/*` packages, so Composer removes the original and every other package keeps working against the same version.
EC-CUBE 3.0.18's own `composer.json` lists `mikey179/vfsStream` in `require-dev`; Composer 2 only accepts it in lowercase (`mikey179/vfsstream`), so fix that line first.

## What this is, and is not

- The base is exactly the version EC-CUBE 3.0.18 ships. Nothing is upgraded; only security fixes are added, each as its own commit on the `eccube3/2.7` branch.
- Each fix whose weakness could be reproduced on the base version was checked with a script that uses the weakness before the fix and fails to use it after, on PHP 5.6, 7.1 and 7.3. A few could not be reproduced there (Windows-only code, and cases the old code happened not to reach); those are ported as hardening. PHP 5.3 to 5.5 were not run (the changes avoid syntax newer than 5.3).
- This is not an official release of the upstream project and is not supported by its maintainers. Upstream: https://github.com/symfony/symfony
- EC-CUBE 3 と、その部品の古い系列には、もう公式の修正が出ません。3.0.18 が使っているバージョンのまま、上流の修正だけを移したものです。保守: うみうしラボ
