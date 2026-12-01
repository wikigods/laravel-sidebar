<?php

namespace Wikigods\Sidebar\Tests;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Wikigods\Sidebar\Domain\DefaultItem;
use Wikigods\Sidebar\Exceptions\CacheTagsNotSupported;
use Wikigods\Sidebar\Exceptions\LogicException;
use Wikigods\Sidebar\Infrastructure\CacheKey;
use Wikigods\Sidebar\Infrastructure\UserBasedCacheResolver;
use Wikigods\Sidebar\Presentation\SidebarRenderer;
use Wikigods\Sidebar\SidebarManager;
use Wikigods\Sidebar\SidebarServiceProvider;
use Wikigods\Sidebar\Tests\Fixtures\TestSidebar;

class SidebarIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        TestSidebar::$builds = 0;
    }

    public function test_the_middleware_builds_the_sidebar_and_the_view_renders_it(): void
    {
        $this->app->make(SidebarManager::class)->register(TestSidebar::class);

        Route::middleware('sidebar')->get('/admin', function () {
            return (string) app(SidebarRenderer::class)->render(app(TestSidebar::class));
        });

        $html = $this->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('Dashboard', $html);
        $this->assertStringContainsString('/dashboard', $html);
        $this->assertStringContainsString('new', $html);
        $this->assertSame(1, TestSidebar::$builds);
    }

    public function test_the_configured_sidebar_is_shared_with_the_target_view(): void
    {
        config()->set('sidebar.sidebar.class', TestSidebar::class);
        config()->set('sidebar.sidebar.view', 'admin-layout');
        config()->set('sidebar.sidebar.key', 'menu');

        (new SidebarServiceProvider($this->app))->register()->boot();

        View::addLocation(__DIR__ . '/Fixtures/views');

        Route::middleware('sidebar')->get('/admin', fn () => view('admin-layout'));

        $html = $this->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('<nav>', $html);
        $this->assertStringContainsString('Dashboard', $html);
    }

    public function test_an_invalid_sidebar_class_is_rejected(): void
    {
        config()->set('sidebar.sidebar.class', \stdClass::class);

        $this->expectException(LogicException::class);

        (new SidebarServiceProvider($this->app))->register()->boot();
    }

    public function test_the_static_cache_converts_minutes_to_seconds(): void
    {
        config()->set('sidebar.cache.method', 'static');
        config()->set('sidebar.cache.duration', 10);

        $this->app->make(SidebarManager::class)->register(TestSidebar::class)->resolve();

        $this->assertTrue(cache()->has(CacheKey::get(TestSidebar::class)));

        $this->travel(9)->minutes();
        $this->assertTrue(cache()->has(CacheKey::get(TestSidebar::class)), 'Expired before the configured minutes.');

        $this->travel(2)->minutes();
        $this->assertFalse(cache()->has(CacheKey::get(TestSidebar::class)));
    }

    public function test_the_static_cache_builds_the_sidebar_once(): void
    {
        config()->set('sidebar.cache.method', 'static');

        $this->app->make(SidebarManager::class)->register(TestSidebar::class)->resolve();
        $this->app->make(SidebarManager::class)->resolve();

        $this->assertSame(1, TestSidebar::$builds);
    }

    public function test_user_based_cache_fails_loudly_without_cache_tags(): void
    {
        config()->set('cache.default', 'file');

        $this->expectException(CacheTagsNotSupported::class);

        $this->app->make(UserBasedCacheResolver::class)->resolve(TestSidebar::class);
    }

    public function test_badge_and_append_accept_strings_named_like_php_functions(): void
    {
        Route::get('/users/create', fn () => '')->name('route');
        $this->app['router']->getRoutes()->refreshNameLookups();

        $item = $this->app->make(DefaultItem::class);

        $item->badge('count');
        $item->append('route', 'fa fa-plus');

        $this->assertSame('count', $item->getBadges()->first()->getValue());
        $this->assertStringEndsWith('/users/create', $item->getAppends()->first()->getUrl());
        $this->assertSame('fa fa-plus', $item->getAppends()->first()->getIcon());
    }
}
