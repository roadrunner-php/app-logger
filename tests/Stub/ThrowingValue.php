<?php

declare(strict_types=1);

namespace RoadRunner\Logger\Tests\Stub;

final class ThrowingValue implements \Stringable
{
    public function __construct(
        private readonly string $error,
    ) {}

    #[\Override]
    public function __toString(): string
    {
        throw new \RuntimeException($this->error);
    }
}
