<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Core;

use IanFlanagan\PhpResultObject\Core\Failure;
use IanFlanagan\PhpResultObject\Core\Results;
use IanFlanagan\PhpResultObject\Core\ResultUnion;
use IanFlanagan\PhpResultObject\Core\Success;
use IanFlanagan\PhpResultObject\Core\Value;
use IanFlanagan\PhpValueEquality\Core\Key;
use IanFlanagan\PhpValueEquality\Core\KeyError;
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
final readonly class Map implements Value
{
    /**
     * @param  array<string, Entry<K, V>>  $entriesByKey  Each entry under the key of its key, as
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
     * @param  list<Entry<NewK, NewV>>  $entries
     * @return ResultUnion<self<NewK, NewV>, KeyError|MapError>
     */
    #[NoDiscard]
    public static function fromEntries(array $entries): ResultUnion
    {
        $held = [];
        foreach ($entries as $entry) {
            $key = Key::of($entry->key);
            if (! Results::isSuccess($key)) {
                return $key;
            }

            if (array_key_exists($key->value, $held)) {
                return Failure::of(MapError::DuplicateKey);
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
     */
    public function has(Value|UnitEnum|string|int $key): bool
    {
        return $this->entry($key) !== null;
    }

    /**
     * The value under the key equal to the one given, or null when the map holds no such key.
     * Where a value may itself be null, has() tells the two apart.
     *
     * @return V|null
     */
    public function get(Value|UnitEnum|string|int $key): mixed
    {
        return $this->entry($key)?->value;
    }

    /**
     * The keys, in the order they were added.
     *
     * @return list<K>
     */
    public function keys(): array
    {
        return array_map(static fn (Entry $entry): Value|UnitEnum|string|int => $entry->key, $this->entries());
    }

    /**
     * The values, in the order their keys were added.
     *
     * @return list<V>
     */
    public function values(): array
    {
        return array_map(static fn (Entry $entry): mixed => $entry->value, $this->entries());
    }

    /**
     * The entries, in the order their keys were added: what a loop over the map visits.
     *
     * @return list<Entry<K, V>>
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
     * @template NewK of Value|UnitEnum|string|int
     * @template NewV
     *
     * @param  NewK  $key
     * @param  NewV  $value
     * @return ResultUnion<self<K|NewK, V|NewV>, KeyError>
     */
    #[NoDiscard]
    public function with(Value|UnitEnum|string|int $key, mixed $value): ResultUnion
    {
        $keyOfKey = Key::of($key);
        if (! Results::isSuccess($keyOfKey)) {
            return $keyOfKey;
        }

        return Success::of(self::holding(array_replace($this->entriesByKey, [$keyOfKey->value => Entry::of($key, $value)])));
    }

    /**
     * The map without the key equal to the value, the rest in their order. A map that holds no
     * such key, as when the value has no key of its own, is returned as it is.
     *
     * @return self<K, V>
     */
    public function without(Value|UnitEnum|string|int $key): self
    {
        $keyOfKey = Key::of($key);
        if (! Results::isSuccess($keyOfKey)) {
            return $this;
        }

        return self::holding(array_diff_key($this->entriesByKey, [$keyOfKey->value => $key]));
    }

    /**
     * The entry whose key equals the value, or null when the map holds none.
     *
     * @return Entry<K, V>|null
     */
    private function entry(Value|UnitEnum|string|int $key): ?Entry
    {
        $keyOfKey = Key::of($key);
        if (! Results::isSuccess($keyOfKey)) {
            return null;
        }

        return $this->entriesByKey[$keyOfKey->value] ?? null;
    }

    /**
     * What the empty map holds. PHPStan reads no entry type from a bare [] where an argument
     * should say one, and reads it from this return type.
     *
     * @return array<string, Entry<never, never>>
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
     * @param  array<string, Entry<NewK, NewV>>  $entriesByKey
     * @return self<NewK, NewV>
     */
    private static function holding(array $entriesByKey): self
    {
        return new self($entriesByKey);
    }
}
