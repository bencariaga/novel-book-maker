---
applyTo: '{app/**/*.php,routes/**/*.php}'
---

# PHP and Laravel

- Follow the existing Laravel 13 conventions and `markdown/architecture/` guidance. Keep controllers and Livewire page components as entry points; use feature-owned code under `app/Features/<Feature>/` for cohesive workflows.
- Use explicit types, narrow method responsibilities, and existing model relationships. Do not add repositories, interfaces, DTOs, or service layers without a demonstrated need.
- Validate request and Livewire input at the server boundary. Authorize every protected read or mutation and scope child records through the authorized parent.
- Preserve current behavior and public contracts unless a verified defect requires a change. Add focused regression coverage for behavior changes.
- Consult `markdown/security/` for authorization, application boundaries, and sensitive data handling.
