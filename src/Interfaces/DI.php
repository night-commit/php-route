<?php

namespace NightCommit\PHP\Route\Interfaces;

interface DI
{
    /**
     * @template T of object
     *
     * @param class-string<T> $class
     * @param T[] $context
     *
     * @return T
     */
    public function get(string $class, ...$context): mixed;

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return bool
     */
    public function has(string $class): bool;
}
