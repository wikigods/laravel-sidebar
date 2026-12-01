<?php

namespace Wikigods\Sidebar\Traits;

trait CacheableTrait
{
    /**
     * Return the properties that should be included when the object is cached.
     */
    public function __serialize(): array
    {
        $data = [];

        foreach ($this->getCacheables() as $cacheable) {
            $data[$cacheable] = $this->{$cacheable};
        }

        return $data;
    }

    /**
     * Restore the properties that were included in the cached object.
     */
    public function __unserialize(array $data): void
    {
        foreach ($data as $key => $value) {
            $this->{$key} = $value;
        }
    }

    /**
     * @return array
     */
    public function getCacheables(): array
    {
        return $this->cacheables ?? ['menu'];
    }
}
