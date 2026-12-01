<?php

namespace Wikigods\Sidebar\Tests;

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Wikigods\Sidebar\Append;
use Wikigods\Sidebar\Authorization\PermissionResolver;
use Wikigods\Sidebar\Badge;
use Wikigods\Sidebar\Domain\Events\FlushesSidebarCache;
use Wikigods\Sidebar\Domain\Events\ShouldFlushCache;
use Wikigods\Sidebar\Group;
use Wikigods\Sidebar\Item;
use Wikigods\Sidebar\Menu;
use Wikigods\Sidebar\Presentation\SidebarRenderer;
use Wikigods\Sidebar\ShouldCache;
use Wikigods\Sidebar\Sidebar;
use Wikigods\Sidebar\SidebarExtender;
use Wikigods\Sidebar\SidebarManager;
use Wikigods\Sidebar\SidebarServiceProvider;
use Wikigods\Sidebar\Traits\CacheableTrait;

/**
 * Every example of docs/content/v1 runs here, so the documentation cannot
 * drift from the code.
 */
class DocumentationExamplesTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        foreach (['admin.dashboard' => 'admin', 'admin.users.index' => 'admin/users', 'admin.users.create' => 'admin/users/create',
            'admin.roles.index' => 'admin/roles', 'admin.settings.general' => 'admin/settings/general',
            'admin.settings.mail' => 'admin/settings/mail', 'admin.posts.index' => 'admin/posts'] as $name => $uri) {
            $router->get($uri, fn () => $name)->name($name);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        DocsSidebar::$builds = 0;
        DocsSidebar::$callback = null;
    }

    /**
     * Render a sidebar built by $callback while visiting $uri.
     */
    private function render(\Closure $callback, string $uri = '/somewhere-else'): string
    {
        DocsSidebar::$callback = $callback;
        $this->app->make(SidebarManager::class)->register(DocsSidebar::class);

        Route::middleware('sidebar')->get($uri, function () {
            return (string) app(SidebarRenderer::class)->render(app(DocsSidebar::class));
        });

        return $this->get($uri)->assertOk()->getContent();
    }

    private function reloadProvider(): void
    {
        (new SidebarServiceProvider($this->app))->register()->boot();
    }

    // building-a-sidebar.md -------------------------------------------------

    public function test_groups_and_items_are_ordered_by_weight_and_headings_can_be_hidden(): void
    {
        $html = $this->render(function (Menu $menu) {
            $menu->group('Administration', function (Group $group) {
                $group->weight(10);
                $group->item('Users', fn (Item $item) => $item->route('admin.users.index')->icon('fa fa-users'));
            });
            $menu->group('Dashboard', function (Group $group) {
                $group->weight(0);
                $group->hideHeading();
                $group->item('Dashboard', fn (Item $item) => $item->route('admin.dashboard'));
            });
        });

        $this->assertLessThan(strpos($html, 'Users'), strpos($html, 'Dashboard'));
        $this->assertStringContainsString('menu-title">Administration', $html);
        $this->assertStringNotContainsString('menu-title">Dashboard', $html);
        $this->assertStringContainsString('fa fa-users', $html);
        $this->assertStringContainsString(url('admin/users'), $html);
    }

    public function test_calling_group_twice_adds_items_to_the_same_group(): void
    {
        $html = $this->render(function (Menu $menu) {
            $menu->group('Shop', fn (Group $group) => $group->item('Orders'));
            $menu->group('Shop', fn (Group $group) => $group->item('Products'));
        });

        $this->assertSame(1, substr_count($html, 'menu-title">Shop'));
        $this->assertStringContainsString('Orders', $html);
        $this->assertStringContainsString('Products', $html);
    }

    public function test_closures_can_type_hint_services(): void
    {
        $this->app->instance(DocsCounter::class, new DocsCounter(7));

        $html = $this->render(function (Menu $menu) {
            $menu->group('Shop', function (Group $group, DocsCounter $counter) {
                $group->item('Orders ' . $counter->count, function (Item $item) {
                    $item->badge(function (Badge $badge, DocsCounter $counter) {
                        $badge->setValue($counter->count * 2);
                    });
                });
            });
        });

        $this->assertStringContainsString('Orders 7', $html);
        $this->assertStringContainsString('>14<', $html);
    }

    // items.md -------------------------------------------------------------

    public function test_item_methods(): void
    {
        $html = $this->render(function (Menu $menu) {
            $menu->group('Main', function (Group $group) {
                $group->item('Plain');
                $group->item('Docs', function (Item $item) {
                    $item->url('https://example.com/docs');
                    $item->isNewTab();
                    $item->setItemClass('docs-item');
                });
                $group->item('Settings', function (Item $item) {
                    $item->toggleIcon('fa fa-chevron-left');
                    $item->item('General', fn (Item $item) => $item->route('admin.settings.general'));
                    $item->item('Mail', fn (Item $item) => $item->route('admin.settings.mail'));
                });
            });
        });

        $this->assertStringContainsString('href="#"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('docs-item', $html);
        $this->assertStringContainsString('fa fa-chevron-left', $html);
        $this->assertStringContainsString('treeview-menu', $html);
        $this->assertStringContainsString(url('admin/settings/mail'), $html);
    }

    public function test_active_state_from_url_pattern_and_children(): void
    {
        $html = $this->render(function (Menu $menu) {
            $menu->group('Main', function (Group $group) {
                $group->item('Users', fn (Item $item) => $item->route('admin.users.index'));
                $group->item('Members', fn (Item $item) => $item->isActiveWhen('admin/users/*'));
                $group->item('Roles', fn (Item $item) => $item->route('admin.roles.index'));
                $group->item('Parent', function (Item $item) {
                    $item->item('Child', fn (Item $item) => $item->url(url('admin/users/42/edit')));
                });
            });
        }, 'admin/users/42/edit');

        preg_match_all('/<li class="([^"]*)">\s*<a[^>]*>\s*<i[^>]*><\/i>\s*<span>(\w+)/', $html, $matches, PREG_SET_ORDER);
        $active = [];
        foreach ($matches as [, $class, $name]) {
            $active[$name] = str_contains($class, 'active');
        }

        $this->assertTrue($active['Users'], 'An item is active below its URL.');
        $this->assertTrue($active['Members'], 'isActiveWhen() marks the item active.');
        $this->assertFalse($active['Roles']);
        $this->assertTrue($active['Parent'], 'A parent is active when a child is.');
    }

    // badges-and-appends.md ------------------------------------------------

    public function test_badges_and_appends(): void
    {
        $html = $this->render(function (Menu $menu) {
            $menu->group('Main', function (Group $group) {
                $group->item('Users', function (Item $item) {
                    $item->badge(5, 'bg-green');
                    $item->badge('count');
                    $item->append('admin.users.create', 'fa fa-plus', 'New user');
                    $item->append(function (Append $append) {
                        $append->route('admin.roles.index');
                        $append->icon('fa fa-lock');
                        $append->name('Roles');
                    });
                });
            });
        });

        $this->assertStringContainsString('bg-green">5<', $html);
        $this->assertStringContainsString('>count<', $html);
        $this->assertStringContainsString('title="New user"', $html);
        $this->assertStringContainsString(url('admin/users/create'), $html);
        $this->assertStringContainsString('fa fa-plus', $html);
        $this->assertStringContainsString('title="Roles"', $html);
        $this->assertStringContainsString('fa fa-lock', $html);
    }

    // permissions.md -------------------------------------------------------

    public function test_authorize_with_booleans_hides_the_entry_and_its_children(): void
    {
        $html = $this->render(function (Menu $menu) {
            $menu->group('Visible', function (Group $group) {
                $group->item('Shown');
                $group->item('Hidden item', function (Item $item) {
                    $item->authorize(false);
                    $item->item('Hidden child');
                });
                $group->item('With badge', function (Item $item) {
                    $item->badge('secret')->authorize(false);
                    $item->append('admin.users.create', 'fa fa-plus')->authorize(false);
                });
            });
            $menu->group('Hidden group', function (Group $group) {
                $group->authorize(false);
                $group->item('Inside hidden group');
            });
        });

        $this->assertStringContainsString('Shown', $html);
        $this->assertStringNotContainsString('Hidden item', $html);
        $this->assertStringNotContainsString('Hidden child', $html);
        $this->assertStringNotContainsString('secret', $html);
        $this->assertStringNotContainsString('fa fa-plus', $html);
        $this->assertStringNotContainsString('Hidden group', $html);
        $this->assertStringNotContainsString('Inside hidden group', $html);
    }

    public function test_spatie_driver_uses_the_gate(): void
    {
        config()->set('sidebar.permissions.driver', 'spatie');
        Gate::define('roles.view', fn ($user) => $user->getKey() === 1);
        $this->actingAs((new \Illuminate\Foundation\Auth\User())->forceFill(['id' => 1]));

        $html = $this->render(function (Menu $menu) {
            $menu->group('Main', function (Group $group) {
                $group->item('Roles', fn (Item $item) => $item->authorizePermission('roles.view'));
                $group->item('Billing', fn (Item $item) => $item->authorizePermission('billing.view'));
            });
        });

        $this->assertStringContainsString('Roles', $html);
        $this->assertStringNotContainsString('Billing', $html);
    }

    public function test_none_driver_denies_permission_names_but_keeps_booleans(): void
    {
        $html = $this->render(function (Menu $menu) {
            $menu->group('Main', function (Group $group) {
                $group->item('By name', fn (Item $item) => $item->authorizePermission('anything'));
                $group->item('By boolean', fn (Item $item) => $item->authorize(true));
            });
        });

        $this->assertStringNotContainsString('By name', $html);
        $this->assertStringContainsString('By boolean', $html);
    }

    public function test_custom_permission_resolver_wins_over_the_driver(): void
    {
        config()->set('sidebar.permissions.driver', 'spatie');
        config()->set('sidebar.permissions.resolver', DocsPermissionResolver::class);

        $html = $this->render(function (Menu $menu) {
            $menu->group('Main', function (Group $group) {
                $group->item('Allowed', fn (Item $item) => $item->authorizePermission('team.allowed'));
                $group->item('Denied', fn (Item $item) => $item->authorizePermission('team.denied'));
            });
        });

        $this->assertStringContainsString('Allowed', $html);
        $this->assertStringNotContainsString('Denied', $html);
    }

    // caching.md -----------------------------------------------------------

    public function test_user_based_cache_keeps_one_sidebar_per_user(): void
    {
        config()->set('sidebar.cache.method', 'user-based');
        DocsSidebar::$callback = fn (Menu $menu) => $menu->group('Main', fn (Group $group) => $group->item('User ' . auth()->id()));
        $manager = $this->app->make(SidebarManager::class)->register(DocsSidebar::class);

        $this->actingAs(new GenericUser(['id' => 1]));
        $manager->resolve();
        $manager->resolve();
        $this->actingAs(new GenericUser(['id' => 2]));
        $manager->resolve();

        $this->assertSame(2, DocsSidebar::$builds);
        $this->assertStringContainsString('User 2', (string) app(SidebarRenderer::class)->render(app(DocsSidebar::class)));
    }

    public function test_a_should_flush_cache_event_flushes_the_cache(): void
    {
        config()->set('sidebar.cache.method', 'static');
        Event::listen(ShouldFlushCache::class, FlushesSidebarCache::class);
        DocsSidebar::$callback = fn (Menu $menu) => $menu->group('Main');
        $manager = $this->app->make(SidebarManager::class)->register(DocsSidebar::class);

        $manager->resolve();
        $manager->resolve();
        event(new DocsRoleUpdated());
        $manager->resolve();

        $this->assertSame(2, DocsSidebar::$builds);
    }

    // advanced/ ------------------------------------------------------------

    public function test_multiple_sidebars_with_a_view_creator(): void
    {
        DocsSidebar::$callback = fn (Menu $menu) => $menu->group('Main', fn (Group $group) => $group->item('Account home'));
        $this->app->make(SidebarManager::class)->register(DocsSidebar::class);

        View::addLocation(__DIR__ . '/Fixtures/views');
        View::creator('admin-layout', function ($view) {
            $view->with('menu', app(SidebarRenderer::class)->render(app(DocsSidebar::class)));
        });

        Route::middleware('sidebar')->get('/account', fn () => view('admin-layout'));

        $this->assertStringContainsString('Account home', $this->get('/account')->getContent());
    }

    public function test_extending_a_sidebar_merges_groups_by_name(): void
    {
        $html = $this->render(function (Menu $menu) {
            $menu->group('Content', fn (Group $group) => $group->item('Pages'));
            $menu->add((new DocsBlogExtender())->extendWith(app(Menu::class)));
        });

        $this->assertSame(1, substr_count($html, 'menu-title">Content'));
        $this->assertStringContainsString('Pages', $html);
        $this->assertStringContainsString('Posts', $html);
    }

    public function test_the_renderer_can_be_swapped(): void
    {
        $this->app->bind(SidebarRenderer::class, DocsJsonRenderer::class);

        $json = $this->render(function (Menu $menu) {
            $menu->group('Main', fn (Group $group) => $group->item('Users', fn (Item $item) => $item->route('admin.users.index')));
        });

        $this->assertSame('Users', json_decode($json, true)[0]['items'][0]['name']);
    }

    // views-and-templates.md -----------------------------------------------

    public static function templates(): array
    {
        return [
            'AdminLTE2' => ['AdminLTE2', 'treeview-menu', 'menu-title'],
            'AdminLTE3' => ['AdminLTE3', 'nav-treeview', 'nav-header'],
            'AdminLV' => ['AdminLV', 'nav-treeview', 'nav-header'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('templates')]
    public function test_every_template_renders_the_menu(string $template, string $submenu, string $heading): void
    {
        config()->set('sidebar.view', $template);
        $this->app['view']->getFinder()->flush();
        $this->app['view']->getFinder()->replaceNamespace('sidebar', []);
        $this->reloadProvider();

        $html = $this->render(function (Menu $menu) {
            $menu->group('Main', function (Group $group) {
                $group->item('Settings', function (Item $item) {
                    $item->badge('new', 'badge-danger');
                    $item->item('General', fn (Item $item) => $item->route('admin.settings.general'));
                });
            });
        });

        $this->assertStringContainsString($submenu, $html);
        $this->assertStringContainsString($heading, $html);
        $this->assertStringContainsString('General', $html);
    }

    public function test_adminlv_uses_bootstrap_5_badge_classes(): void
    {
        config()->set('sidebar.view', 'AdminLV');
        $this->app['view']->getFinder()->replaceNamespace('sidebar', []);
        $this->reloadProvider();

        $html = $this->render(function (Menu $menu) {
            $menu->group('Main', function (Group $group) {
                $group->item('A', fn (Item $item) => $item->badge('1'));
                $group->item('B', fn (Item $item) => $item->badge('2', 'badge-danger'));
                $group->item('C', fn (Item $item) => $item->badge('3', 'bg-success'));
            });
        });

        $this->assertStringContainsString('class="right badge bg-secondary">1<', $html);
        $this->assertStringContainsString('class="right badge bg-danger">2<', $html);
        $this->assertStringContainsString('class="right badge bg-success">3<', $html);
        $this->assertStringContainsString('data-widget="treeview"', $html);
    }
}

class DocsSidebar implements Sidebar, ShouldCache
{
    use CacheableTrait;

    public static int $builds = 0;

    public static ?\Closure $callback = null;

    public function __construct(protected Menu $menu)
    {
    }

    public function build(): void
    {
        static::$builds++;

        if (static::$callback) {
            (static::$callback)($this->menu);
        }
    }

    public function getMenu(): Menu
    {
        return $this->menu;
    }
}

class DocsCounter
{
    public function __construct(public int $count)
    {
    }
}

class DocsPermissionResolver implements PermissionResolver
{
    public function allows(string $permission): bool
    {
        return $permission === 'team.allowed';
    }
}

class DocsRoleUpdated implements ShouldFlushCache
{
}

class DocsBlogExtender implements SidebarExtender
{
    public function extendWith(Menu $menu)
    {
        $menu->group('Content', function (Group $group) {
            $group->item('Posts', fn (Item $item) => $item->route('admin.posts.index'));
        });

        return $menu;
    }
}

class DocsJsonRenderer implements SidebarRenderer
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
