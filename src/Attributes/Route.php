<?php

namespace NightCommit\PHP\Route\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
readonly class Route
{
    /**
     * @param array<int,mixed> $constraints
     * @param array<int,mixed> $middlewares
     * @param array<int,mixed> $afterwares
     */
    public function __construct(
        public ?string $path = null,
        public ?string $methods = null,
        public ?string $name = null,
        public array $constraints = [],
        public array $middlewares = [],
        public array $afterwares = [],
    ) {}
}
