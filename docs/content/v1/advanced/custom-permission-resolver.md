---
title: Custom permission resolver
weight: 3
---

Implement `Wikigods\Sidebar\Authorization\PermissionResolver` to check permission names against any system:

```php
namespace App\Sidebars;

use Wikigods\Sidebar\Authorization\PermissionResolver;

class TeamPermissionResolver implements PermissionResolver
{
    public function allows(string $permission): bool
    {
        return auth()->user()?->currentTeam?->allows($permission) ?? false;
    }
}
```

Set it in `config/sidebar.php`. It wins over `permissions.driver`:

```php
'permissions' => [
    'driver' => 'spatie',
    'resolver' => App\Sidebars\TeamPermissionResolver::class,
],
```

The resolver is created through the container, so its constructor can type-hint dependencies.
