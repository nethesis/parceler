---
paths:
  - 'app/Models/**'
---

# Models

## Query scopes use the #[Scope] attribute
Write query scopes as protected methods with the `#[Scope]` attribute, not `scopeXxx()`, and call them through `Model::query()`.
