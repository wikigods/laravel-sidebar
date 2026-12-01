---
title: Custom renderers
weight: 4
---

Every piece of the package is bound in the container, so you can swap it in a service provider's `register()`:

| Contract | Default |
|---|---|
| `Wikigods\Sidebar\Presentation\SidebarRenderer` | `Presentation\Illuminate\IlluminateSidebarRenderer` |
| `Wikigods\Sidebar\Menu` | `Domain\DefaultMenu` |
| `Wikigods\Sidebar\Group` | `Domain\DefaultGroup` |
| `Wikigods\Sidebar\Item` | `Domain\DefaultItem` |
| `Wikigods\Sidebar\Badge` | `Domain\DefaultBadge` |
| `Wikigods\Sidebar\Append` | `Domain\DefaultAppend` |

For example, a renderer that returns JSON for a single-page application:

```php
use Wikigods\Sidebar\Presentation\SidebarRenderer;
use Wikigods\Sidebar\Sidebar;

class JsonSidebarRenderer implements SidebarRenderer
{
    public function render(Sidebar $sidebar)
    {
        return $sidebar->getMenu()->getGroups()->map(fn ($group) => [
            'name' => $group->getName(),
            'items' => $group->getItems()->map(fn ($item) => [
                'name' => $item->getName(),
                'url' => $item->getUrl(),
                'icon' => $item->getIcon(),
            ])->values(),
        ])->values()->toJson();
    }
}
```

```php
$this->app->bind(SidebarRenderer::class, JsonSidebarRenderer::class);
```

> [!NOTE]
> A custom renderer is responsible for authorization: skip groups and items whose `isAuthorized()` is `false`.
