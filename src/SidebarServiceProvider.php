<?php

namespace Wikigods\Sidebar;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\View;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Wikigods\Sidebar\Authorization\NullPermissionResolver;
use Wikigods\Sidebar\Authorization\PermissionResolver;
use Wikigods\Sidebar\Authorization\SentinelPermissionResolver;
use Wikigods\Sidebar\Authorization\SpatiePermissionResolver;
use Wikigods\Sidebar\Commands\SidebarInstallCommand;
use Wikigods\Sidebar\Domain\DefaultAppend;
use Wikigods\Sidebar\Domain\DefaultBadge;
use Wikigods\Sidebar\Domain\DefaultGroup;
use Wikigods\Sidebar\Domain\DefaultItem;
use Wikigods\Sidebar\Domain\DefaultMenu;
use Wikigods\Sidebar\Exceptions\LogicException;
use Wikigods\Sidebar\Infrastructure\SidebarFlusher;
use Wikigods\Sidebar\Infrastructure\SidebarFlusherFactory;
use Wikigods\Sidebar\Infrastructure\SidebarResolver;
use Wikigods\Sidebar\Infrastructure\SidebarResolverFactory;
use Wikigods\Sidebar\Middleware\ResolveSidebars;
use Wikigods\Sidebar\Presentation\Illuminate\IlluminateSidebarRenderer;
use Wikigods\Sidebar\Presentation\SidebarRenderer;

class SidebarServiceProvider extends PackageServiceProvider
{
    /**
     * Built-in templates: config value => directory in resources/views.
     */
    public const TEMPLATES = [
        'AdminLTE2' => 'adminlte-2',
        'AdminLTE3' => 'adminlte-3',
        'AdminLV' => 'adminlv',
    ];

    public function configurePackage(Package $package): void
    {
        // shortName() resolves to "sidebar": config key, view namespace and
        // publish tags (sidebar-config, sidebar-views) keep their names.
        $package
            ->name('laravel-sidebar')
            ->hasConfigFile()
            ->hasCommand(SidebarInstallCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->bind(SidebarResolver::class, function (Application $app) {
            return $app->make(SidebarResolverFactory::getClassName(
                $app['config']->get('sidebar.cache.method')
            ));
        });

        $this->app->bind(SidebarFlusher::class, function (Application $app) {
            return $app->make(SidebarFlusherFactory::getClassName(
                $app['config']->get('sidebar.cache.method')
            ));
        });

        $this->app->singleton(SidebarManager::class);

        $this->app->bind(PermissionResolver::class, function (Application $app) {
            $resolver = $app['config']->get('sidebar.permissions.resolver');

            if ($resolver) {
                return $app->make($resolver);
            }

            return match ($app['config']->get('sidebar.permissions.driver', 'spatie')) {
                'spatie' => new SpatiePermissionResolver($app['auth']->guard()),
                'sentinel' => new SentinelPermissionResolver($app),
                'none' => new NullPermissionResolver(),
                default => throw new LogicException(
                    'The configured sidebar permission driver is not supported.'
                ),
            };
        });

        $this->app->bind(Menu::class, DefaultMenu::class);
        $this->app->bind(Group::class, DefaultGroup::class);
        $this->app->bind(Item::class, DefaultItem::class);
        $this->app->bind(Badge::class, DefaultBadge::class);
        $this->app->bind(Append::class, DefaultAppend::class);
        $this->app->bind(SidebarRenderer::class, IlluminateSidebarRenderer::class);
    }

    public function packageBooted(): void
    {
        $this->registerViews();
        $this->registerMiddlewareAlias();
        $this->registerSidebar();
    }

    /**
     * Load the selected template under the "sidebar::" namespace and publish
     * every template (sidebar-views-adminlte2 / -adminlte3) plus the selected
     * one under the generic sidebar-views tag.
     */
    protected function registerViews(): void
    {
        $shortName = $this->package->shortName();
        $selected = (string) config('sidebar.view');
        $selected = array_key_exists($selected, self::TEMPLATES) ? $selected : 'AdminLTE2';
        $destination = base_path('resources/views/vendor/' . $shortName);

        foreach (self::TEMPLATES as $template => $directory) {
            $location = $this->package->basePath("/../resources/views/{$directory}");

            $this->publishes([$location => $destination], $shortName . '-views-' . strtolower($template));

            if ($template === $selected) {
                $this->loadViewsFrom($location, $shortName);
                $this->publishes([$location => $destination], $shortName . '-views');
            }
        }
    }

    protected function registerMiddlewareAlias(): void
    {
        $this->app['router']->aliasMiddleware(
            config('sidebar.middleware.alias', 'sidebar'),
            config('sidebar.middleware.class', ResolveSidebars::class)
        );
    }

    protected function registerSidebar(): void
    {
        $sidebar = config('sidebar.sidebar.class');

        if (! $sidebar) {
            return;
        }

        if (! class_exists($sidebar) || ! is_subclass_of($sidebar, Sidebar::class)) {
            throw new LogicException(
                'The configured sidebar class must exist and implement Wikigods\\Sidebar\\Sidebar.'
            );
        }

        $this->app->make(SidebarManager::class)->register($sidebar);

        $targetView = config('sidebar.sidebar.view');
        $viewDataKey = config('sidebar.sidebar.key', 'sidebar');

        if (! $targetView) {
            return;
        }

        View::creator($targetView, function ($view) use ($sidebar, $viewDataKey): void {
            $view->with(
                $viewDataKey,
                app(SidebarRenderer::class)->render(app($sidebar))
            );
        });
    }
}
