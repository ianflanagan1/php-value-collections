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
     *                                                    Key::of() gives it, in the order the
     *                                                    keys were added. Read the entries with
     *                                                    entries().
     */
    private function __construct(public array $entriesByKey)
    {
    }

    /**
     * The map that holds nothing.
     *
     * @return self<never, never>
     */
    public static function empty(): self
    {
        return self::holding(self::noEntries());
    }

    /**
     * Returns a Success holding the map of the entries, or a Failure holding why they make none:
     * one of their keys has no key of its own, or two of them have equal keys.
     *
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     *
     * @param  list<ImmutableMapEntry<NewK, NewV>>  $entries
     * @return Success<self<NewK, NewV>>|Failure<KeyError|ImmutableMapError>
     */
    #[NoDiscard]
    public static function fromEntries(array $entries): Success|Failure
    {
        $held = [];
        foreach ($entries as $entry) {
            $key = Key::of($entry->key);
            if (! $key instanceof Success) {
                return $key;
            }

            if (array_key_exists($key->value, $held)) {
                return Failure::of(ImmutableMapError::DuplicateKey);
            }

            $held[$key->value] = $entry;
        }

        return Success::of(self::holding($held));
    }

    /**
     * How many keys the map holds.
     */
    public function size(): int
    {
        return count($this->entriesByKey);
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
     * The keys, in the order they were added.
     *
     * @return list<K>
     */
    public function keys(): array
    {
        return array_map(static fn (ImmutableMapEntry $entry): Value|UnitEnum|string|int => $entry->key, $this->entries());
    }

    /**
     * The values, in the order their keys were added.
     *
     * @return list<V>
     */
    public function values(): array
    {
        return array_map(static fn (ImmutableMapEntry $entry): mixed => $entry->value, $this->entries());
    }

    /**
     * The entries, in the order their keys were added: what a loop over the map visits.
     *
     * @return list<ImmutableMapEntry<K, V>>
     */
    public function entries(): array
    {
        return array_values($this->entriesByKey);
    }

    /**
     * Returns a Success holding the map with the value under the key, or a Failure holding why
     * the key has no key of its own. Under a key the map already holds, the value replaces the
     * one held, in the key's place; a new key comes after the others.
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
