<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use IanFlanagan\PhpResultType\Value;
use UnitEnum;

/**
 * A key and the value a map holds under it: what ImmutableMap::fromEntries() takes and ImmutableMap::entries()
 * gives, in place of a pair told apart by position.
 *
 * @template-covariant K of Value|UnitEnum|string|int
 * @template-covariant V
 */
final readonly class ImmutableMapEntry implements Value
{
    /**
     * @param  K  $key
     * @param  V  $value
     */
    private function __construct(
        public Value|UnitEnum|string|int $key,
        public mixed $value,
    ) {
    }

    /**
     * The entry of the value under the key.
     *
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     *
     * @param  NewK  $key
     * @param  NewV  $value
     * @return self<NewK, NewV>
     */
    public static function of(Value|UnitEnum|string|int $key, mixed $value): self
    {
        return new self($key, $value);
    }
}
