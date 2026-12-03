---
applyTo: '{app/Features/**/*.php,app/Policies/**/*.php,app/Http/Controllers/**/*.php,routes/**/*.php}'
---

# Security-sensitive application code

- Enforce authentication, authorization, tenant ownership, and parent-child scoping on the server. UI hiding and client-provided IDs are not security controls.
- Validate untrusted input before persistence or file/data processing. Preserve mass-assignment boundaries and escape untrusted output.
- Do not log, expose, or include credentials, tokens, or plaintext passwords in exceptions. Use `#[\SensitiveParameter]` for sensitive PHP parameters where applicable.
- Review relationship scopes, soft-delete behavior, transaction boundaries, and migration effects when changing access or persistence rules.
- Consult `markdown/security/index-security.md` and the specific policy/error-handling rules it links.
