<?php

namespace Wikigods\Sidebar\Tests;

use Illuminate\Support\ServiceProvider;
use Wikigods\Sidebar\Append;
use Wikigods\Sidebar\Authorization\NullPermissionResolver;
use Wikigods\Sidebar\Authorization\PermissionResolver;
use Wikigods\Sidebar\Authorization\SpatiePermissionResolver;
use Wikigods\Sidebar\Badge;
use Wikigods\Sidebar\Domain\DefaultAppend;
use Wikigods\Sidebar\Domain\DefaultBadge;
use Wikigods\Sidebar\Domain\DefaultGroup;
use Wikigods\Sidebar\Domain\DefaultItem;
use Wikigods\Sidebar\Domain\DefaultMenu;
use Wikigods\Sidebar\Group;
use Wikigods\Sidebar\Infrastructure\ContainerResolver;
use Wikigods\Sidebar\Infrastructure\NullSidebarFlusher;
use Wikigods\Sidebar\Infrastructure\SidebarFlusher;
use Wikigods\Sidebar\Infrastructure\SidebarResolver;
use Wikigods\Sidebar\Infrastructure\StaticCacheResolver;
use Wikigods\Sidebar\Item;
use Wikigods\Sidebar\Menu;
use Wikigods\Sidebar\Middleware\ResolveSidebars;
use Wikigods\Sidebar\Presentation\Illuminate\IlluminateSidebarRenderer;
use Wikigods\Sidebar\Presentation\SidebarRenderer;
use Wikigods\Sidebar\SidebarManager;
use Wikigods\Sidebar\SidebarServiceProvider;

class SidebarServiceProviderTest extends TestCase
{
    public function test_it_merges_the_package_configuration(): void
    {
        $this->assertSame('AdminLTE2', config('sidebar.view'));
        $this->assertSame(1440, config('sidebar.cache.duration'));
        $this->assertSame('sidebar', config('sidebar.middleware.alias'));
    }

    public function test_it_binds_the_default_domain_implementations(): void
    {
        $this->assertInstanceOf(DefaultMenu::class, $this->app->make(Menu::class));
        $this->assertInstanceOf(DefaultGroup::class, $this->app->make(Group::class));
        $this->assertInstanceOf(DefaultItem::class, $this->app->make(Item::class));
        $this->assertInstanceOf(DefaultBadge::class, $this->app->make(Badge::class));
        $this->assertInstanceOf(DefaultAppend::class, $this->app->make(Append::class));
        $this->assertInstanceOf(IlluminateSidebarRenderer::class, $this->app->make(SidebarRenderer::class));
        $this->assertSame($this->app->make(SidebarManager::class), $this->app->make(SidebarManager::class));
    }

    public function test_it_resolves_the_cache_strategy_from_configuration(): void
    {
        $this->assertInstanceOf(ContainerResolver::class, $this->app->make(SidebarResolver::class));
        $this->assertInstanceOf(NullSidebarFlusher::class, $this->app->make(SidebarFlusher::class));

        config()->set('sidebar.cache.method', 'static');

        $this->assertInstanceOf(StaticCacheResolver::class, $this->app->make(SidebarResolver::class));
    }

    public function test_it_resolves_the_permission_driver_from_configuration(): void
    {
        $this->assertInstanceOf(NullPermissionResolver::class, $this->app->make(PermissionResolver::class));

        config()->set('sidebar.permissions.driver', 'spatie');

        $this->assertInstanceOf(SpatiePermissionResolver::class, $this->app->make(PermissionResolver::class));
    }

    public function test_it_registers_the_middleware_alias(): void
    {
        $this->assertSame(ResolveSidebars::class, $this->app['router']->getMiddleware()['sidebar']);
    }

    public function test_it_registers_the_install_command(): void
    {
        $this->assertArrayHasKey('sidebar:install', \Illuminate\Support\Facades\Artisan::all());
    }

    public function test_it_keeps_the_publish_tags(): void
    {
        $base = dirname(__DIR__);

        $config = ServiceProvider::pathsToPublish(SidebarServiceProvider::class, 'sidebar-config');
        $this->assertSame([$this->path($base . '/config/sidebar.php')], array_map([$this, 'path'], array_keys($config)));

        foreach (['sidebar-views' => 'adminlte-2', 'sidebar-views-adminlte2' => 'adminlte-2', 'sidebar-views-adminlte3' => 'adminlte-3', 'sidebar-views-adminlv' => 'adminlv'] as $tag => $directory) {
            $paths = ServiceProvider::pathsToPublish(SidebarServiceProvider::class, $tag);

            $this->assertSame(
                [$this->path($base . '/resources/views/' . $directory)],
                array_map([$this, 'path'], array_keys($paths)),
                "Unexpected source for tag [{$tag}]"
            );
        }
    }

    public function test_it_loads_the_selected_template_views(): void
    {
        $hints = $this->app['view']->getFinder()->getHints();

        $this->assertArrayHasKey('sidebar', $hints);
        $this->assertStringEndsWith('adminlte-2', $this->path($hints['sidebar'][0]));
    }

    private function path(string $path): string
    {
        $real = realpath($path) ?: $path;

        return str_replace('\\', '/', $real);
    }
}
