<?php

declare(strict_types=1);

namespace RoadRunner\Logger\Tests\Stub;

final class ThrowingJsonValue implements \JsonSerializable
{
    public function __construct(
        private readonly string $error,
    ) {}

    #[\Override]
    public function jsonSerialize(): mixed
    {
        throw new \RuntimeException($this->error);
    }
}
