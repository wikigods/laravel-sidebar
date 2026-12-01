---
title: Multiple sidebars
weight: 1
---

`sidebar.sidebar.class` registers one sidebar. For more (an admin panel and a customer area, for example), register them in a service provider and share each one with its view:

```php
use Illuminate\Support\Facades\View;
use Wikigods\Sidebar\Presentation\SidebarRenderer;
use Wikigods\Sidebar\SidebarManager;

public function boot(SidebarManager $manager): void
{
    $manager->register(\App\Sidebars\AdminSidebar::class);
    $manager->register(\App\Sidebars\AccountSidebar::class);

    View::creator('account.partials.sidebar', function ($view) {
        $view->with('sidebar', app(SidebarRenderer::class)->render(
            app(\App\Sidebars\AccountSidebar::class)
        ));
    });
}
```

The `sidebar` middleware builds every registered sidebar (or reads it from the cache) and binds the built instance in the container, so `app(AccountSidebar::class)` returns the built menu.
