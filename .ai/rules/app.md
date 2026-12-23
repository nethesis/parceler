---
paths:
  - 'app/**'
---

# App

## Enums sit in the App namespace
Enums are string-backed, sit directly in the `App` namespace (no `app/Enums`) and have UPPER_SNAKE_CASE cases.

## Check null with is_null()
Check for null with `is_null()`, never with the loose `== null` or `!= null`.

## External services are called from App\Services
Calls to external HTTP services go in a client class in `App\Services`, never directly in actions, controllers, jobs or middleware. Endpoints and keys are constructor arguments, filled from config by a singleton in `AppServiceProvider`. Our own operations go in Actions, which call those clients.

## Observers clear the model caches
Cached model lookups are cleared by the model's observer. Change `Release` and `TicketOverride` through model instances, never with bulk `update()` or `delete()` queries, which skip it.

## PHP files start with the SPDX header
Start every new PHP file with this header, right after `<?php`, using the current year and the license in `composer.json`:

```php
//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//
```
