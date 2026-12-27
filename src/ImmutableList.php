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
 * The shared list: any number of values of one type, in an order that is part of the value. Two
 * lists are equal under Equality::equal() when they hold equal elements in the same order.
 *
 * Nothing changes a list: with(), concat() and the operations each return another. An element is
 * of any type, since a list finds none by equality. fromArray() and toArray() are where a list
 * meets code that takes or gives PHP arrays.
 *
 * What makes a map from a list is a factory method of ImmutableMap, which already names this
 * class.
 *
 * @template-covariant T
 */
final readonly class ImmutableList implements Value
{
    /**
     * @param  list<T>  $items  The elements, in order. Read them with toArray().
     */
    private function __construct(public array $items)
    {
    }

    /**
     * An empty list.
     *
     * @return self<never>
     */
    public static function empty(): self
    {
        return self::fromArray(items: []);
    }

    /**
     * The list of the array's values, in their order.
     *
     * @template U
     *
     * @param  list<U>  $items
     * @return self<U>
     */
    public static function fromArray(array $items): self
    {
        return new self($items);
    }

    /**
     * The list of what the function gives for each position, which counts from 0, up to the count.
     *
     * @template Result
     *
     * @param  non-negative-int  $count
     * @param  Closure(non-negative-int): Result  $make
     * @return self<Result>
     */
    public static function generate(int $count, Closure $make): self
    {
        return self::fromArray(array_map($make, array_keys(array_fill(start_index: 0, count: $count, value: null))));
    }

    /**
     * The element at the position, which counts from 0, or null when the list has no such
     * position.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @return U|null
     */
    public static function at(self $list, int $position): mixed
    {
        return $list->items[$position] ?? null;
    }

    /**
     * The list with the element after the others.
     *
     * @template Held
     * @template Added
     *
     * @param  self<Held>  $list
     * @param  Added  $element
     * @return self<Held|Added>
     */
    public static function with(self $list, mixed $element): self
    {
        return self::fromArray([...$list->items, $element]);
    }

    /**
     * The elements of the list, and then those of the other.
     *
     * @template Held
     * @template Added
     *
     * @param  self<Held>  $list
     * @param  self<Added>  $other
     * @return self<Held|Added>
     */
    public static function concat(self $list, self $other): self
    {
        return self::fromArray([...$list->items, ...$other->items]);
    }

    /**
     * The elements from last to first.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @return self<U>
     */
    public static function reverse(self $list): self
    {
        return self::fromArray(array_reverse($list->items));
    }

    /**
     * The first elements, as many as the count: the whole list when it holds no more.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  non-negative-int  $count
     * @return self<U>
     */
    public static function take(self $list, int $count): self
    {
        return self::fromArray(array_slice(array: $list->items, offset: 0, length: $count));
    }

    /**
     * The last elements, as many as the count, in their order: the whole list when it holds no
     * more.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  non-negative-int  $count
     * @return self<U>
     */
    public static function takeLast(self $list, int $count): self
    {
        return self::reverse(self::take(self::reverse($list), $count));
    }

    /**
     * The elements before the first that fails the test: the whole list when none does.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): bool  $passes
     * @return self<U>
     */
    public static function takeWhile(self $list, Closure $passes): self
    {
        return self::take($list, self::countBeforeFailing($list, $passes));
    }

    /**
     * The elements after the first ones, which are as many as the count: none when the list holds
     * no more.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  non-negative-int  $count
     * @return self<U>
     */
    public static function drop(self $list, int $count): self
    {
        return self::fromArray(array_slice($list->items, $count));
    }

    /**
     * The elements before the last ones, which are as many as the count: none when the list holds
     * no more.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  non-negative-int  $count
     * @return self<U>
     */
    public static function dropLast(self $list, int $count): self
    {
        return self::reverse(self::drop(self::reverse($list), $count));
    }

    /**
     * The first element that fails the test and all after it: none when every element passes.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): bool  $passes
     * @return self<U>
     */
    public static function dropWhile(self $list, Closure $passes): self
    {
        return self::drop($list, self::countBeforeFailing($list, $passes));
    }

    /**
     * The list of what the function gives for each element.
     *
     * @template U
     * @template Result
     *
     * @param  self<U>  $list
     * @param  Closure(U): Result  $transform
     * @return self<Result>
     */
    public static function map(self $list, Closure $transform): self
    {
        return self::fromArray(array_map($transform, $list->items));
    }

    /**
     * The list of what the function gives for each element, leaving out each null. A function that
     * gives null for all but one variant of a sealed union gives a list of that variant, which
     * filter() can't, since its result has the type of the list it took.
     *
     * @template U
     * @template Result
     *
     * @param  self<U>  $list
     * @param  Closure(U): (Result|null)  $transform
     * @return self<Result>
     */
    public static function mapNotNull(self $list, Closure $transform): self
    {
        $made = [];
        foreach ($list->items as $item) {
            $result = $transform($item);
            if ($result !== null) {
                $made[] = $result;
            }
        }

        return self::fromArray($made);
    }

    /**
     * The lists the function gives for each element, joined.
     *
     * @template U
     * @template Result
     *
     * @param  self<U>  $list
     * @param  Closure(U): self<Result>  $transform
     * @return self<Result>
     */
    public static function flatMap(self $list, Closure $transform): self
    {
        return self::fromArray(array_merge(...array_map(
            static fn (mixed $element): array => $transform($element)->items,
            $list->items,
        )));
    }

    /**
     * The elements of each list, joined. A list that is itself an element of one stays whole.
     *
     * @template U
     *
     * @param  self<self<U>>  $lists
     * @return self<U>
     */
    public static function flatten(self $lists): self
    {
        return self::flatMap($lists, static fn (self $list): self => $list);
    }

    /**
     * The list of the elements that pass the test.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): bool  $passes
     * @return self<U>
     */
    public static function filter(self $list, Closure $passes): self
    {
        return self::fromArray(array_values(array_filter($list->items, $passes)));
    }

    /**
     * Two lists: one of the elements that pass the test, and one of the rest.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): bool  $passes
     * @return ImmutablePartition<self<U>>
     */
    public static function partition(self $list, Closure $passes): ImmutablePartition
    {
        $passing = array_filter($list->items, $passes);

        return ImmutablePartition::of(
            self::fromArray(array_values($passing)),
            self::fromArray(array_values(array_diff_key($list->items, $passing))),
        );
    }

    /**
     * Whether any element passes the test; none of an empty list does.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): bool  $passes
     */
    public static function some(self $list, Closure $passes): bool
    {
        // array_any() passes the key too, which a function that takes more would read.
        return array_any($list->items, static fn (mixed $element): bool => $passes($element));
    }

    /**
     * Whether every element passes the test, as it does in an empty list.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): bool  $passes
     */
    public static function every(self $list, Closure $passes): bool
    {
        return array_all($list->items, static fn (mixed $element): bool => $passes($element));
    }

    /**
     * The first element that passes the test, or null when none does.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): bool  $passes
     * @return U|null
     */
    public static function find(self $list, Closure $passes): mixed
    {
        return array_find($list->items, static fn (mixed $element): bool => $passes($element));
    }

    /**
     * How many elements pass the test.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): bool  $passes
     */
    public static function countWhere(self $list, Closure $passes): int
    {
        return count(array_filter($list->items, $passes));
    }

    /**
     * The total of the elements: 0 for an empty list.
     * Fails when the total is outside the range of an integer.
     *
     * @param  self<int>  $list
     * @return Success<int>|Failure<SumError>
     */
    #[NoDiscard]
    public static function sum(self $list): Success|Failure
    {
        // The sums of the upper and the lower 32 bits of each element, which can't overflow, so
        // that a total that fits is found whatever the totals on the way to it.
        $upperHalfSum = 0;
        $lowerHalfSum = 0;
        foreach ($list->items as $item) {
            $upperHalfSum += $item >> 32;
            $lowerHalfSum += $item & 0xFFFFFFFF;
        }

        $upperHalfSum += $lowerHalfSum >> 32;
        if ($upperHalfSum < -0x80000000 || $upperHalfSum > 0x7FFFFFFF) {
            return Failure::of(SumError::OutOfRange);
        }

        return Success::of(($upperHalfSum << 32) | ($lowerHalfSum & 0xFFFFFFFF));
    }

    /**
     * The strings as one, with the separator between each two: an empty string for an empty list.
     *
     * @param  self<string>  $list
     */
    public static function join(self $list, string $separator): string
    {
        return implode($separator, $list->items);
    }

    /**
     * The first element with each key the function gives, in their order. Fails when Key::of()
     * gives one of the keys no key of its own.
     *
     * @template U
     * @template K of Value|UnitEnum|string|int
     *
     * @param  self<U>  $list
     * @param  Closure(U): K  $keyOf
     * @return Success<self<U>>|Failure<KeyError>
     */
    #[NoDiscard]
    public static function uniqueBy(self $list, Closure $keyOf): Success|Failure
    {
        $held = [];
        foreach ($list->items as $item) {
            $key = Key::of($keyOf($item));
            if (! $key instanceof Success) {
                return $key;
            }

            $held += [$key->value => $item];
        }

        return Success::of(self::fromArray(array_values($held)));
    }

    /**
     * The first element with the least key, in the order sortBy() gives, or null when the list is
     * empty.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): (int|string)  $keyOf
     * @return U|null
     */
    public static function minBy(self $list, Closure $keyOf): mixed
    {
        return self::sortBy($list, $keyOf)->first();
    }

    /**
     * The first element with the greatest key, in the order sortBy() gives, or null when the list
     * is empty.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): (int|string)  $keyOf
     * @return U|null
     */
    public static function maxBy(self $list, Closure $keyOf): mixed
    {
        return self::sortByDescending($list, $keyOf)->first();
    }

    /**
     * The elements in order of the key the function gives for each, those with equal keys in the
     * order they had. Integers are in order of size and come before strings, which are in order of
     * their bytes.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): (int|string)  $keyOf
     * @return self<U>
     */
    public static function sortBy(self $list, Closure $keyOf): self
    {
        return self::sorted($list, $keyOf, self::order(...));
    }

    /**
     * The elements in the reverse of the order sortBy() gives their keys, those with equal keys in
     * the order they had.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): (int|string)  $keyOf
     * @return self<U>
     */
    public static function sortByDescending(self $list, Closure $keyOf): self
    {
        return self::sorted($list, $keyOf, static fn (int|string $a, int|string $b): int => self::order($b, $a));
    }

    /**
     * Lists of the length, the last shorter where the elements run out.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  positive-int  $length
     * @return self<self<U>>
     */
    public static function chunk(self $list, int $length): self
    {
        return self::fromArray(array_map(self::fromArray(...), array_chunk($list->items, $length)));
    }

    /**
     * Each element but the last, on the left of the next.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @return self<ImmutableListPair<U, U>>
     */
    public static function pairs(self $list): self
    {
        return self::fromArray(array_map(ImmutableListPair::of(...), array_slice(array: $list->items, offset: 0, length: -1), array_slice(array: $list->items, offset: 1)));
    }

    /**
     * The elements of the two lists paired by position. Fails when one list is longer.
     *
     * @template L
     * @template R
     *
     * @param  self<L>  $left
     * @param  self<R>  $right
     * @return Success<self<ImmutableListPair<L, R>>>|Failure<ImmutableListError>
     */
    #[NoDiscard]
    public static function zip(self $left, self $right): Success|Failure
    {
        if ($left->size() !== $right->size()) {
            return Failure::of(ImmutableListError::DifferentLengths);
        }

        return Success::of(self::fromArray(array_map(ImmutableListPair::of(...), $left->items, $right->items)));
    }

    /**
     * Each element with its position.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @return self<ImmutableListElement<U>>
     */
    public static function indexed(self $list): self
    {
        return self::fromArray(array_map(ImmutableListElement::of(...), array_keys($list->items), $list->items));
    }

    /**
     * The list of what the function makes of each element. Fails with the first failure the
     * function gives, and calls it for no element after that one.
     *
     * @template U
     * @template Result of Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null
     * @template E of ResultErrorInterface
     *
     * @param  self<U>  $list
     * @param  Closure(U): (Success<Result>|Failure<E>)  $transform
     * @return Success<self<Result>>|Failure<E>
     */
    #[NoDiscard]
    public static function mapOrFail(self $list, Closure $transform): Success|Failure
    {
        $made = [];
        foreach ($list->items as $item) {
            $result = $transform($item);
            if (! $result instanceof Success) {
                return $result;
            }

            $made[] = $result->value;
        }

        return Success::of(self::fromArray($made));
    }

    /**
     * What is built from the seed by applying the function to what is built so far and each element
     * in turn: the seed itself for an empty list.
     *
     * @template U
     * @template Built
     *
     * @param  self<U>  $list
     * @param  Built  $seed
     * @param  Closure(Built, U): Built  $step
     * @return Built
     */
    public static function fold(self $list, mixed $seed, Closure $step): mixed
    {
        return array_reduce($list->items, $step, $seed);
    }

    /**
     * What fold() builds, by a function that can fail. Fails with the first failure the function
     * gives, and calls it for no element after that one.
     *
     * @template U
     * @template Built of Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null
     * @template E of ResultErrorInterface
     *
     * @param  self<U>  $list
     * @param  Built  $seed
     * @param  Closure(Built, U): (Success<Built>|Failure<E>)  $step
     * @return Success<Built>|Failure<E>
     */
    #[NoDiscard]
    public static function foldOrFail(self $list, Value|UnitEnum|array|string|int|float|bool|null $seed, Closure $step): Success|Failure
    {
        $built = Success::of($seed);
        foreach ($list->items as $item) {
            $built = $step($built->value, $item);
            if (! $built instanceof Success) {
                return $built;
            }
        }

        return $built;
    }

    /**
     * The seed, and then what fold() has built after each element, such as an account's balance
     * after each payment. It holds one more element than the list.
     *
     * @template U
     * @template Built
     *
     * @param  self<U>  $list
     * @param  Built  $seed
     * @param  Closure(Built, U): Built  $step
     * @return self<Built>
     */
    public static function runningFold(self $list, mixed $seed, Closure $step): self
    {
        $built = $seed;
        $steps = [$seed];
        foreach ($list->items as $item) {
            $built = $step($built, $item);
            $steps[] = $built;
        }

        return self::fromArray($steps);
    }

    /**
     * Whether the list holds no element.
     */
    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /**
     * The first element, or null when the list is empty.
     *
     * @return T|null
     */
    public function first(): mixed
    {
        return array_first($this->items);
    }

    /**
     * The last element, or null when the list is empty.
     *
     * @return T|null
     */
    public function last(): mixed
    {
        return array_last($this->items);
    }

    /**
     * How many elements the list holds.
     */
    public function size(): int
    {
        return count($this->items);
    }

    /**
     * The elements as a PHP array: what a loop over the list visits.
     *
     * @return list<T>
     */
    public function toArray(): array
    {
        return $this->items;
    }

    /**
     * How many elements come before the first that fails the test: all of them when none does.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): bool  $passes
     * @return non-negative-int
     */
    private static function countBeforeFailing(self $list, Closure $passes): int
    {
        return array_find_key($list->items, static fn (mixed $element): bool => ! $passes($element)) ?? count($list->items);
    }

    /**
     * The elements in the order the comparison gives their keys.
     *
     * @template U
     *
     * @param  self<U>  $list
     * @param  Closure(U): (int|string)  $keyOf
     * @param  Closure(int|string, int|string): int  $compare
     * @return self<U>
     */
    private static function sorted(self $list, Closure $keyOf, Closure $compare): self
    {
        $keys = array_map($keyOf, $list->items);
        $positions = array_keys($list->items);
        usort($positions, static fn (int $a, int $b): int => $compare($keys[$a], $keys[$b]));

        return self::fromArray(array_map(static fn (int $position): mixed => $list->items[$position], $positions));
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
