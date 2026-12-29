---
paths:
  - 'app/Actions/**'
---

# Actions

## One operation per Action class
Each class does one operation through a public `handle()` method, and is shared by the controllers and commands that need it. Cover it with a feature test.
