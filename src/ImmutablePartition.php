<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use IanFlanagan\PhpResultType\Value;

/**
 * What a partition gives: a collection of what passed the test, and one of the rest.
 *
 * @template-covariant C of Value|array<array-key, mixed>
 */
final readonly class ImmutablePartition implements Value
{
    /**
     * @param  C  $passing
     * @param  C  $rest
     */
    private function __construct(
        public Value|array $passing,
        public Value|array $rest,
    ) {
    }

    /**
     * The two together.
     *
     * @template NewC of Value|array<array-key, mixed>
     *
     * @param  NewC  $passing
     * @param  NewC  $rest
     * @return self<NewC>
     */
    public static function of(Value|array $passing, Value|array $rest): self
    {
        return new self($passing, $rest);
    }
}
