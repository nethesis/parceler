---
paths:
  - 'app/Console/Commands/**'
---

# Commands

## Business logic goes in Action classes
Move business rules and multi-step operations to an Action class in `app/Actions`, one per operation, run through `handle()`. The command reads its arguments, calls the action and prints the result.
