---
paths:
  - 'tests/Feature/Http/**'
---

# Http

## Mock App\Services classes in HTTP tests
Mock the `App\Services` classes with `partialMock()` in HTTP tests. Their own HTTP calls are tested in `tests/Feature/Services` with `Http::fake()`.
