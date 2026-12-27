<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use Closure;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueEquality\Key;
use IanFlanagan\PhpValueEquality\KeyError;
use NoDiscard;
use UnitEnum;

/**
 * The shared map: a value under each of any number of keys of one type, each key held once. It
 * finds a key by equality, as Equality::equal() defines it, never by which instance it is, so a
 * map keyed by IDs finds the value under an ID built again from the same text, and keeps the ID's
 * type: a PHP array's keys are integers and strings alone.
 *
 * Nothing changes a map: with() and without() each return another. It lists its entries in the
 * order their keys were added, which is no part of the value: two maps with the same keys and
 * equal values under each are equal under Equality::equal(), in whatever order each was filled.
 *
 * A key is a value object, an enum case, a string or an integer; a value is of any type. A value
 * can't be a map's key when Key::of() gives it no key of its own, which is when it holds an
 * object that is no value, or NAN: fromEntries() and with() then return a Failure holding why, a
 * KeyError.
 *
 * @template-covariant K of Value|UnitEnum|string|int
 * @template-covariant V
 */
final readonly class ImmutableMap implements Value
{
    /**
     * @param  array<string, ImmutableMapEntry<K, V>>  $entriesByKey  Each entry under the key of its key, as
     *                                                                Key::of() gives it, in the order the
     *                                                                keys were added. Read the entries with
     *                                                                entries().
     */
    private function __construct(public array $entriesByKey)
    {
    }

    /**
     * An empty map.
     *
     * @return self<never, never>
     */
    public static function empty(): self
    {
        return self::holding(self::noEntries());
    }

    /**
     * The map of the entries. Fails when two of them have equal keys, or when Key::of() gives one
     * of their keys no key of its own.
     *
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     *
     * @param  ImmutableList<ImmutableMapEntry<NewK, NewV>>  $entries
     * @return Success<self<NewK, NewV>>|Failure<KeyError|ImmutableMapError>
     */
    #[NoDiscard]
    public static function fromEntries(ImmutableList $entries): Success|Failure
    {
        $held = [];
        foreach ($entries->items as $item) {
            $key = Key::of($item->key);
            if (! $key instanceof Success) {
                return $key;
            }

            if (array_key_exists($key->value, $held)) {
                return Failure::of(ImmutableMapError::DuplicateKey);
            }

            $held[$key->value] = $item;
        }

        return Success::of(self::holding($held));
    }

    /**
     * A map from each key the function gives to the elements it gives it for, in their order.
     * Fails when Key::of() gives one of those keys no key of its own. It is the
     * list's groupBy(), and here since a list that named the map would make the two name each
     * other. A set's and a bag's are built on it.
     *
     * @template T
     * @template NewK of Value|UnitEnum|string|int
     *
     * @param  ImmutableList<T>  $list
     * @param  Closure(T): NewK  $keyOf
     * @return Success<self<NewK, ImmutableList<T>>>|Failure<KeyError>
     */
    #[NoDiscard]
    public static function fromListGroupedBy(ImmutableList $list, Closure $keyOf): Success|Failure
    {
        $keys = [];
        $groups = [];
        foreach ($list->items as $item) {
            $groupKey = $keyOf($item);
            $key = Key::of($groupKey);
            if (! $key instanceof Success) {
                return $key;
            }

            $keys += [$key->value => $groupKey];
            $groups[$key->value][] = $item;
        }

        return Success::of(self::holding(array_combine(array_keys($keys), array_map(
            static fn (Value|UnitEnum|string|int $groupKey, array $group): ImmutableMapEntry => ImmutableMapEntry::of($groupKey, ImmutableList::fromArray($group)),
            $keys,
            $groups,
        ))));
    }

    /**
     * A map from the key the function gives for each element to that element. Fails when two
     * elements give equal keys, or when Key::of() gives one of the keys no key of its own.
     *
     * @template T
     * @template NewK of Value|UnitEnum|string|int
     *
     * @param  ImmutableList<T>  $list
     * @param  Closure(T): NewK  $keyOf
     * @return Success<self<NewK, T>>|Failure<KeyError|ImmutableMapError>
     */
    #[NoDiscard]
    public static function fromListIndexedBy(ImmutableList $list, Closure $keyOf): Success|Failure
    {
        return self::fromEntries(ImmutableList::map(
            $list,
            static fn (mixed $element): ImmutableMapEntry => ImmutableMapEntry::of($keyOf($element), $element),
        ));
    }

    /**
     * Whether the map holds a key equal to the value. A value with no key of its own equals no
     * key of the map, so the map doesn't have it.
     *
     * @param  self<Value|UnitEnum|string|int, mixed>  $map
     */
    public static function has(self $map, Value|UnitEnum|string|int $key): bool
    {
        return self::entry($map, $key) !== null;
    }

    /**
     * The value under the key equal to the one given, or null when the map holds no such key.
     * Where a value may itself be null, has() tells the two apart.
     *
     * @template HeldV
     *
     * @param  self<Value|UnitEnum|string|int, HeldV>  $map
     * @return HeldV|null
     */
    public static function get(self $map, Value|UnitEnum|string|int $key): mixed
    {
        return self::entry($map, $key)?->value;
    }

    /**
     * The map with the value under the key. Under a key the map already holds, the value replaces
     * the one held, in the key's place; a new key comes after the others. Fails when Key::of()
     * gives the key no key of its own.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     *
     * @param  self<HeldK, HeldV>  $map
     * @param  NewK  $key
     * @param  NewV  $value
     * @return Success<self<HeldK|NewK, HeldV|NewV>>|Failure<KeyError>
     */
    #[NoDiscard]
    public static function with(self $map, Value|UnitEnum|string|int $key, mixed $value): Success|Failure
    {
        $keyOfKey = Key::of($key);
        if (! $keyOfKey instanceof Success) {
            return $keyOfKey;
        }

        return Success::of(self::holding(array_replace($map->entriesByKey, [$keyOfKey->value => ImmutableMapEntry::of($key, $value)])));
    }

    /**
     * The map with each value of the other under its key, as with() puts one there: under a key
     * both hold, the other's value replaces the map's, in the key's place. It can't fail as with()
     * can, since the other holds each key under its own already.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     *
     * @param  self<HeldK, HeldV>  $map
     * @param  self<NewK, NewV>  $other
     * @return self<HeldK|NewK, HeldV|NewV>
     */
    public static function withAll(self $map, self $other): self
    {
        return self::holding(array_replace($map->entriesByKey, $other->entriesByKey));
    }

    /**
     * The entries of both maps, with what the function gives for the map's value and the other's
     * under a key both hold: the map's keys, and then those only the other holds, in its order.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     * @template Combined
     *
     * @param  self<HeldK, HeldV>  $map
     * @param  self<NewK, NewV>  $other
     * @param  Closure(HeldV, NewV): Combined  $combine
     * @return self<HeldK|NewK, HeldV|NewV|Combined>
     */
    public static function merge(self $map, self $other, Closure $combine): self
    {
        $held = $map->entriesByKey;
        foreach ($other->entriesByKey as $key => $entry) {
            $held[$key] = array_key_exists($key, $map->entriesByKey)
                ? ImmutableMapEntry::of($map->entriesByKey[$key]->key, $combine($map->entriesByKey[$key]->value, $entry->value))
                : $entry;
        }

        return self::holding($held);
    }

    /**
     * The map without the key equal to the value, the rest in their order. A map that holds no
     * such key, as when the value has no key of its own, is returned as it is.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     *
     * @param  self<HeldK, HeldV>  $map
     * @return self<HeldK, HeldV>
     */
    public static function without(self $map, Value|UnitEnum|string|int $key): self
    {
        $keyOfKey = Key::of($key);
        if (! $keyOfKey instanceof Success) {
            return $map;
        }

        return self::holding(array_diff_key($map->entriesByKey, [$keyOfKey->value => $key]));
    }

    /**
     * The map of the entries that pass the test, in their order.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     *
     * @param  self<HeldK, HeldV>  $map
     * @param  Closure(ImmutableMapEntry<HeldK, HeldV>): bool  $passes
     * @return self<HeldK, HeldV>
     */
    public static function filter(self $map, Closure $passes): self
    {
        return self::holding(array_filter($map->entriesByKey, $passes));
    }

    /**
     * Two maps: one of the entries that pass the test, and one of the rest.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     *
     * @param  self<HeldK, HeldV>  $map
     * @param  Closure(ImmutableMapEntry<HeldK, HeldV>): bool  $passes
     * @return ImmutablePartition<self<HeldK, HeldV>>
     */
    public static function partition(self $map, Closure $passes): ImmutablePartition
    {
        $passing = self::filter($map, $passes);

        return ImmutablePartition::of($passing, self::holding(array_diff_key($map->entriesByKey, $passing->entriesByKey)));
    }

    /**
     * Whether any entry passes the test; none of an empty map does.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     *
     * @param  self<HeldK, HeldV>  $map
     * @param  Closure(ImmutableMapEntry<HeldK, HeldV>): bool  $passes
     */
    public static function some(self $map, Closure $passes): bool
    {
        return ImmutableList::some($map->entries(), $passes);
    }

    /**
     * Whether every entry passes the test, as it does in an empty map.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     *
     * @param  self<HeldK, HeldV>  $map
     * @param  Closure(ImmutableMapEntry<HeldK, HeldV>): bool  $passes
     */
    public static function every(self $map, Closure $passes): bool
    {
        return ImmutableList::every($map->entries(), $passes);
    }

    /**
     * How many entries pass the test.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     *
     * @param  self<HeldK, HeldV>  $map
     * @param  Closure(ImmutableMapEntry<HeldK, HeldV>): bool  $passes
     */
    public static function countWhere(self $map, Closure $passes): int
    {
        return self::filter($map, $passes)->size();
    }

    /**
     * The map with the same keys, and under each what the function gives for its value.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     * @template Result
     *
     * @param  self<HeldK, HeldV>  $map
     * @param  Closure(HeldV): Result  $transform
     * @return self<HeldK, Result>
     */
    public static function mapValues(self $map, Closure $transform): self
    {
        return self::holding(array_map(
            static fn (ImmutableMapEntry $entry): ImmutableMapEntry => ImmutableMapEntry::of($entry->key, $transform($entry->value)),
            $map->entriesByKey,
        ));
    }

    /**
     * The map with the same keys, and under each what the function makes of its value. Fails with
     * the first failure the function gives, and calls it for no value after that one.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     * @template Result of Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null
     * @template E of ResultErrorInterface
     *
     * @param  self<HeldK, HeldV>  $map
     * @param  Closure(HeldV): (Success<Result>|Failure<E>)  $transform
     * @return Success<self<HeldK, Result>>|Failure<E>
     */
    #[NoDiscard]
    public static function mapValuesOrFail(self $map, Closure $transform): Success|Failure
    {
        $made = [];
        foreach ($map->entriesByKey as $key => $entry) {
            $result = $transform($entry->value);
            if (! $result instanceof Success) {
                return $result;
            }

            $made[$key] = ImmutableMapEntry::of($entry->key, $result->value);
        }

        return Success::of(self::holding($made));
    }

    /**
     * How many keys the map holds.
     */
    public function size(): int
    {
        return count($this->entriesByKey);
    }

    /**
     * Whether the map holds no key.
     */
    public function isEmpty(): bool
    {
        return $this->entriesByKey === [];
    }

    /**
     * The keys, in the order they were added.
     *
     * @return ImmutableList<K>
     */
    public function keys(): ImmutableList
    {
        return ImmutableList::map($this->entries(), static fn (ImmutableMapEntry $entry): Value|UnitEnum|string|int => $entry->key);
    }

    /**
     * The values, in the order their keys were added.
     *
     * @return ImmutableList<V>
     */
    public function values(): ImmutableList
    {
        return ImmutableList::map($this->entries(), static fn (ImmutableMapEntry $entry): mixed => $entry->value);
    }

    /**
     * The entries, in the order their keys were added: what a loop over the map visits.
     *
     * @return ImmutableList<ImmutableMapEntry<K, V>>
     */
    public function entries(): ImmutableList
    {
        return ImmutableList::fromArray(array_values($this->entriesByKey));
    }

    /**
     * The entry whose key equals the value, or null when the map holds none.
     *
     * @template HeldK of Value|UnitEnum|string|int
     * @template HeldV
     *
     * @param  self<HeldK, HeldV>  $map
     * @return ImmutableMapEntry<HeldK, HeldV>|null
     */
    private static function entry(self $map, Value|UnitEnum|string|int $key): ?ImmutableMapEntry
    {
        $keyOfKey = Key::of($key);
        if (! $keyOfKey instanceof Success) {
            return null;
        }

        return $map->entriesByKey[$keyOfKey->value] ?? null;
    }

    /**
     * What the empty map holds. PHPStan reads no entry type from a bare [] where an argument
     * should say one, and reads it from this return type.
     *
     * @return array<string, ImmutableMapEntry<never, never>>
     */
    private static function noEntries(): array
    {
        return [];
    }

    /**
     * The one place a map is built. Every entry is already under the key of its key: a factory
     * method put it there, or it comes from a map.
     *
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     *
     * @param  array<string, ImmutableMapEntry<NewK, NewV>>  $entriesByKey
     * @return self<NewK, NewV>
     */
    private static function holding(array $entriesByKey): self
    {
        return new self($entriesByKey);
    }
}
