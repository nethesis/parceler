---
paths:
  - 'resources/js/**/*.vue'
---

# Js

## One component per section, each minding its own concern
Split a page into one component per section (table, filters, drawer, confirmation modal), in `resources/js/components/<area>/`. The page in `resources/js/pages` puts them together, passes the server props down, decides which drawer or modal is open and makes the requests that change the page itself, like paging, search and the URL.

A drawer or modal that does something owns its form, request, errors and loading, and tells the page when to close. A form used with more than one address emits its values instead, like `NewPasswordForm`.

Each component keeps its own state and logic, and talks to the others only through typed props and emits, never by knowing what its parent or siblings do.

It must be possible to mount a component alone in a test with just its props and a fake response. Put that test next to it, as `<Component>.test.ts`.

## Types are exported by the component that owns the data
Export a type from a plain `<script lang="ts">` block of the component that owns the data, and import it from there. No shared types folder.

## Dates arrive in UTC
The server sends dates as UTC ISO 8601 strings. Converting them to a timezone and formatting them is up to the UI.
