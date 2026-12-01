<?php

namespace Wikigods\Sidebar\Tests\Fixtures;

use Wikigods\Sidebar\Badge;
use Wikigods\Sidebar\Group;
use Wikigods\Sidebar\Item;
use Wikigods\Sidebar\Menu;
use Wikigods\Sidebar\ShouldCache;
use Wikigods\Sidebar\Sidebar;
use Wikigods\Sidebar\Traits\CacheableTrait;

class TestSidebar implements Sidebar, ShouldCache
{
    use CacheableTrait;

    public static int $builds = 0;

    public function __construct(protected Menu $menu)
    {
    }

    public function build()
    {
        static::$builds++;

        $this->menu->group('Main', function (Group $group): void {
            $group->item('Dashboard', function (Item $item): void {
                $item->url('/dashboard');
                $item->icon('fa fa-dashboard');
                $item->badge(function (Badge $badge): void {
                    $badge->setValue('new');
                });
            });
        });
    }

    public function getMenu()
    {
        return $this->menu;
    }
}
