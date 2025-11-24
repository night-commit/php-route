<?php

namespace NightCommit\PHP\Route;

use NightCommit\PHP\Route\Interfaces\Cache;

class FileCache implements Cache
{
    public function __construct(private string $cachePath)
    {
    }

    /**
    * @param string $name
    * @param array<int, mixed> $context
    *
    * @return null|mixed
    */
    public function get(?string $name = null): mixed
    {
        is_array($cache = require $this->cachePath)
        ?: $cache = null;

        return $cache[$name] ?? $cache;
    }

    /**
    * @param string $name
    * @param mixed $value
    *
    * @return void
    */
    public function set(string $name, mixed $value): void
    {
        $cache = $this->get() ?? [];
        $cache[$name] = $value;

        file_put_contents(
            $this->cachePath,
            "<?php\n\nreturn ". var_export($cache, true) . ";\n",
            LOCK_EX
        );
    }
}
