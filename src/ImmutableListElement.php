<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use IanFlanagan\PhpResultType\Value;

/**
 * An element of a list and its position, which counts from 0: what ImmutableList::indexed() gives.
 *
 * @template-covariant T
 */
final readonly class ImmutableListElement implements Value
{
    /**
     * @param  non-negative-int  $position
     * @param  T  $element
     */
    private function __construct(
        public int $position,
        public mixed $element,
    ) {
    }

    /**
     * The two together.
     *
     * @template NewT
     *
     * @param  non-negative-int  $position
     * @param  NewT  $element
     * @return self<NewT>
     */
    public static function of(int $position, mixed $element): self
    {
        return new self($position, $element);
    }
}
