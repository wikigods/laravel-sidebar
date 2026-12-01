---
title: Requirements
weight: 2
---

| **Laravel** | **PHP** | **laravel-sidebar** |
|---|---|---|
| 10.x | 8.1+ | ^1.0 |
| 11.x | 8.2+ | ^1.0 |
| 12.x | 8.2+ | ^1.0 |
| 13.x | 8.3+ | ^1.0 |

Optional, depending on the features you use:

- [`spatie/laravel-permission`](https://github.com/spatie/laravel-permission) for permission names with the default `spatie` driver. Any Laravel Gate or policy also works.
- [`cartalyst/sentinel`](https://cartalyst.com/manual/sentinel) for the `sentinel` permission driver.
- A cache store with **tags** (Redis or Memcached) for the `user-based` cache method.

> [!WARNING]
> Laravel 10 and 11 no longer receive security fixes, and every release has an open security advisory. Recent Composer versions refuse to install them unless you allow it with `composer config policy.advisories.block false`. The package still supports them, but upgrading to Laravel 12 or 13 is recommended.
