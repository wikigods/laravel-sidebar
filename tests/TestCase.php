<?php

namespace Wikigods\Sidebar\Tests;

use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Wikigods\Sidebar\SidebarServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        // Publish paths are static: start every test from a clean list.
        ServiceProvider::$publishes = [];
        ServiceProvider::$publishGroups = [];

        parent::setUp();
    }

    protected function getPackageProviders($app): array
    {
        return [SidebarServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('sidebar.permissions.driver', 'none');
    }
}
