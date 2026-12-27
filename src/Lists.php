<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use Closure;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueEquality\KeyError;
use NoDiscard;
use UnitEnum;

/**
 * The operations on lists, which are PHP arrays typed list<T>. Each takes the list first and the
 * function last, passes the function the element alone, and leaves the list as it was.
 *
 * The class only holds the functions, since Composer autoloads classes and not functions. It has
 * no state, and nothing builds one.
 */
final readonly class Lists
{
    private function __construct()
    {
    }

    /**
     * The list of what the function gives for each element.
     *
     * @template T
     * @template Result
     *
     * @param  list<T>  $list
     * @param  Closure(T): Result  $transform
     * @return list<Result>
     */
    public static function map(array $list, Closure $transform): array
    {
        return array_map($transform, $list);
    }


    /**
     * The lists the function gives for each element, joined.
     *
     * @template T
     * @template Result
     *
     * @param  list<T>  $list
     * @param  Closure(T): list<Result>  $transform
     * @return list<Result>
     */
    public static function flatMap(array $list, Closure $transform): array
    {
        return array_merge(...array_map($transform, $list));
    }


    /**
     * The list of the elements that pass the test.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  Closure(T): bool  $passes
     * @return list<T>
     */
    public static function filter(array $list, Closure $passes): array
    {
        return array_values(array_filter($list, $passes));
    }


    /**
     * Two lists: one of the elements that pass the test, and one of the rest.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  Closure(T): bool  $passes
     * @return ImmutablePartition<list<T>>
     */
    public static function partition(array $list, Closure $passes): ImmutablePartition
    {
        $passing = array_filter($list, $passes);

        return ImmutablePartition::of(array_values($passing), array_values(array_diff_key($list, $passing)));
    }


    /**
     * Whether any element passes the test; none of an empty list does.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  Closure(T): bool  $passes
     */
    public static function some(array $list, Closure $passes): bool
    {
        // array_any() passes the key too, which a function that takes more would read.
        return array_any($list, static fn (mixed $element): bool => $passes($element));
    }


    /**
     * Whether every element passes the test, as it does in an empty list.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  Closure(T): bool  $passes
     */
    public static function every(array $list, Closure $passes): bool
    {
        return array_all($list, static fn (mixed $element): bool => $passes($element));
    }


    /**
     * The first element that passes the test, or null when none does.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  Closure(T): bool  $passes
     * @return T|null
     */
    public static function find(array $list, Closure $passes): mixed
    {
        return array_find($list, static fn (mixed $element): bool => $passes($element));
    }


    /**
     * How many elements pass the test.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  Closure(T): bool  $passes
     */
    public static function countWhere(array $list, Closure $passes): int
    {
        return count(array_filter($list, $passes));
    }


    /**
     * The total of the elements: 0 for an empty list. Throws a TypeError when the total is outside
     * the range of an integer.
     *
     * @param  list<int>  $list
     */
    public static function sum(array $list): int
    {
        return array_sum($list);
    }


    /**
     * A map from each key the function gives to the list of the elements it gives it for. Fails
     * when Key::of() gives one of those keys no key of its own.
     *
     * @template T
     * @template K of Value|UnitEnum|string|int
     *
     * @param  list<T>  $list
     * @param  Closure(T): K  $keyOf
     * @return Success<ImmutableMap<K, non-empty-list<T>>>|Failure<KeyError>
     */
    #[NoDiscard]
    public static function groupBy(array $list, Closure $keyOf): Success|Failure
    {
        return ImmutableMap::ofGroups($list, $keyOf);
    }


    /**
     * A map from the key the function gives for each element to that element. Fails when two
     * elements give equal keys, or when Key::of() gives one of the keys no key of its own.
     *
     * @template T
     * @template K of Value|UnitEnum|string|int
     *
     * @param  list<T>  $list
     * @param  Closure(T): K  $keyOf
     * @return Success<ImmutableMap<K, T>>|Failure<KeyError|ImmutableMapError>
     */
    #[NoDiscard]
    public static function indexBy(array $list, Closure $keyOf): Success|Failure
    {
        return ImmutableMap::fromEntries(array_map(
            static fn (mixed $element): ImmutableMapEntry => ImmutableMapEntry::of($keyOf($element), $element),
            $list,
        ));
    }


    /**
     * The first element with each key the function gives, in their order. Fails when Key::of()
     * gives one of the keys no key of its own.
     *
     * @template T
     * @template K of Value|UnitEnum|string|int
     *
     * @param  list<T>  $list
     * @param  Closure(T): K  $keyOf
     * @return Success<list<T>>|Failure<KeyError>
     */
    #[NoDiscard]
    public static function uniqueBy(array $list, Closure $keyOf): Success|Failure
    {
        $groups = ImmutableMap::ofGroups($list, $keyOf);
        if (! $groups instanceof Success) {
            return $groups;
        }

        return Success::of(array_map(static fn (array $group): mixed => $group[0], $groups->value->values()));
    }


    /**
     * The first element with the least key, in the order sortBy() gives, or null when the list is
     * empty.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  Closure(T): (int|string)  $keyOf
     * @return T|null
     */
    public static function minBy(array $list, Closure $keyOf): mixed
    {
        return self::sortBy($list, $keyOf)[0] ?? null;
    }


    /**
     * The first element with the greatest key, in the order sortBy() gives, or null when the list
     * is empty.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  Closure(T): (int|string)  $keyOf
     * @return T|null
     */
    public static function maxBy(array $list, Closure $keyOf): mixed
    {
        return self::sorted($list, $keyOf, static fn (int|string $a, int|string $b): int => self::order($b, $a))[0] ?? null;
    }


    /**
     * The elements in order of the key the function gives for each, those with equal keys in the
     * order they had. Integers are in order of size and come before strings, which are in order of
     * their bytes.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  Closure(T): (int|string)  $keyOf
     * @return list<T>
     */
    public static function sortBy(array $list, Closure $keyOf): array
    {
        return self::sorted($list, $keyOf, self::order(...));
    }


    /**
     * Lists of the length, the last shorter where the elements run out.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  positive-int  $length
     * @return list<non-empty-list<T>>
     */
    public static function chunk(array $list, int $length): array
    {
        return array_chunk($list, $length);
    }


    /**
     * Each element but the last, on the left of the next.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @return list<ImmutableListPair<T, T>>
     */
    public static function pairs(array $list): array
    {
        return array_map(ImmutableListPair::of(...), array_slice(array: $list, offset: 0, length: -1), array_slice(array: $list, offset: 1));
    }


    /**
     * The elements of the two lists paired by position. Fails when one list is longer.
     *
     * @template L
     * @template R
     *
     * @param  list<L>  $left
     * @param  list<R>  $right
     * @return Success<list<ImmutableListPair<L, R>>>|Failure<ImmutableListError>
     */
    #[NoDiscard]
    public static function zip(array $left, array $right): Success|Failure
    {
        if (count($left) !== count($right)) {
            return Failure::of(ImmutableListError::DifferentLengths);
        }

        return Success::of(array_map(ImmutableListPair::of(...), $left, $right));
    }


    /**
     * Each element with its position.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @return list<ImmutableListElement<T>>
     */
    public static function indexed(array $list): array
    {
        return array_map(ImmutableListElement::of(...), array_keys($list), $list);
    }


    /**
     * The list of what the function makes of each element. Fails with the first failure the
     * function gives, and calls it for no element after that one.
     *
     * @template T
     * @template Result of Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null
     * @template E of ResultErrorInterface
     *
     * @param  list<T>  $list
     * @param  Closure(T): (Success<Result>|Failure<E>)  $transform
     * @return Success<list<Result>>|Failure<E>
     */
    #[NoDiscard]
    public static function mapOrFail(array $list, Closure $transform): Success|Failure
    {
        $made = [];
        foreach ($list as $element) {
            $result = $transform($element);
            if (! $result instanceof Success) {
                return $result;
            }

            $made[] = $result->value;
        }

        return Success::of($made);
    }


    /**
     * What is built from the seed by applying the function to what is built so far and each element
     * in turn: the seed itself for an empty list.
     *
     * @template T
     * @template Built
     *
     * @param  list<T>  $list
     * @param  Built  $seed
     * @param  Closure(Built, T): Built  $step
     * @return Built
     */
    public static function fold(array $list, mixed $seed, Closure $step): mixed
    {
        return array_reduce($list, $step, $seed);
    }


    /**
     * The elements in the order the comparison gives their keys.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  Closure(T): (int|string)  $keyOf
     * @param  Closure(int|string, int|string): int  $compare
     * @return list<T>
     */
    private static function sorted(array $list, Closure $keyOf, Closure $compare): array
    {
        $keys = array_map($keyOf, $list);
        $positions = array_keys($list);
        usort($positions, static fn (int $a, int $b): int => $compare($keys[$a], $keys[$b]));

        return array_map(static fn (int $position): mixed => $list[$position], $positions);
    }


    /**
     * Below 0, 0 or above 0, as $a comes before $b, with it or after it. <=> alone compares two
     * strings of digits as numbers, and finds "10" and "1e1" the same.
     */
    private static function order(int|string $a, int|string $b): int
    {
        if (is_string($a) && is_string($b)) {
            return strcmp($a, $b);
        }

        return [is_string($a), $a] <=> [is_string($b), $b];
    }
}
