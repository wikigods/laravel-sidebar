---
title: Installation
weight: 3
---

## Composer

```bash
composer require wikigods/laravel-sidebar
```

The service provider `Wikigods\Sidebar\SidebarServiceProvider` is registered automatically with package discovery.

## Installer

```bash
php artisan sidebar:install
```

The installer asks for the cache method, template, permission driver, sidebar class, target view, view data key and middleware alias. Accept the defaults to get:

- `app/Sidebars/AdminSidebar.php` with a *Dashboard* item.
- `config/sidebar.php` pointing to that class.

See [sidebar:install](basic-usage/sidebar-install.md) for every option.

## Print the sidebar

The rendered HTML is shared with the configured target view (`admin.partials._sidebar` by default) under the configured key (`sidebar`). In `resources/views/admin/partials/_sidebar.blade.php`:

```blade
{!! $sidebar !!}
```

## Add the middleware

The `sidebar` middleware builds the registered sidebars, so it must run on every route that renders the view:

```php
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'sidebar'])->group(function () {
    // Routes that render the sidebar...
});
```

The alias is registered by the package; you don't need to add it to `bootstrap/app.php`.

> [!TIP]
> Prefer to configure everything by hand? Publish the configuration with `php artisan vendor:publish --tag=sidebar-config` and set `sidebar.sidebar.class` to your sidebar class.
