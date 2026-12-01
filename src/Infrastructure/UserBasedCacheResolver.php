<?php

namespace Wikigods\Sidebar\Infrastructure;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository as Config;

class UserBasedCacheResolver implements SidebarResolver
{
    /**
     * @var Cache
     */
    protected $cache;

    /**
     * @var Config
     */
    protected $config;

    /**
     * @var ContainerResolver
     */
    protected $resolver;

    /**
     * @var Guard
     */
    protected $guard;

    /**
     * @param ContainerResolver $resolver
     * @param Cache             $cache
     * @param Guard             $guard
     * @param Config            $config
     */
    public function __construct(ContainerResolver $resolver, Cache $cache, Guard $guard, Config $config)
    {
        $this->cache    = $cache;
        $this->resolver = $resolver;
        $this->guard    = $guard;
        $this->config   = $config;
    }

    /**
     * @param $name
     *
     * @throws \Wikigods\Sidebar\Exceptions\CacheTagsNotSupported
     * @return Sidebar
     */
    public function resolve($name)
    {
        // Throws CacheTagsNotSupported when the store cannot tag entries.
        (new SupportsCacheTags())->isSatisfiedBy($this->cache);

        $userId = $this->guard->check() ? $this->guard->user()->getAuthIdentifier() : null;
        $ttl    = CacheDuration::seconds($this->config);

        return $this->cache->tags(CacheKey::get($name))->remember(CacheKey::get($name, $userId), $ttl, function () use ($name) {
            return $this->resolver->resolve($name);
        });
    }
}
