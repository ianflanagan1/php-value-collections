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
     * @param  array<int|string, ImmutableMapEntry<K, V>>  $entriesByKey  Each entry under the key of its key, as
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
    public static function fromEntries(ImmutableList $entries): Success|Failure
    {
        $held = [];
        foreach ($entries->items as $item) {
            $result = Key::of($item->key);
            if (! $result instanceof Success) {
                return $result;
            }

            if (array_key_exists($result->value, $held)) {
                return Failure::of(ImmutableMapError::DuplicateKey);
            }

            $held[$result->value] = $item;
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
    public static function fromListGroupedBy(ImmutableList $list, Closure $keyOf): Success|Failure
    {
        $keys = [];
        $groups = [];
        foreach ($list->items as $item) {
            $groupKey = $keyOf($item);
            $result = Key::of($groupKey);
            if (! $result instanceof Success) {
                return $result;
            }

            $keys += [$result->value => $groupKey];
            $groups[$result->value][] = $item;
        }

        return Success::of(self::holding(array_combine(
            keys: array_keys($keys),
            values: array_map(
                static fn (Value|UnitEnum|string|int $groupKey, array $group): ImmutableMapEntry => ImmutableMapEntry::of(
                    key: $groupKey,
                    value: ImmutableList::fromArray($group),
                ),
                $keys,
                $groups,
            ),
        )));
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
    public static function fromListIndexedBy(ImmutableList $list, Closure $keyOf): Success|Failure
    {
        return self::fromEntries($list->map(
            static fn (mixed $element): ImmutableMapEntry => ImmutableMapEntry::of($keyOf($element), $element),
        ));
    }

    /**
     * Whether the map holds a key equal to the value. A value with no key of its own equals no
     * key of the map, so the map doesn't have it.
     *
     */
    public function has(Value|UnitEnum|string|int $key): bool
    {
        return $this->entry($key) !== null;
    }

    /**
     * The value under the key equal to the one given, or null when the map holds no such key.
     * Where a value may itself be null, has() tells the two apart.
     *
     *
     * @return V|null
     */
    public function get(Value|UnitEnum|string|int $key): mixed
    {
        return $this->entry($key)?->value;
    }

    /**
     * The map with the value under the key. Under a key the map already holds, the value replaces
     * the one held, in the key's place; a new key comes after the others. Fails when Key::of()
     * gives the key no key of its own.
     *
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     *
     * @param  NewK  $key
     * @param  NewV  $value
     * @return Success<self<K|NewK, V|NewV>>|Failure<KeyError>
     */
    public function with(Value|UnitEnum|string|int $key, mixed $value): Success|Failure
    {
        $result = Key::of($key);
        if (! $result instanceof Success) {
            return $result;
        }

        return Success::of(self::holding(array_replace(
            $this->entriesByKey,
            [$result->value => ImmutableMapEntry::of($key, $value)],
        )));
    }

    /**
     * The map with each value of the other under its key, as with() puts one there: under a key
     * both hold, the other's value replaces the map's, in the key's place. It can't fail as with()
     * can, since the other holds each key under its own already.
     *
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     *
     * @param  self<NewK, NewV>  $other
     * @return self<K|NewK, V|NewV>
     */
    public function withAll(self $other): self
    {
        return self::holding(array_replace($this->entriesByKey, $other->entriesByKey));
    }

    /**
     * The entries of both maps, with what the function gives for the map's value and the other's
     * under a key both hold: the map's keys, and then those only the other holds, in its order.
     *
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     * @template Combined
     *
     * @param  self<NewK, NewV>  $other
     * @param  Closure(V, NewV): Combined  $combine
     * @return self<K|NewK, V|NewV|Combined>
     */
    public function merge(self $other, Closure $combine): self
    {
        $held = $this->entriesByKey;
        foreach ($other->entriesByKey as $key => $entry) {
            $held[$key] = array_key_exists($key, $this->entriesByKey)
                ? ImmutableMapEntry::of(
                    key: $this->entriesByKey[$key]->key,
                    value: $combine($this->entriesByKey[$key]->value, $entry->value),
                )
                : $entry;
        }

        return self::holding($held);
    }

    /**
     * The map without the key equal to the value, the rest in their order. A map that holds no
     * such key, as when the value has no key of its own, is returned as it is.
     *
     *
     * @return self<K, V>
     */
    public function without(Value|UnitEnum|string|int $key): self
    {
        $result = Key::of($key);
        if (! $result instanceof Success) {
            return $this;
        }

        return self::holding(array_diff_key($this->entriesByKey, [$result->value => $key]));
    }

    /**
     * The map of the entries that pass the test, in their order.
     *
     *
     * @param  Closure(ImmutableMapEntry<K, V>): bool  $passes
     * @return self<K, V>
     */
    public function filter(Closure $passes): self
    {
        return self::holding(array_filter($this->entriesByKey, $passes));
    }

    /**
     * Two maps: one of the entries that pass the test, and one of the rest.
     *
     *
     * @param  Closure(ImmutableMapEntry<K, V>): bool  $passes
     * @return ImmutablePartition<self<K, V>>
     */
    public function partition(Closure $passes): ImmutablePartition
    {
        $passing = $this->filter($passes);

        return ImmutablePartition::of(
            passing: $passing,
            rest: self::holding(array_diff_key($this->entriesByKey, $passing->entriesByKey)),
        );
    }

    /**
     * Whether any entry passes the test; none of an empty map does.
     *
     *
     * @param  Closure(ImmutableMapEntry<K, V>): bool  $passes
     */
    public function some(Closure $passes): bool
    {
        return $this->entries()->some($passes);
    }

    /**
     * Whether every entry passes the test, as it does in an empty map.
     *
     *
     * @param  Closure(ImmutableMapEntry<K, V>): bool  $passes
     */
    public function every(Closure $passes): bool
    {
        return $this->entries()->every($passes);
    }

    /**
     * How many entries pass the test.
     *
     *
     * @param  Closure(ImmutableMapEntry<K, V>): bool  $passes
     */
    public function countWhere(Closure $passes): int
    {
        return $this->filter($passes)->size();
    }

    /**
     * The map with the same keys, and under each what the function gives for its value.
     *
     * @template Result
     *
     * @param  Closure(V): Result  $transform
     * @return self<K, Result>
     */
    public function mapValues(Closure $transform): self
    {
        return self::holding(array_map(
            callback: static fn (ImmutableMapEntry $entry): ImmutableMapEntry => ImmutableMapEntry::of(
                key: $entry->key,
                value: $transform($entry->value),
            ),
            array: $this->entriesByKey,
        ));
    }

    /**
     * The map with the same keys, and under each what the function makes of its value. Fails with
     * the first failure the function gives, and calls it for no value after that one.
     *
     * @template Result of Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null
     * @template E of ResultErrorInterface
     *
     * @param  Closure(V): (Success<Result>|Failure<E>)  $transform
     * @return Success<self<K, Result>>|Failure<E>
     */
    public function mapValuesOrFail(Closure $transform): Success|Failure
    {
        $made = [];
        foreach ($this->entriesByKey as $key => $entry) {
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
        return $this->entries()->map(static fn (ImmutableMapEntry $entry): Value|UnitEnum|string|int => $entry->key);
    }

    /**
     * The values, in the order their keys were added.
     *
     * @return ImmutableList<V>
     */
    public function values(): ImmutableList
    {
        return $this->entries()->map(static fn (ImmutableMapEntry $entry): mixed => $entry->value);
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
     * What the empty map holds. PHPStan reads no entry type from a bare [] where an argument
     * should say one, and reads it from this return type.
     *
     * @return array<int|string, ImmutableMapEntry<never, never>>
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
     * @param  array<int|string, ImmutableMapEntry<NewK, NewV>>  $entriesByKey
     * @return self<NewK, NewV>
     */
    private static function holding(array $entriesByKey): self
    {
        return new self($entriesByKey);
    }

    /**
     * The entry whose key equals the value, or null when the map holds none.
     *
     *
     * @return ImmutableMapEntry<K, V>|null
     */
    private function entry(Value|UnitEnum|string|int $key): ?ImmutableMapEntry
    {
        $result = Key::of($key);
        if (! $result instanceof Success) {
            return null;
        }

        return $this->entriesByKey[$result->value] ?? null;
    }
}
