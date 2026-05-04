[← Back to README](../README.md)

---

## Security

See [SECURITY.md](../SECURITY.md) for the vulnerability disclosure policy and threat model.

**Built-in protections:**

- **SVG sanitization** (`SanitizesSvg` trait) — DOM-based whitelist parse with `LIBXML_NONET` + `resolveExternals=false` (XXE-safe); blocks `javascript:`, `data:text/javascript`, `data:image/svg+xml`, `vbscript:`, `file:`, `href`, `xlink:href`, and all `on*` event handlers.
- **SVG response hardening** — `GET /icons/{id}/svg` is served with `X-Content-Type-Options: nosniff`, `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox`, and `Content-Disposition: inline; filename=...` so a sanitiser miss can't escalate to script execution when the URL is opened directly.
- **Path safety** (`SvgDriver::loadFromLocal`) — `realpath()` containment + symlink rejection prevent directory escape.
- **Mass-assignment** — `Icon` and `IconTerm` models declare explicit `$fillable` allow-lists.
- **Rate limiting** — `ichava.api` middleware group carries a global throttle floor (`ichava.rate_limits.api_floor`, default 300 req/min) on top of per-endpoint `throttle:N,1` limits (60–300 req/min).
- **Security headers** (`IchavaApiSecurity` middleware) — `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'`, `Strict-Transport-Security: max-age=31536000; includeSubDomains`, `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()`, `Referrer-Policy`.
- **CORS** — defaults to `config('app.url')` (no wildcard). Override via `ichava.cors.allowed_origins`.

**Hybrid API stack:** the `ichava.api` group auto-detects host capabilities:

| Mode | Detection | Stack |
|---|---|---|
| **Sanctum stateful** | `HostCapabilities::hasSanctum()` true | `web` + `ichava.*` middleware (CSRF enforced via `VerifyCsrfToken` from `web`) |
| **Session-only** | Sessions available, no Sanctum | `StartSession` + `ichava.*` middleware (no CSRF — stateless API expectation) |
| **Stateless** | No session support | `ichava.*` middleware only — treat as public JSON API; clients should send `Accept: application/json` |

If your host app enforces CSRF globally, the Sanctum stateful mode engages automatically; otherwise the package falls back to the minimal stack and expects bearer tokens / signed URLs / host-level auth.

**Report vulnerabilities** privately to `security@simtabi.com` per `SECURITY.md` — do not open public GitHub issues.

---

← Previous: [Architecture](architecture.md) · [Back to README](../README.md) · Next: [Icon Path Format](icon-path-format.md) →
