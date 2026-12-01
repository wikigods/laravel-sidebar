<?php

namespace Wikigods\Sidebar\Authorization;

interface PermissionResolver
{
    public function allows(string $permission): bool;
}
