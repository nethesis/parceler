---
paths:
  - 'app/Http/**'
---

# App Http

## Validate inline unless the rules are shared
Validate with `$request->validate()` in the controller. Use a Form Request only when more than one action needs the same rules.

## JSON responses use the response() helper
Return JSON with `response()->json()`, not the `Response` facade.
