# Laravel Sidebar

[![Latest Version on Packagist](https://img.shields.io/packagist/v/wikigods/laravel-sidebar.svg?style=flat-square)](https://packagist.org/packages/wikigods/laravel-sidebar)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE.md)
[![Tests](https://img.shields.io/github/actions/workflow/status/wikigods/laravel-sidebar/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/wikigods/laravel-sidebar/actions/workflows/run-tests.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/wikigods/laravel-sidebar.svg?style=flat-square)](https://packagist.org/packages/wikigods/laravel-sidebar)

| **Laravel** | **PHP** | **laravel-sidebar** |
|---|---|---|
| 10.x | 8.1+ | ^1.0 |
| 11.x | 8.2+ | ^1.0 |
| 12.x | 8.2+ | ^1.0 |
| 13.x | 8.3+ | ^1.0 |

`wikigods/laravel-sidebar` builds, authorizes, caches and renders grouped navigation menus for Laravel applications. It ships with AdminLTE 2, AdminLTE 3 and AdminLV (Bootstrap 5) templates, permission drivers (Laravel Gate / Spatie, Sentinel), per-user caching and an interactive installer.

```php
$this->menu->group('Administration', function (Group $group) {
    $group->item('Users', function (Item $item) {
        $item->route('admin.users.index');
        $item->icon('fa fa-users');
        $item->badge(fn (Badge $badge) => $badge->setValue(User::count()));
        $item->authorizePermission('users.view');
    });
});
```

## Install

Install the package with Composer:

```bash
composer require wikigods/laravel-sidebar
```

The service provider is registered automatically. Run the installer to generate a sidebar class and `config/sidebar.php`:

```bash
php artisan sidebar:install
```

Print the sidebar in your layout (the default target view is `admin.partials._sidebar`):

```blade
{!! $sidebar !!}
```

And add the `sidebar` middleware to the routes that render it:

```php
Route::middleware(['auth', 'sidebar'])->group(function () {
    // ...
});
```

## Documentation

You'll find installation instructions and full documentation on [https://wikigods.github.io/laravel-sidebar/](https://wikigods.github.io/laravel-sidebar/).

Coming from `maatwebsite/laravel-sidebar`? Read the [upgrade guide](https://wikigods.github.io/laravel-sidebar/v1/upgrade.html).

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Testing

```bash
composer test
```

## Contributing

Contributions are welcome. Please add or update tests for behaviour changes and make sure `composer test` passes before opening a pull request.

## Security

If you discover any security related issues, please use the [GitHub security advisories](https://github.com/wikigods/laravel-sidebar/security/advisories/new) instead of the issue tracker.

## Credits

- [wikigods](https://github.com/wikigods)
- [Maatwebsite.nl](https://github.com/SpartnerNL/Laravel-Sidebar), author of the original package
- [All contributors](https://github.com/SpartnerNL/Laravel-Sidebar/graphs/contributors) of the original project

## About

`wikigods/laravel-sidebar` continues [Laravel Sidebar by Maatwebsite.nl](https://github.com/SpartnerNL/Laravel-Sidebar) under a new namespace (`Wikigods\Sidebar`), with support for Laravel 10 to 13, an interactive installer and permission drivers. Thank you to its original authors and contributors.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
