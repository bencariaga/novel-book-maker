# Styling documentation

This directory records observed UI styling patterns and design-system
references for `novel-book-maker`. Audits describe existing source evidence;
recommendations are proposals and do not change the application's styling.

## Documents

- [Comparative UI Styling Audit](ui-styling-audit.md) — source-based inventory
  and comparison of Vanilla CSS, Bootstrap, and Tailwind implementations in
  two previous projects, with evidence-qualified tendencies and recommendations.

## Suggested future organization

- Keep comparative audits in this directory with a date or scope in the
  filename when multiple audits are added.
- Put adopted design tokens or component styling standards in a separate
  project-owned reference document; distinguish adopted decisions from
  observed legacy patterns and recommendations.
- Link new styling references from the [Laravel documentation index](../index-laravel.md)
  only when they serve as a stable project knowledge-base entry.
