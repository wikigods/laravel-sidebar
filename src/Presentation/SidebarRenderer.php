<?php

namespace Wikigods\Sidebar\Presentation;

use Wikigods\Sidebar\Sidebar;

interface SidebarRenderer
{
    /**
     * @param Sidebar $sidebar
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function render(Sidebar $sidebar);
}
