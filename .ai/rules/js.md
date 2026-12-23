---
paths:
  - 'resources/js/**/*.vue'
---

# Js

## One component per section, each minding its own concern
Split a page into one component per section (table, filters, drawer, confirmation modal), in `resources/js/components/<area>/`. The page in `resources/js/pages` puts them together, passes the server props down and is the only one making requests.

Each component keeps its own state and logic, and talks to the others only through typed props and emits, never by knowing what its parent or siblings do.

It must be possible to mount a component alone in a test with just its props. Put that test next to it, as `<Component>.test.ts`.
