<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueEquality\Key;
use IanFlanagan\PhpValueEquality\KeyError;
use NoDiscard;
use UnitEnum;

/**
 * The shared bag: any number of values of one type, each held once or more, in no order. It
 * finds a member by equality, as Equality::equal() defines it, never by which instance it is,
 * and says how many times it holds each. It is what a map from a member to a number stands in
 * for badly: no bag holds a member no times, or fewer.
 *
 * Nothing changes a bag: with(), without() and plus() each return another. It lists its members
 * in the order each was first added, which is no part of the value: two bags that hold the same
 * members the same number of times are equal under Equality::equal(), in whatever order each
 * was filled.
 *
 * A member is a value object, an enum case, a string or an integer. A value has no place in a
 * bag when Key::of() gives it no key, which is when it holds an object that is no value, or NAN:
 * fromList() and with() then return a Failure holding why, a KeyError.
 *
 * @template-covariant T of Value|UnitEnum|string|int
 */
final readonly class ImmutableBag implements Value
{
    /**
     * @param  array<string, ImmutableBagTally<T>>  $talliesByKey  Each member, with how many times the bag
     *                                                 holds it, under the member's key, as
     *                                                 Key::of() gives it, in the order the
     *                                                 members were first added. Read the members
     *                                                 with toList().
     */
    private function __construct(public array $talliesByKey)
    {
    }

    /**
     * The bag that holds nothing.
     *
     * @return self<never>
     */
    public static function empty(): self
    {
        return self::holding(self::noTallies());
    }

    /**
     * Returns a Success holding the bag of the list's elements, each held as many times as the
     * list holds an equal one, or a Failure holding why one of them has no key.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  list<U>  $members
     * @return Success<self<U>>|Failure<KeyError>
     */
    #[NoDiscard]
    public static function fromList(array $members): Success|Failure
    {
        $held = [];
        foreach ($members as $member) {
            $key = Key::of($member);
            if (! $key instanceof Success) {
                return $key;
            }

            $once = ImmutableBagTally::once($member);
            $held[$key->value] = array_key_exists($key->value, $held) ? ImmutableBagTally::plus($held[$key->value], $once) : $once;
        }

        return Success::of(self::holding($held));
    }

    /**
     * How many members the bag holds, counting each as many times as it is held.
     */
    public function size(): int
    {
        return array_sum(array_map(static fn (ImmutableBagTally $tally): int => $tally->count, $this->talliesByKey));
    }

    /**
     * How many times the bag holds a member equal to the value: none when it holds no such
     * member, as when the value has no key.
     *
     * @param  self<Value|UnitEnum|string|int>  $bag
     * @return non-negative-int
     */
    public static function count(self $bag, Value|UnitEnum|string|int $member): int
    {
        $key = Key::of($member);
        if (! $key instanceof Success || ! array_key_exists($key->value, $bag->talliesByKey)) {
            return 0;
        }

        return $bag->talliesByKey[$key->value]->count;
    }

    /**
     * The members, each as many times as the bag holds it, in the order each was first added:
     * what a loop over the bag visits.
     *
     * @return list<T>
     */
    public function toList(): array
    {
        return array_merge(...array_values(array_map(
            static fn (ImmutableBagTally $tally): array => array_pad(array: [], length: $tally->count, value: $tally->member),
            $this->talliesByKey,
        )));
    }

    /**
     * Returns a Success holding the bag holding the member once more, or a Failure holding why
     * the member has no key. A member the bag didn't hold comes after the others.
     *
     * @template Held of Value|UnitEnum|string|int
     * @template Added of Value|UnitEnum|string|int
     *
     * @param  self<Held>  $bag
     * @param  Added  $member
     * @return Success<self<Held|Added>>|Failure<KeyError>
     */
    #[NoDiscard]
    public static function with(self $bag, Value|UnitEnum|string|int $member): Success|Failure
    {
        $key = Key::of($member);
        if (! $key instanceof Success) {
            return $key;
        }

        $once = ImmutableBagTally::once($member);
        $tally = array_key_exists($key->value, $bag->talliesByKey) ? ImmutableBagTally::plus($bag->talliesByKey[$key->value], $once) : $once;

        return Success::of(self::holding(array_replace($bag->talliesByKey, [$key->value => $tally])));
    }

    /**
     * The bag holding the member equal to the value once less, the rest as they were. A bag that
     * holds no such member, as when the value has no key, is returned as it is.
     *
     * @template Held of Value|UnitEnum|string|int
     *
     * @param  self<Held>  $bag
     * @return self<Held>
     */
    public static function without(self $bag, Value|UnitEnum|string|int $member): self
    {
        $key = Key::of($member);
        if (! $key instanceof Success || ! array_key_exists($key->value, $bag->talliesByKey)) {
            return $bag;
        }

        $fewer = ImmutableBagTally::oneFewer($bag->talliesByKey[$key->value]);
        if ($fewer === null) {
            return self::holding(array_diff_key($bag->talliesByKey, [$key->value => $member]));
        }

        return self::holding(array_replace($bag->talliesByKey, [$key->value => $fewer]));
    }

    /**
     * The members of both bags, each as many times as the two hold it together: the first's
     * members, and then those only the other holds, in its order.
     *
     * @template Held of Value|UnitEnum|string|int
     * @template Added of Value|UnitEnum|string|int
     *
     * @param  self<Held>  $bag
     * @param  self<Added>  $other
     * @return self<Held|Added>
     */
    public static function plus(self $bag, self $other): self
    {
        $held = $bag->talliesByKey;
        foreach ($other->talliesByKey as $key => $tally) {
            $held[$key] = array_key_exists($key, $held) ? ImmutableBagTally::plus($held[$key], $tally) : $tally;
        }

        return self::holding($held);
    }

    /**
     * What the empty bag holds. PHPStan reads no member type from a bare [] where an argument
     * should say one, and reads it from this return type.
     *
     * @return array<string, ImmutableBagTally<never>>
     */
    private static function noTallies(): array
    {
        return [];
    }

    /**
     * The one place a bag is built. Every tally is already under its member's key: a factory
     * method put it there, or it comes from a bag.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  array<string, ImmutableBagTally<U>>  $talliesByKey
     * @return self<U>
     */
    private static function holding(array $talliesByKey): self
    {
        return new self($talliesByKey);
    }
}
