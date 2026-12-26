<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests\Fixtures;

final readonly class Circle implements Shape
{
    private function __construct(public int $size)
    {
    }

    public static function of(int $size): self
    {
        return new self($size);
    }
}
