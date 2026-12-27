<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use Closure;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueEquality\Key;
use IanFlanagan\PhpValueEquality\KeyError;
use NoDiscard;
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
     * @param  array<string, T>  $membersByKey  Each member under its key, as Key::of() gives it,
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
        return self::holding(membersByKey: []);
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
    #[NoDiscard]
    public static function fromList(ImmutableList $members): Success|Failure
    {
        $held = [];
        foreach ($members->items as $item) {
            $key = Key::of($item);
            if (! $key instanceof Success) {
                return $key;
            }

            $held += [$key->value => $item];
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
            static fn (ImmutableBagTally $tally): Value|UnitEnum|string|int => $tally->member,
            $bag->talliesByKey,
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
            static fn (ImmutableMapEntry $entry): Value|UnitEnum|string|int => $entry->key,
            $map->entriesByKey,
        ));
    }

    /**
     * Whether the set holds a member equal to the value. A value with no key equals no member,
     * so the set doesn't have it.
     *
     * @param  self<Value|UnitEnum|string|int>  $set
     */
    public static function has(self $set, Value|UnitEnum|string|int $member): bool
    {
        $key = Key::of($member);

        return $key instanceof Success && array_key_exists($key->value, $set->membersByKey);
    }

    /**
     * The set with the member added after the others, or the set as it is when it already holds an
     * equal member. Fails when Key::of() gives the member no key.
     *
     * @template Held of Value|UnitEnum|string|int
     * @template Added of Value|UnitEnum|string|int
     *
     * @param  self<Held>  $set
     * @param  Added  $member
     * @return Success<self<Held|Added>>|Failure<KeyError>
     */
    #[NoDiscard]
    public static function with(self $set, Value|UnitEnum|string|int $member): Success|Failure
    {
        $key = Key::of($member);
        if (! $key instanceof Success) {
            return $key;
        }

        return Success::of(self::holding($set->membersByKey + [$key->value => $member]));
    }

    /**
     * The set without the member equal to the value, the rest in their order. A set that holds
     * no such member, as when the value has no key, is returned as it is.
     *
     * @template Held of Value|UnitEnum|string|int
     *
     * @param  self<Held>  $set
     * @return self<Held>
     */
    public static function without(self $set, Value|UnitEnum|string|int $member): self
    {
        $key = Key::of($member);
        if (! $key instanceof Success) {
            return $set;
        }

        return self::holding(array_diff_key($set->membersByKey, [$key->value => $member]));
    }

    /**
     * The members of either set: the first's, and then those only the other holds, in its order.
     *
     * @template Held of Value|UnitEnum|string|int
     * @template Added of Value|UnitEnum|string|int
     *
     * @param  self<Held>  $set
     * @param  self<Added>  $other
     * @return self<Held|Added>
     */
    public static function union(self $set, self $other): self
    {
        return self::holding($set->membersByKey + $other->membersByKey);
    }

    /**
     * The members of the set that the other holds too, in the set's order.
     *
     * @template Held of Value|UnitEnum|string|int
     *
     * @param  self<Held>  $set
     * @param  self<Value|UnitEnum|string|int>  $other
     * @return self<Held>
     */
    public static function intersection(self $set, self $other): self
    {
        return self::holding(array_intersect_key($set->membersByKey, $other->membersByKey));
    }

    /**
     * The members of the set that the other doesn't hold, in the set's order.
     *
     * @template Held of Value|UnitEnum|string|int
     *
     * @param  self<Held>  $set
     * @param  self<Value|UnitEnum|string|int>  $other
     * @return self<Held>
     */
    public static function difference(self $set, self $other): self
    {
        return self::holding(array_diff_key($set->membersByKey, $other->membersByKey));
    }

    /**
     * Whether the other set holds every member of the set, as it does when the two are equal.
     *
     * @param  self<Value|UnitEnum|string|int>  $set
     * @param  self<Value|UnitEnum|string|int>  $other
     */
    public static function isSubsetOf(self $set, self $other): bool
    {
        return self::difference($set, $other)->isEmpty();
    }

    /**
     * Whether no member is in both sets.
     *
     * @param  self<Value|UnitEnum|string|int>  $set
     * @param  self<Value|UnitEnum|string|int>  $other
     */
    public static function isDisjointFrom(self $set, self $other): bool
    {
        return self::intersection($set, $other)->isEmpty();
    }

    /**
     * The set of the members that pass the test, in their order.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  self<U>  $set
     * @param  Closure(U): bool  $passes
     * @return self<U>
     */
    public static function filter(self $set, Closure $passes): self
    {
        return self::holding(array_filter($set->membersByKey, $passes));
    }

    /**
     * Two sets: one of the members that pass the test, and one of the rest.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  self<U>  $set
     * @param  Closure(U): bool  $passes
     * @return ImmutablePartition<self<U>>
     */
    public static function partition(self $set, Closure $passes): ImmutablePartition
    {
        $passing = self::filter($set, $passes);

        return ImmutablePartition::of($passing, self::holding(array_diff_key($set->membersByKey, $passing->membersByKey)));
    }

    /**
     * Whether any member passes the test; none of an empty set does.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  self<U>  $set
     * @param  Closure(U): bool  $passes
     */
    public static function some(self $set, Closure $passes): bool
    {
        return ImmutableList::some($set->toList(), $passes);
    }

    /**
     * Whether every member passes the test, as it does in an empty set.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  self<U>  $set
     * @param  Closure(U): bool  $passes
     */
    public static function every(self $set, Closure $passes): bool
    {
        return ImmutableList::every($set->toList(), $passes);
    }

    /**
     * How many members pass the test.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  self<U>  $set
     * @param  Closure(U): bool  $passes
     */
    public static function countWhere(self $set, Closure $passes): int
    {
        return self::filter($set, $passes)->size();
    }

    /**
     * The total of the members: 0 for an empty set.
     * Fails when the total is outside the range of an integer.
     *
     * @param  self<int>  $set
     * @return Success<int>|Failure<SumError>
     */
    #[NoDiscard]
    public static function sum(self $set): Success|Failure
    {
        return ImmutableList::sum($set->toList());
    }

    /**
     * The set of what the function gives for each member, each held once. Fails when
     * Key::of() gives a result no key.
     *
     * @template U of Value|UnitEnum|string|int
     * @template Result of Value|UnitEnum|string|int
     *
     * @param  self<U>  $set
     * @param  Closure(U): Result  $transform
     * @return Success<self<Result>>|Failure<KeyError>
     */
    #[NoDiscard]
    public static function map(self $set, Closure $transform): Success|Failure
    {
        return self::fromList(ImmutableList::map($set->toList(), $transform));
    }

    /**
     * The union of the sets the function gives for each member.
     *
     * @template U of Value|UnitEnum|string|int
     * @template Result of Value|UnitEnum|string|int
     *
     * @param  self<U>  $set
     * @param  Closure(U): self<Result>  $transform
     * @return self<Result>
     */
    public static function flatMap(self $set, Closure $transform): self
    {
        $held = [];
        foreach ($set->toList()->items as $item) {
            $held += $transform($item)->membersByKey;
        }

        return self::holding($held);
    }

    /**
     * A map from each key the function gives to the set of the members it gives it for. Fails
     * when Key::of() gives one of those keys no key of its own.
     *
     * @template U of Value|UnitEnum|string|int
     * @template K of Value|UnitEnum|string|int
     *
     * @param  self<U>  $set
     * @param  Closure(U): K  $keyOf
     * @return Success<ImmutableMap<K, self<U>>>|Failure<KeyError>
     */
    #[NoDiscard]
    public static function groupBy(self $set, Closure $keyOf): Success|Failure
    {
        // Grouping the keys the members are held under, not the members, so that each group is
        // built from what is already keyed.
        $groups = ImmutableMap::fromListGroupedBy(
            ImmutableList::fromArray(array_keys($set->membersByKey)),
            static fn (string $key): Value|UnitEnum|string|int => $keyOf($set->membersByKey[$key]),
        );
        if (! $groups instanceof Success) {
            return $groups;
        }

        return Success::of(ImmutableMap::mapValues($groups->value, static fn (ImmutableList $keys): self => self::holding(
            array_combine($keys->items, array_map(static fn (string $key): Value|UnitEnum|string|int => $set->membersByKey[$key], $keys->items)),
        )));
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
     * @param  array<string, U>  $membersByKey
     * @return self<U>
     */
    private static function holding(array $membersByKey): self
    {
        return new self($membersByKey);
    }
}
