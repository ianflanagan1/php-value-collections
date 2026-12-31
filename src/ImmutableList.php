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
 * The shared list: any number of values of one type, in an order that is part of the value. Two
 * lists are equal under Equality::equal() when they hold equal elements in the same order.
 *
 * Nothing changes a list: with(), concat() and the operations each return another. An element is
 * of any type, since a list finds none by equality. fromArray() and $items are where a list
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
     * @param  list<T>  $items  The elements, in order: what a loop over the list visits.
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
        return self::fromArray([]);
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
        return self::fromArray(array_map(
            callback: $make,
            array: array_keys(array_fill(
                start_index: 0,
                count: $count,
                value: null,
            )),
        ));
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
        return $lists->flatMap(static fn (self $list): self => $list);
    }

    /**
     * The total of the elements: 0 for an empty list.
     * Fails when the total is outside the range of an integer.
     *
     * @param  self<int>  $list
     * @return Success<int>|Failure<SumError>
     */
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
     * The element at the position, which counts from 0, or null when the list has no such
     * position.
     *
     *
     * @return T|null
     */
    public function at(int $position): mixed
    {
        return $this->items[$position] ?? null;
    }

    /**
     * The list with the element after the others.
     *
     * @template Added
     *
     * @param  Added  $element
     * @return self<T|Added>
     */
    public function with(mixed $element): self
    {
        return self::fromArray([...$this->items, $element]);
    }

    /**
     * The elements of the list, and then those of the other.
     *
     * @template Added
     *
     * @param  self<Added>  $other
     * @return self<T|Added>
     */
    public function concat(self $other): self
    {
        return self::fromArray([...$this->items, ...$other->items]);
    }

    /**
     * The elements from last to first.
     *
     *
     * @return self<T>
     */
    public function reverse(): self
    {
        return self::fromArray(array_reverse(array: $this->items, preserve_keys: false));
    }

    /**
     * The first elements, as many as the count: the whole list when it holds no more.
     *
     *
     * @param  non-negative-int  $count
     * @return self<T>
     */
    public function take(int $count): self
    {
        return self::fromArray(array_slice(
            array: $this->items,
            offset: 0,
            length: $count,
        ));
    }

    /**
     * The last elements, as many as the count, in their order: the whole list when it holds no
     * more.
     *
     *
     * @param  non-negative-int  $count
     * @return self<T>
     */
    public function takeLast(int $count): self
    {
        return $this->reverse()->take($count)->reverse();
    }

    /**
     * The elements before the first that fails the test: the whole list when none does.
     *
     *
     * @param  Closure(T): bool  $passes
     * @return self<T>
     */
    public function takeWhile(Closure $passes): self
    {
        return $this->take($this->countBeforeFailing($passes));
    }

    /**
     * The elements after the first ones, which are as many as the count: none when the list holds
     * no more.
     *
     *
     * @param  non-negative-int  $count
     * @return self<T>
     */
    public function drop(int $count): self
    {
        return self::fromArray(array_slice(
            array: $this->items,
            offset: $count,
            preserve_keys: false,
        ));
    }

    /**
     * The elements before the last ones, which are as many as the count: none when the list holds
     * no more.
     *
     *
     * @param  non-negative-int  $count
     * @return self<T>
     */
    public function dropLast(int $count): self
    {
        return $this->reverse()->drop($count)->reverse();
    }

    /**
     * The first element that fails the test and all after it: none when every element passes.
     *
     *
     * @param  Closure(T): bool  $passes
     * @return self<T>
     */
    public function dropWhile(Closure $passes): self
    {
        return $this->drop($this->countBeforeFailing($passes));
    }

    /**
     * The list of what the function gives for each element.
     *
     * @template Result
     *
     * @param  Closure(T): Result  $transform
     * @return self<Result>
     */
    public function map(Closure $transform): self
    {
        return self::fromArray(array_map($transform, $this->items));
    }

    /**
     * The list of what the function gives for each element, leaving out each null. A function that
     * gives null for all but one variant of a sealed union gives a list of that variant, which
     * filter() can't, since its result has the type of the list it took.
     *
     * @template Result
     *
     * @param  Closure(T): (Result|null)  $transform
     * @return self<Result>
     */
    public function mapNotNull(Closure $transform): self
    {
        $made = [];
        foreach ($this->items as $item) {
            $mapped = $transform($item);
            if ($mapped !== null) {
                $made[] = $mapped;
            }
        }

        return self::fromArray($made);
    }

    /**
     * The lists the function gives for each element, joined.
     *
     * @template Result
     *
     * @param  Closure(T): self<Result>  $transform
     * @return self<Result>
     */
    public function flatMap(Closure $transform): self
    {
        $parts = array_map(static fn (mixed $element): array => $transform($element)->items, $this->items);

        return self::fromArray(array_merge(...$parts));
    }

    /**
     * The list of the elements that pass the test.
     *
     *
     * @param  Closure(T): bool  $passes
     * @return self<T>
     */
    public function filter(Closure $passes): self
    {
        return self::fromArray(array_values(array_filter($this->items, $passes)));
    }

    /**
     * Two lists: one of the elements that pass the test, and one of the rest.
     *
     *
     * @param  Closure(T): bool  $passes
     * @return ImmutablePartition<self<T>>
     */
    public function partition(Closure $passes): ImmutablePartition
    {
        $passing = array_filter($this->items, $passes);

        return ImmutablePartition::of(
            passing: self::fromArray(array_values($passing)),
            rest: self::fromArray(array_values(array_diff_key($this->items, $passing))),
        );
    }

    /**
     * Whether any element passes the test; none of an empty list does.
     *
     *
     * @param  Closure(T): bool  $passes
     */
    public function some(Closure $passes): bool
    {
        // array_any() passes the key too, which a function that takes more would read.
        return array_any($this->items, static fn (mixed $element): bool => $passes($element));
    }

    /**
     * Whether every element passes the test, as it does in an empty list.
     *
     *
     * @param  Closure(T): bool  $passes
     */
    public function every(Closure $passes): bool
    {
        return array_all($this->items, static fn (mixed $element): bool => $passes($element));
    }

    /**
     * The first element that passes the test, or null when none does.
     *
     *
     * @param  Closure(T): bool  $passes
     * @return T|null
     */
    public function find(Closure $passes): mixed
    {
        return array_find($this->items, static fn (mixed $element): bool => $passes($element));
    }

    /**
     * How many elements pass the test.
     *
     *
     * @param  Closure(T): bool  $passes
     */
    public function countWhere(Closure $passes): int
    {
        return count(array_filter($this->items, $passes));
    }

    /**
     * The first element with each key the function gives, in their order. Fails when Key::of()
     * gives one of the keys no key of its own.
     *
     * @template K of Value|UnitEnum|string|int
     *
     * @param  Closure(T): K  $keyOf
     * @return Success<self<T>>|Failure<KeyError>
     */
    public function uniqueBy(Closure $keyOf): Success|Failure
    {
        $held = [];
        foreach ($this->items as $item) {
            $result = Key::of($keyOf($item));
            if (! $result instanceof Success) {
                return $result;
            }

            $held += [$result->value => $item];
        }

        return Success::of(self::fromArray(array_values($held)));
    }

    /**
     * The first element with the least key, in the order sortBy() gives, or null when the list is
     * empty.
     *
     *
     * @param  Closure(T): (int|string)  $keyOf
     * @return T|null
     */
    public function minBy(Closure $keyOf): mixed
    {
        return $this->sortBy($keyOf)->first();
    }

    /**
     * The first element with the greatest key, in the order sortBy() gives, or null when the list
     * is empty.
     *
     *
     * @param  Closure(T): (int|string)  $keyOf
     * @return T|null
     */
    public function maxBy(Closure $keyOf): mixed
    {
        return $this->sortByDescending($keyOf)->first();
    }

    /**
     * The elements in order of the key the function gives for each, those with equal keys in the
     * order they had. Integers are in order of size and come before strings, which are in order of
     * their bytes.
     *
     *
     * @param  Closure(T): (int|string)  $keyOf
     * @return self<T>
     */
    public function sortBy(Closure $keyOf): self
    {
        return $this->sorted($keyOf, self::order(...));
    }

    /**
     * The elements in the reverse of the order sortBy() gives their keys, those with equal keys in
     * the order they had.
     *
     *
     * @param  Closure(T): (int|string)  $keyOf
     * @return self<T>
     */
    public function sortByDescending(Closure $keyOf): self
    {
        return $this->sorted(
            keyOf: $keyOf,
            compare: static fn (int|string $a, int|string $b): int => self::order($b, $a),
        );
    }

    /**
     * Lists of the length, the last shorter where the elements run out.
     *
     *
     * @param  positive-int  $length
     * @return self<self<T>>
     */
    public function chunk(int $length): self
    {
        return self::fromArray(array_chunk(
            array: $this->items,
            length: $length,
            preserve_keys: false,
        ))->map(self::fromArray(...));
    }

    /**
     * Each element but the last, on the left of the next.
     *
     *
     * @return self<ImmutableListPair<T, T>>
     */
    public function pairs(): self
    {
        return self::fromArray(array_map(
            ImmutableListPair::of(...),
            array_slice(
                array: $this->items,
                offset: 0,
                length: -1,
            ),
            $this->drop(1)->items,
        ));
    }

    /**
     * The elements of the two lists paired by position. Fails when one list is longer.
     *
     * @template R
     *
     * @param  self<R>  $right
     * @return Success<self<ImmutableListPair<T, R>>>|Failure<ImmutableListError>
     */
    public function zip(self $right): Success|Failure
    {
        if ($this->size() !== $right->size()) {
            return Failure::of(ImmutableListError::DifferentLengths);
        }

        return Success::of(self::fromArray(array_map(
            ImmutableListPair::of(...),
            $this->items,
            $right->items,
        )));
    }

    /**
     * Each element with its position.
     *
     *
     * @return self<ImmutableListElement<T>>
     */
    public function indexed(): self
    {
        return self::fromArray(array_map(
            ImmutableListElement::of(...),
            array_keys($this->items),
            $this->items,
        ));
    }

    /**
     * The list of what the function makes of each element. Fails with the first failure the
     * function gives, and calls it for no element after that one.
     *
     * @template Result of Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null
     * @template E of ResultErrorInterface
     *
     * @param  Closure(T): (Success<Result>|Failure<E>)  $transform
     * @return Success<self<Result>>|Failure<E>
     */
    public function mapOrFail(Closure $transform): Success|Failure
    {
        $made = [];
        foreach ($this->items as $item) {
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
     * @template Built
     *
     * @param  Built  $seed
     * @param  Closure(Built, T): Built  $step
     * @return Built
     */
    public function fold(mixed $seed, Closure $step): mixed
    {
        return array_reduce(
            array: $this->items,
            callback: $step,
            initial: $seed,
        );
    }

    /**
     * What fold() builds, by a function that can fail. Fails with the first failure the function
     * gives, and calls it for no element after that one.
     *
     * @template Built of Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null
     * @template E of ResultErrorInterface
     *
     * @param  Built  $seed
     * @param  Closure(Built, T): (Success<Built>|Failure<E>)  $step
     * @return Success<Built>|Failure<E>
     */
    public function foldOrFail(Value|UnitEnum|array|string|int|float|bool|null $seed, Closure $step): Success|Failure
    {
        $result = Success::of($seed);
        foreach ($this->items as $item) {
            $result = $step($result->value, $item);
            if (! $result instanceof Success) {
                return $result;
            }
        }

        return $result;
    }

    /**
     * The seed, and then what fold() has built after each element, such as an account's balance
     * after each payment. It holds one more element than the list.
     *
     * @template Built
     *
     * @param  Built  $seed
     * @param  Closure(Built, T): Built  $step
     * @return self<Built>
     */
    public function runningFold(mixed $seed, Closure $step): self
    {
        $built = $seed;
        $steps = [$seed];
        foreach ($this->items as $item) {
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
     *
     * @return int<0, max>
     */
    public function size(): int
    {
        return count($this->items);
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

        if (is_int($a) && is_int($b)) {
            return $a <=> $b;
        }

        // An integer comes before a string
        return strcmp(get_debug_type($a), get_debug_type($b));
    }

    /**
     * How many elements come before the first that fails the test: all of them when none does.
     *
     *
     * @param  Closure(T): bool  $passes
     * @return non-negative-int
     */
    private function countBeforeFailing(Closure $passes): int
    {
        return array_find_key($this->items, static fn (mixed $element): bool => ! $passes($element)) ?? count(
            $this->items,
        );
    }

    /**
     * The elements in the order the comparison gives their keys.
     *
     *
     * @param  Closure(T): (int|string)  $keyOf
     * @param  Closure(int|string, int|string): int  $compare
     * @return self<T>
     */
    private function sorted(Closure $keyOf, Closure $compare): self
    {
        $keyed = array_map(
            callback: static fn (mixed $item): array => ['key' => $keyOf($item), 'item' => $item],
            array: $this->items,
        );
        usort(
            array: $keyed,
            callback: static fn (array $a, array $b): int => $compare($a['key'], $b['key']),
        );

        return self::fromArray(array_column($keyed, 'item'));
    }
}
