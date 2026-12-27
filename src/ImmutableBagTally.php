<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use IanFlanagan\PhpResultType\Value;
use UnitEnum;

/**
 * A member and how many times a bag holds it, which is once or more: what an ImmutableBag holds for each
 * of its members, in place of a pair told apart by position. No tally counts nothing, so no
 * factory method takes a number.
 *
 * @template-covariant T of Value|UnitEnum|string|int
 */
final readonly class ImmutableBagTally implements Value
{
    /**
     * @param  T  $member
     * @param  positive-int  $count
     */
    private function __construct(
        public Value|UnitEnum|string|int $member,
        public int $count,
    ) {
    }

    /**
     * The tally of a member held once.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  U  $member
     * @return self<U>
     */
    public static function once(Value|UnitEnum|string|int $member): self
    {
        return self::counting(member: $member, count: 1);
    }

    /**
     * The tally's member, counted as many times as the tally and the other count together. The
     * other's member doesn't enter into it: a bag adds two tallies of equal members.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  self<U>  $tally
     * @param  self<Value|UnitEnum|string|int>  $other
     * @return self<U>
     */
    public static function plus(self $tally, self $other): self
    {
        return self::counting($tally->member, $tally->count + $other->count);
    }

    /**
     * The member counted once less, or null for a member held once, since no tally counts
     * nothing.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  self<U>  $tally
     * @return self<U>|null
     */
    public static function oneFewer(self $tally): ?self
    {
        return $tally->count > 1 ? self::counting($tally->member, $tally->count - 1) : null;
    }

    /**
     * The one place a tally is built.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  U  $member
     * @param  positive-int  $count
     * @return self<U>
     */
    private static function counting(Value|UnitEnum|string|int $member, int $count): self
    {
        return new self($member, $count);
    }
}
