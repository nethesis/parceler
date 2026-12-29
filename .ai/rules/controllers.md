---
paths:
  - 'app/Http/Controllers/**'
---

# Controllers

## Business logic goes in Action classes
Move business rules and multi-step operations to an Action class in `app/Actions`, one per operation, run through `handle()`. A single create, update or delete, or a listing query, stays in the controller.

## Dates go to the pages in UTC
Send dates to the pages as UTC ISO 8601 strings with `toISOString()`. The timezone and the format they are shown in belong to the UI.

## Inertia props are arrays, API Resources when repeated
Build Inertia props as plain arrays with only the fields the page needs. When the same shape is needed in more than one place, use an API Resource instead. Paginated lists are passed as `data`, `total`, `current_page` and `per_page`.
