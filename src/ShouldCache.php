<?php

namespace Wikigods\Sidebar;

/**
 * Marks a sidebar as cacheable.
 *
 * Uses PHP's native __serialize()/__unserialize() (provided by
 * Traits\CacheableTrait) instead of the deprecated Serializable interface.
 */
interface ShouldCache
{
    /**
     * @return array
     */
    public function getCacheables();

    public function __serialize(): array;

    public function __unserialize(array $data): void;
}
