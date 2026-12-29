<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use Closure;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueEquality\Key;
use IanFlanagan\PhpValueEquality\KeyError;
use OverflowException;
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
     * @param  array<int|string, ImmutableBagTally<T>>  $talliesByKey  Each member, with how many times the bag
     *                                                             holds it, under the member's key, as
     *                                                             Key::of() gives it, in the order the
     *                                                             members were first added. Read the members
     *                                                             with toList().
     */
    private function __construct(public array $talliesByKey)
    {
    }

    /**
     * An empty bag.
     *
     * @return self<never>
     */
    public static function empty(): self
    {
        return self::holding(self::noTallies());
    }

    /**
     * The bag of the list's elements, each held as many times as the list holds an equal one.
     * Fails when Key::of() gives an element no key.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  ImmutableList<U>  $members
     * @return Success<self<U>>|Failure<KeyError>
     */
    public static function fromList(ImmutableList $members): Success|Failure
    {
        $held = [];
        foreach ($members->items as $item) {
            $result = Key::of($item);
            if (! $result instanceof Success) {
                return $result;
            }

            $once = ImmutableBagTally::once($item);
            $held[$result->value] = array_key_exists($result->value, $held) ? $held[$result->value]->plus($once) : $once;
        }

        return Success::of(self::holding($held));
    }

    /**
     * The total of the members, each added as many times as it is held: 0 for an empty bag.
     * Fails when the total is outside the range of an integer.
     *
     * @param  self<int>  $bag
     * @return Success<int>|Failure<SumError>
     */
    public static function sum(self $bag): Success|Failure
    {
        return ImmutableList::sum($bag->toList());
    }

    /**
     * How many times the bag holds a member equal to the value: none when it holds no such
     * member, as when the value has no key.
     *
     * @return non-negative-int
     */
    public function count(Value|UnitEnum|string|int $member): int
    {
        $result = Key::of($member);
        if (! $result instanceof Success || ! array_key_exists($result->value, $this->talliesByKey)) {
            return 0;
        }

        return $this->talliesByKey[$result->value]->count;
    }

    /**
     * The bag holding the member once more. A member the bag didn't hold comes after the others.
     * Fails when Key::of() gives the member no key.
     *
     * @template Added of Value|UnitEnum|string|int
     *
     * @param  Added  $member
     * @return Success<self<T|Added>>|Failure<KeyError>
     */
    public function with(Value|UnitEnum|string|int $member): Success|Failure
    {
        $result = Key::of($member);
        if (! $result instanceof Success) {
            return $result;
        }

        $once = ImmutableBagTally::once($member);
        $tally = array_key_exists($result->value, $this->talliesByKey) ? $this->talliesByKey[$result->value]->plus(
            $once,
        ) : $once;

        return Success::of(self::holding(array_replace($this->talliesByKey, [$result->value => $tally])));
    }

    /**
     * The bag holding the member equal to the value once less, the rest as they were. A bag that
     * holds no such member, as when the value has no key, is returned as it is.
     *
     *
     * @return self<T>
     */
    public function without(Value|UnitEnum|string|int $member): self
    {
        $result = Key::of($member);
        if (! $result instanceof Success || ! array_key_exists($result->value, $this->talliesByKey)) {
            return $this;
        }

        $fewer = $this->talliesByKey[$result->value]->oneFewer();
        if ($fewer === null) {
            return self::holding(array_diff_key($this->talliesByKey, [$result->value => $member]));
        }

        return self::holding(array_replace($this->talliesByKey, [$result->value => $fewer]));
    }

    /**
     * The members of both bags, each as many times as the two hold it together: the first's
     * members, and then those only the other holds, in its order.
     *
     * @template Added of Value|UnitEnum|string|int
     *
     * @param  self<Added>  $other
     * @return self<T|Added>
     */
    public function plus(self $other): self
    {
        $held = $this->talliesByKey;
        foreach ($other->talliesByKey as $key => $tally) {
            $held[$key] = array_key_exists($key, $held) ? $held[$key]->plus($tally) : $tally;
        }

        return self::holding($held);
    }

    /**
     * The bag of the members that pass the test, in their order.
     *
     *
     * @param  Closure(T): bool  $passes
     * @return self<T>
     */
    public function filter(Closure $passes): self
    {
        return self::holding(array_filter(
            array: $this->talliesByKey,
            callback: static fn (ImmutableBagTally $tally): bool => $passes($tally->member),
        ));
    }

    /**
     * Two bags: one of the members that pass the test, and one of the rest.
     *
     *
     * @param  Closure(T): bool  $passes
     * @return ImmutablePartition<self<T>>
     */
    public function partition(Closure $passes): ImmutablePartition
    {
        $passing = $this->filter($passes);

        return ImmutablePartition::of(
            passing: $passing,
            rest: self::holding(array_diff_key($this->talliesByKey, $passing->talliesByKey)),
        );
    }

    /**
     * Whether any member passes the test; none of an empty bag does.
     *
     *
     * @param  Closure(T): bool  $passes
     */
    public function some(Closure $passes): bool
    {
        return $this->toList()->some($passes);
    }

    /**
     * Whether every member passes the test, as it does in an empty bag.
     *
     *
     * @param  Closure(T): bool  $passes
     */
    public function every(Closure $passes): bool
    {
        return $this->toList()->every($passes);
    }

    /**
     * How many members pass the test, counting each as many times as it is held.
     *
     *
     * @param  Closure(T): bool  $passes
     */
    public function countWhere(Closure $passes): int
    {
        return $this->filter($passes)->size();
    }

    /**
     * The bag of what the function gives for each member, each as many times as members give it.
     * Fails when Key::of() gives a result no key.
     *
     * @template Result of Value|UnitEnum|string|int
     *
     * @param  Closure(T): Result  $transform
     * @return Success<self<Result>>|Failure<KeyError>
     */
    public function map(Closure $transform): Success|Failure
    {
        return self::fromList($this->toList()->map($transform));
    }

    /**
     * The members of the bags the function gives, called once for each time the bag holds a member.
     *
     * @template Result of Value|UnitEnum|string|int
     *
     * @param  Closure(T): self<Result>  $transform
     * @return self<Result>
     */
    public function flatMap(Closure $transform): self
    {
        $held = [];
        foreach ($this->toList()->items as $item) {
            foreach ($transform($item)->talliesByKey as $key => $tally) {
                $held[$key] = array_key_exists($key, $held) ? $held[$key]->plus($tally) : $tally;
            }
        }

        return self::holding($held);
    }

    /**
     * A map from each key the function gives to the bag of the members it gives it for. Fails
     * when Key::of() gives one of those keys no key of its own.
     *
     * @template K of Value|UnitEnum|string|int
     *
     * @param  Closure(T): K  $keyOf
     * @return Success<ImmutableMap<K, self<T>>>|Failure<KeyError>
     */
    public function groupBy(Closure $keyOf): Success|Failure
    {
        // Grouping each member with the key it is held under, so that each group is built from
        // what is already keyed.
        $result = ImmutableMap::fromListGroupedBy(
            list: ImmutableList::fromArray(array_map(
                ImmutableMapEntry::of(...),
                array_keys($this->talliesByKey),
                $this->talliesByKey,
            )),
            keyOf: static fn (ImmutableMapEntry $entry): Value|UnitEnum|string|int => $keyOf($entry->value->member),
        );
        if (! $result instanceof Success) {
            return $result;
        }

        return Success::of($result->value->mapValues(
            static fn (ImmutableList $entries): self => self::holding(array_column(
                array: $entries->items,
                column_key: 'value',
                index_key: 'key',
            )),
        ));
    }

    /**
     * How many members the bag holds, counting each as many times as it is held. More
     * than PHP_INT_MAX of them, which only a bag added to itself over and over holds, is thrown as
     * an OverflowException.
     */
    public function size(): int
    {
        $size = array_sum(array_map(static fn (ImmutableBagTally $tally): int => $tally->count, $this->talliesByKey));

        return is_int($size) ? $size : throw new OverflowException('The bag holds more members than an int can count.');
    }

    /**
     * Whether the bag holds no member.
     */
    public function isEmpty(): bool
    {
        return $this->talliesByKey === [];
    }

    /**
     * Each member once, with how many times the bag holds it, in the order each was first added.
     *
     * @return ImmutableList<ImmutableBagTally<T>>
     */
    public function tallies(): ImmutableList
    {
        return ImmutableList::fromArray(array_values($this->talliesByKey));
    }

    /**
     * The members, each as many times as the bag holds it, in the order each was first added:
     * what a loop over the bag visits.
     *
     * @return ImmutableList<T>
     */
    public function toList(): ImmutableList
    {
        $repeated = array_values(array_map(
            callback: static fn (ImmutableBagTally $tally): array => array_pad(
                array: [],
                length: $tally->count,
                value: $tally->member,
            ),
            array: $this->talliesByKey,
        ));

        return ImmutableList::fromArray(array_merge(...$repeated));
    }

    /**
     * What the empty bag holds. PHPStan reads no member type from a bare [] where an argument
     * should say one, and reads it from this return type.
     *
     * @return array<int|string, ImmutableBagTally<never>>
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
     * @param  array<int|string, ImmutableBagTally<U>>  $talliesByKey
     * @return self<U>
     */
    private static function holding(array $talliesByKey): self
    {
        return new self($talliesByKey);
    }
}
