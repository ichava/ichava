# Security Policy

## Supported Versions

Ichava is currently in active pre-release development (`1.0.0-dev`). Until the first tagged `1.0.0` release, security fixes land on the `main` branch only.

| Version       | Supported          | Notes                                              |
| ------------- | ------------------ | -------------------------------------------------- |
| `1.0.0-dev`   | :white_check_mark: | Current development branch — track `main`         |
| `1.x` (tagged) | :hourglass:       | Planned; will be supported once `1.0.0` is tagged |
| `< 1.0`       | :x:                | No tagged releases exist yet                       |

## Reporting a Vulnerability

**Please do not report security vulnerabilities through public GitHub issues.**

Instead, please report them via email to **security@simtabi.com**.

You should receive a response within 48 hours. If for some reason you do not, please follow up via email to ensure we received your original message.

Please include the following information in your report:

- Type of issue (e.g. XSS, path traversal, injection, etc.)
- Full paths of source file(s) related to the manifestation of the issue
- The location of the affected source code (tag/branch/commit or direct URL)
- Any special configuration required to reproduce the issue
- Step-by-step instructions to reproduce the issue
- Proof-of-concept or exploit code (if possible)
- Impact of the issue, including how an attacker might exploit it

This information will help us triage your report more quickly.

## Preferred Languages

We prefer all communications to be in English.

## Security Measures

Ichava implements the following security measures:

### SVG Sanitization
- DOM-based sanitization using DOMDocument
- Whitelist approach for allowed tags and attributes
- Protection against XSS, event handlers, and dangerous protocols
- Defends against XXE, polyglot attacks, and expression() attacks

### Path Security
- Path traversal protection (detects `../` and encoded variants)
- File extension whitelisting (`.svg` only)
- Identifier validation (alphanumeric, dash, underscore)
- Path length and nesting depth limits
- No external resource loading

### Input Validation
- All user inputs are validated and sanitized
- Strict type enforcement (PHP 8.2+ strict types)
- Icon path structure validation
- Package metadata validation

### Caching
- Secure cache key generation
- No sensitive data in cache keys
- Cache poisoning prevention

## Disclosure Policy

When we receive a security bug report, we will:

1. Confirm the problem and determine affected versions
2. Audit code to find any similar problems
3. Prepare fixes for all supported releases
4. Release new security fix versions as soon as possible

## Comments on this Policy

If you have suggestions on how this process could be improved, please submit a pull request or open an issue to discuss.

## Hall of Fame

We thank the following security researchers for responsibly disclosing vulnerabilities:

(List will be updated as reports are received and fixed)

---

Last updated: 2024-11-19
