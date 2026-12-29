<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use Closure;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueEquality\Key;
use IanFlanagan\PhpValueEquality\KeyError;
use UnitEnum;

/**
 * The shared set: any number of values of one type, each held once. It finds a member by
 * equality, as Equality::equal() defines it, never by which instance it is, so a set of IDs has
 * an ID built again from the same text.
 *
 * Nothing changes a set: with(), without() and the rest each return another. It lists its
 * members in the order they were added, which is no part of the value: two sets with the same
 * members are equal under Equality::equal(), in whatever order each was filled.
 *
 * A member is a value object, an enum case, a string or an integer. A value has no place in a
 * set when Key::of() gives it no key, which is when it holds an object that is no value, or NAN:
 * fromList() and with() then return a Failure holding why, a KeyError.
 *
 * @template-covariant T of Value|UnitEnum|string|int
 */
final readonly class ImmutableSet implements Value
{
    /**
     * @param  array<int|string, T>  $membersByKey  Each member under its key, as Key::of() gives it,
     *                                          in the order the members were added. Read the
     *                                          members with toList().
     */
    private function __construct(public array $membersByKey)
    {
    }

    /**
     * An empty set.
     *
     * @return self<never>
     */
    public static function empty(): self
    {
        return self::holding([]);
    }

    /**
     * The set of the list's elements, keeping the first of any that are equal. Fails when
     * Key::of() gives an element no key.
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

            $held += [$result->value => $item];
        }

        return Success::of(self::holding($held));
    }

    /**
     * The set of a bag's members, each once, in the order the bag first took them. It can't
     * fail as fromList() can: the bag holds each member under its key already.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  ImmutableBag<U>  $bag
     * @return self<U>
     */
    public static function fromBag(ImmutableBag $bag): self
    {
        return self::holding(array_map(
            callback: static fn (ImmutableBagTally $tally): Value|UnitEnum|string|int => $tally->member,
            array: $bag->talliesByKey,
        ));
    }

    /**
     * The set of a map's keys, in the order they were added. It can't fail as fromList() can: the
     * map holds each under its key already.
     *
     * @template K of Value|UnitEnum|string|int
     *
     * @param  ImmutableMap<K, mixed>  $map
     * @return self<K>
     */
    public static function fromKeys(ImmutableMap $map): self
    {
        return self::holding(array_map(
            callback: static fn (ImmutableMapEntry $entry): Value|UnitEnum|string|int => $entry->key,
            array: $map->entriesByKey,
        ));
    }

    /**
     * The total of the members: 0 for an empty set.
     * Fails when the total is outside the range of an integer.
     *
     * @param  self<int>  $set
     * @return Success<int>|Failure<SumError>
     */
    public static function sum(self $set): Success|Failure
    {
        return ImmutableList::sum($set->toList());
    }

    /**
     * Whether the set holds a member equal to the value. A value with no key equals no member,
     * so the set doesn't have it.
     *
     */
    public function has(Value|UnitEnum|string|int $member): bool
    {
        $result = Key::of($member);

        return $result instanceof Success && array_key_exists($result->value, $this->membersByKey);
    }

    /**
     * The set with the member added after the others, or the set as it is when it already holds an
     * equal member. Fails when Key::of() gives the member no key.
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

        return Success::of(self::holding($this->membersByKey + [$result->value => $member]));
    }

    /**
     * The set without the member equal to the value, the rest in their order. A set that holds
     * no such member, as when the value has no key, is returned as it is.
     *
     *
     * @return self<T>
     */
    public function without(Value|UnitEnum|string|int $member): self
    {
        $result = Key::of($member);
        if (! $result instanceof Success) {
            return $this;
        }

        return self::holding(array_diff_key($this->membersByKey, [$result->value => $member]));
    }

    /**
     * The members of either set: the first's, and then those only the other holds, in its order.
     *
     * @template Added of Value|UnitEnum|string|int
     *
     * @param  self<Added>  $other
     * @return self<T|Added>
     */
    public function union(self $other): self
    {
        return self::holding($this->membersByKey + $other->membersByKey);
    }

    /**
     * The members of the set that the other holds too, in the set's order.
     *
     *
     * @param  self<Value|UnitEnum|string|int>  $other
     * @return self<T>
     */
    public function intersection(self $other): self
    {
        return self::holding(array_intersect_key($this->membersByKey, $other->membersByKey));
    }

    /**
     * The members of the set that the other doesn't hold, in the set's order.
     *
     *
     * @param  self<Value|UnitEnum|string|int>  $other
     * @return self<T>
     */
    public function difference(self $other): self
    {
        return self::holding(array_diff_key($this->membersByKey, $other->membersByKey));
    }

    /**
     * Whether the other set holds every member of the set, as it does when the two are equal.
     *
     * @param  self<Value|UnitEnum|string|int>  $other
     */
    public function isSubsetOf(self $other): bool
    {
        return $this->difference($other)->isEmpty();
    }

    /**
     * Whether no member is in both sets.
     *
     * @param  self<Value|UnitEnum|string|int>  $other
     */
    public function isDisjointFrom(self $other): bool
    {
        return $this->intersection($other)->isEmpty();
    }

    /**
     * The set of the members that pass the test, in their order.
     *
     *
     * @param  Closure(T): bool  $passes
     * @return self<T>
     */
    public function filter(Closure $passes): self
    {
        return self::holding(array_filter($this->membersByKey, $passes));
    }

    /**
     * Two sets: one of the members that pass the test, and one of the rest.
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
            rest: self::holding(array_diff_key($this->membersByKey, $passing->membersByKey)),
        );
    }

    /**
     * Whether any member passes the test; none of an empty set does.
     *
     *
     * @param  Closure(T): bool  $passes
     */
    public function some(Closure $passes): bool
    {
        return $this->toList()->some($passes);
    }

    /**
     * Whether every member passes the test, as it does in an empty set.
     *
     *
     * @param  Closure(T): bool  $passes
     */
    public function every(Closure $passes): bool
    {
        return $this->toList()->every($passes);
    }

    /**
     * How many members pass the test.
     *
     *
     * @param  Closure(T): bool  $passes
     */
    public function countWhere(Closure $passes): int
    {
        return $this->filter($passes)->size();
    }

    /**
     * The set of what the function gives for each member, each held once. Fails when
     * Key::of() gives a result no key.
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
     * The union of the sets the function gives for each member.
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
            $held += $transform($item)->membersByKey;
        }

        return self::holding($held);
    }

    /**
     * A map from each key the function gives to the set of the members it gives it for. Fails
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
                array_keys($this->membersByKey),
                $this->membersByKey,
            )),
            keyOf: static fn (ImmutableMapEntry $entry): Value|UnitEnum|string|int => $keyOf($entry->value),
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
     * How many members the set holds.
     */
    public function size(): int
    {
        return count($this->membersByKey);
    }

    /**
     * Whether the set holds no member.
     */
    public function isEmpty(): bool
    {
        return $this->membersByKey === [];
    }

    /**
     * The members, in the order they were added: what a loop over the set visits.
     *
     * @return ImmutableList<T>
     */
    public function toList(): ImmutableList
    {
        return ImmutableList::fromArray(array_values($this->membersByKey));
    }

    /**
     * The one place a set is built. Every member is already under its key: a factory method put
     * it there, or it comes from a set.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  array<int|string, U>  $membersByKey
     * @return self<U>
     */
    private static function holding(array $membersByKey): self
    {
        return new self($membersByKey);
    }
}
