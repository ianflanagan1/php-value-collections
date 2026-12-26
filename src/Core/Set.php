<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Core;

use IanFlanagan\PhpResultObject\Core\Results;
use IanFlanagan\PhpResultObject\Core\ResultUnion;
use IanFlanagan\PhpResultObject\Core\Success;
use IanFlanagan\PhpResultObject\Core\Value;
use IanFlanagan\PhpValueEquality\Core\Key;
use IanFlanagan\PhpValueEquality\Core\KeyError;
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
final readonly class Set implements Value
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
     * The set that holds nothing.
     *
     * @return self<never>
     */
    public static function empty(): self
    {
        return self::holding(membersByKey: []);
    }

    /**
     * Returns a Success holding the set of the list's elements, or a Failure holding why one of
     * them has no key. Of elements that are equal it keeps the first.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  list<U>  $members
     * @return ResultUnion<self<U>, KeyError>
     */
    #[NoDiscard]
    public static function fromList(array $members): ResultUnion
    {
        $held = [];
        foreach ($members as $member) {
            $key = Key::of($member);
            if (! Results::isSuccess($key)) {
                return $key;
            }

            $held += [$key->value => $member];
        }

        return Success::of(self::holding($held));
    }

    /**
     * The set of a bag's members, each once, in the order the bag first took them. It can't
     * fail as fromList() can: the bag holds each member under its key already.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  Bag<U>  $bag
     * @return self<U>
     */
    public static function fromBag(Bag $bag): self
    {
        return self::holding(array_map(
            static fn (Tally $tally): Value|UnitEnum|string|int => $tally->member,
            $bag->talliesByKey,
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
     * Whether the set holds a member equal to the value. A value with no key equals no member,
     * so the set doesn't have it.
     */
    public function has(Value|UnitEnum|string|int $member): bool
    {
        $key = Key::of($member);

        return Results::isSuccess($key) && array_key_exists($key->value, $this->membersByKey);
    }

    /**
     * The members, in the order they were added: what a loop over the set visits.
     *
     * @return list<T>
     */
    public function toList(): array
    {
        return array_values($this->membersByKey);
    }

    /**
     * Returns a Success holding the set with the member added after the others, or a Failure
     * holding why the member has no key. A set that already holds an equal member is held as it
     * is.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  U  $member
     * @return ResultUnion<self<T|U>, KeyError>
     */
    #[NoDiscard]
    public function with(Value|UnitEnum|string|int $member): ResultUnion
    {
        $key = Key::of($member);
        if (! Results::isSuccess($key)) {
            return $key;
        }

        return Success::of(self::holding($this->membersByKey + [$key->value => $member]));
    }

    /**
     * The set without the member equal to the value, the rest in their order. A set that holds
     * no such member, as when the value has no key, is returned as it is.
     *
     * @return self<T>
     */
    public function without(Value|UnitEnum|string|int $member): self
    {
        $key = Key::of($member);
        if (! Results::isSuccess($key)) {
            return $this;
        }

        return self::holding(array_diff_key($this->membersByKey, [$key->value => $member]));
    }

    /**
     * The members of either set: this set's, and then those only the other holds, in its order.
     *
     * @template U of Value|UnitEnum|string|int
     *
     * @param  self<U>  $other
     * @return self<T|U>
     */
    public function union(self $other): self
    {
        return self::holding($this->membersByKey + $other->membersByKey);
    }

    /**
     * The members of this set that the other holds too, in this set's order.
     *
     * @param  self<Value|UnitEnum|string|int>  $other
     * @return self<T>
     */
    public function intersection(self $other): self
    {
        return self::holding(array_intersect_key($this->membersByKey, $other->membersByKey));
    }

    /**
     * The members of this set that the other doesn't hold, in this set's order.
     *
     * @param  self<Value|UnitEnum|string|int>  $other
     * @return self<T>
     */
    public function difference(self $other): self
    {
        return self::holding(array_diff_key($this->membersByKey, $other->membersByKey));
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
