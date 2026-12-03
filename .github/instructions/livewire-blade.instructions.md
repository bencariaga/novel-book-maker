---
applyTo: '{app/Livewire/**/*.php,resources/views/**/*.blade.php}'
---

# Livewire and Blade

- Keep Livewire components focused on authorized UI coordination and state transitions; delegate cohesive feature operations to existing Actions, Queries, or Services.
- Treat public Livewire properties and action parameters as untrusted. Re-authorize protected operations and validate state before using identifiers or mutating data.
- Preserve component property names, events, slots, aliases, and `wire:` contracts unless a verified defect requires a change.
- Compose Blade using the existing atoms, molecules, organisms, and templates. Keep feature-specific organisms with their feature and forward attributes as established by nearby components.
- Preserve escaping, keyboard access, labels, responsive behavior, dark mode, and loading/error feedback. Consult `markdown/tall-stack/` and `markdown/security/`.
