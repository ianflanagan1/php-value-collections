<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use IanFlanagan\PhpResultType\Value;

/**
 * What a partition gives: a collection of what passed the test, and one of the rest.
 *
 * @template-covariant C of Value
 */
final readonly class ImmutablePartition implements Value
{
    /**
     * @param  C  $passing
     * @param  C  $rest
     */
    private function __construct(
        public Value $passing,
        public Value $rest,
    ) {
    }

    /**
     * The two together.
     *
     * @template NewC of Value
     *
     * @param  NewC  $passing
     * @param  NewC  $rest
     * @return self<NewC>
     */
    public static function of(Value $passing, Value $rest): self
    {
        return new self($passing, $rest);
    }
}
