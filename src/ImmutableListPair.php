<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use IanFlanagan\PhpResultType\Value;

/**
 * Two elements side by side: one from each of the lists ImmutableList::zip() takes, or an element of the
 * list ImmutableList::pairs() takes and the next.
 *
 * @template-covariant L
 * @template-covariant R
 */
final readonly class ImmutableListPair implements Value
{
    /**
     * @param  L  $left
     * @param  R  $right
     */
    private function __construct(
        public mixed $left,
        public mixed $right,
    ) {
    }

    /**
     * The two together.
     *
     * @template NewL
     * @template NewR
     *
     * @param  NewL  $left
     * @param  NewR  $right
     * @return self<NewL, NewR>
     */
    public static function of(mixed $left, mixed $right): self
    {
        return new self($left, $right);
    }
}
