<?php

namespace Wikigods\Sidebar\Infrastructure;

use Wikigods\Sidebar\Sidebar;

interface SidebarResolver
{
    /**
     * @param string $name
     *
     * @return Sidebar
     */
    public function resolve($name);
}
