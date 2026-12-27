<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableList;
use IanFlanagan\PhpValueCollections\ImmutableListElement;
use IanFlanagan\PhpValueCollections\ImmutableListError;
use IanFlanagan\PhpValueCollections\ImmutableListPair;
use IanFlanagan\PhpValueCollections\SumError;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Circle;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Reading;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Shape;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Sku;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Square;
use IanFlanagan\PhpValueEquality\Equality;
use IanFlanagan\PhpValueEquality\KeyError;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;
use UnitEnum;

final class ImmutableListTest extends TestCase
{
    public function test_a_list_holds_the_arrays_values_in_order(): void
    {
        $this->assertSame([3, 1, 3], $this->list([3, 1, 3])->toArray());
        $this->assertSame(3, $this->list([3, 1, 3])->size());
        $this->assertSame([], ImmutableList::empty()->toArray());
        $this->assertSame(0, ImmutableList::empty()->size());
    }

    public function test_two_lists_are_equal_when_they_hold_equal_elements_in_the_same_order(): void
    {
        EqualityAssertion::assertEqual($this->list([Sku::of('A1'), Sku::of('B2')]), $this->list([Sku::of('A1'), Sku::of('B2')]));
        $this->assertFalse(Equality::equal($this->list([1, 2]), $this->list([2, 1])));
        $this->assertFalse(Equality::equal($this->list([1, 2]), $this->list([1])));
    }

    public function test_the_element_at_a_position_counts_from_0_and_is_null_past_either_end(): void
    {
        $list = $this->list(['a', 'b']);

        $this->assertSame('a', ImmutableList::at(list: $list, position: 0));
        $this->assertSame('b', ImmutableList::at(list: $list, position: 1));
        $this->assertNull(ImmutableList::at(list: $list, position: 2));
        $this->assertNull(ImmutableList::at(list: $list, position: -1));
    }

    public function test_a_list_with_an_element_holds_it_last_and_leaves_the_list_as_it_was(): void
    {
        $list = $this->list([1, 2]);

        $this->assertSame([1, 2, 3], ImmutableList::with(list: $list, element: 3)->toArray());
        $this->assertSame([1, 2], $list->toArray());
    }

    public function test_two_lists_concatenated_hold_the_elements_of_the_first_and_then_of_the_second(): void
    {
        $this->assertSame([2, 1, 3, 2], ImmutableList::concat($this->list([2, 1]), $this->list([3, 2]))->toArray());
    }

    public function test_a_list_mapped_holds_each_result_in_order(): void
    {
        $this->assertSame(['n2', 'n1', 'n2'], ImmutableList::map($this->list([2, 1, 2]), static fn (int $n): string => 'n' . $n)->toArray());
    }

    public function test_a_list_flat_mapped_joins_the_lists_its_elements_give(): void
    {
        $this->assertSame([1, 10, 2, 20], ImmutableList::flatMap($this->list([1, 2]), fn (int $n): ImmutableList => $this->list([$n, $n * 10]))->toArray());
        $this->assertSame([], ImmutableList::flatMap(list: $this->list(items: []), transform: fn (int $n): ImmutableList => $this->list([$n]))->toArray());
    }

    public function test_a_list_filtered_is_a_list_of_the_elements_that_pass(): void
    {
        $this->assertSame([5, 4], ImmutableList::filter($this->list([5, 1, 4]), static fn (int $n): bool => $n > 1)->toArray());
        $this->assertSame([4], ImmutableList::filter($this->list([1, 4]), static fn (int $n): bool => $n > 1)->toArray());
    }

    public function test_a_list_partitioned_gives_the_elements_that_pass_and_the_rest_each_a_list(): void
    {
        $partition = ImmutableList::partition($this->list([1, 5, 2, 4]), static fn (int $n): bool => $n > 2);

        $this->assertSame([5, 4], $partition->passing->toArray());
        $this->assertSame([1, 2], $partition->rest->toArray());
    }

    public function test_some_or_every_element_passes(): void
    {
        $this->assertTrue(ImmutableList::some($this->list([1, 5]), static fn (int $n): bool => $n > 4));
        $this->assertFalse(ImmutableList::some($this->list([1, 5]), static fn (int $n): bool => $n > 5));
        $this->assertFalse(ImmutableList::some(list: $this->list(items: []), passes: static fn (): bool => true));
        $this->assertTrue(ImmutableList::every($this->list([1, 5]), static fn (int $n): bool => $n > 0));
        $this->assertFalse(ImmutableList::every($this->list([1, 5]), static fn (int $n): bool => $n > 1));
        $this->assertTrue(ImmutableList::every(list: $this->list(items: []), passes: static fn (): bool => false));
    }

    public function test_the_first_element_that_passes_is_found(): void
    {
        $this->assertSame(5, ImmutableList::find($this->list([1, 5, 7]), static fn (int $n): bool => $n > 4));
        $this->assertNull(ImmutableList::find($this->list([1]), static fn (int $n): bool => $n > 4));
    }

    public function test_an_operation_passes_a_function_the_element_and_nothing_else(): void
    {
        $this->assertTrue(ImmutableList::some($this->list(['a']), $this->hasText(...)));
        $this->assertTrue(ImmutableList::every($this->list(['a']), $this->hasText(...)));
        $this->assertSame('a', ImmutableList::find($this->list(['', 'a']), $this->hasText(...)));
    }

    public function test_the_elements_that_pass_are_counted(): void
    {
        $this->assertSame(2, ImmutableList::countWhere($this->list([1, 2, 3]), static fn (int $n): bool => $n > 1));
    }

    public function test_the_sum_of_a_list_is_the_total_of_its_elements(): void
    {
        EqualityAssertion::assertEqual(Success::of(value: 7), ImmutableList::sum($this->list([1, 3, 3])));
        EqualityAssertion::assertEqual(Success::of(value: 0), ImmutableList::sum($this->list(items: [])));
    }

    public function test_a_sum_is_exact_up_to_either_end_of_the_range_of_an_integer(): void
    {
        EqualityAssertion::assertEqual(Success::of(PHP_INT_MAX), ImmutableList::sum($this->list([PHP_INT_MAX - 1, 1])));
        EqualityAssertion::assertEqual(Success::of(PHP_INT_MIN), ImmutableList::sum($this->list([PHP_INT_MIN + 1, -1])));
        EqualityAssertion::assertEqual(Success::of(value: 4294967296), ImmutableList::sum($this->list([4294967295, 1])));
        EqualityAssertion::assertEqual(Success::of(value: -4294967297), ImmutableList::sum($this->list([-4294967296, -1])));
    }

    public function test_a_total_outside_the_range_of_an_integer_is_a_failure(): void
    {
        EqualityAssertion::assertEqual(Failure::of(SumError::OutOfRange), ImmutableList::sum($this->list([PHP_INT_MAX, 1])));
        EqualityAssertion::assertEqual(Failure::of(SumError::OutOfRange), ImmutableList::sum($this->list([PHP_INT_MIN, -1])));
    }

    public function test_the_order_of_the_elements_never_changes_whether_a_total_fits(): void
    {
        EqualityAssertion::assertEqual(Success::of(PHP_INT_MAX), ImmutableList::sum($this->list([PHP_INT_MAX, 1, -1])));
        EqualityAssertion::assertEqual(Success::of(PHP_INT_MAX), ImmutableList::sum($this->list([-1, 1, PHP_INT_MAX])));
        EqualityAssertion::assertEqual(Success::of(value: -1), ImmutableList::sum($this->list([PHP_INT_MIN, PHP_INT_MAX])));
    }

    public function test_a_list_unique_by_a_key_keeps_the_first_element_with_each(): void
    {
        $this->assertSame(['b1', 'a1'], $this->succeeded(ImmutableList::uniqueBy($this->list(['b1', 'a1', 'b2']), static fn (string $text): Sku => Sku::of($text[0])))->toArray());
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotANumber),
            ImmutableList::uniqueBy($this->list([1]), static fn (int $n): Reading => Reading::of(NAN)),
        );
    }

    public function test_the_element_with_the_least_or_greatest_key_is_the_first_of_equals(): void
    {
        $length = static fn (string $text): int => strlen($text);
        $none = ImmutableList::filter($this->list(['a']), static fn (string $text): bool => $text === '');

        $this->assertSame('a', ImmutableList::minBy($this->list(['ccc', 'a', 'b', 'ddd']), $length));
        $this->assertSame('ccc', ImmutableList::maxBy($this->list(['a', 'ccc', 'b', 'ddd']), $length));
        $this->assertNull(ImmutableList::minBy($none, $length));
        $this->assertNull(ImmutableList::maxBy($none, $length));
    }

    public function test_a_list_sorted_is_in_order_of_the_key_with_equals_in_the_order_they_had(): void
    {
        $this->assertSame(['b', 'a', 'cc', 'ddd'], ImmutableList::sortBy($this->list(['ddd', 'b', 'cc', 'a']), static fn (string $text): int => strlen($text))->toArray());
    }

    public function test_keys_that_are_strings_are_ordered_by_their_bytes_even_when_they_read_as_numbers(): void
    {
        $this->assertSame(['10', '1e1', '9'], ImmutableList::sortBy($this->list(['9', '1e1', '10']), static fn (string $text): string => $text)->toArray());
        $this->assertSame('10', ImmutableList::minBy($this->list(['9', '10']), static fn (string $text): string => $text));
    }

    public function test_keys_that_are_integers_come_before_keys_that_are_strings(): void
    {
        $this->assertSame([5, 10, '1', 'a'], ImmutableList::sortBy($this->list(['a', 10, '1', 5]), static fn (int|string $key): int|string => $key)->toArray());
    }

    public function test_a_list_chunked_is_lists_of_the_length_the_last_shorter(): void
    {
        EqualityAssertion::assertEqual($this->list([$this->list([1, 2]), $this->list([3])]), ImmutableList::chunk(list: $this->list([1, 2, 3]), length: 2));
        EqualityAssertion::assertEqual(ImmutableList::empty(), ImmutableList::chunk(list: $this->list(items: []), length: 2));
    }

    public function test_the_pairs_of_a_list_are_each_element_with_the_next(): void
    {
        EqualityAssertion::assertEqual($this->list([ImmutableListPair::of(left: 1, right: 2), ImmutableListPair::of(left: 2, right: 3)]), ImmutableList::pairs($this->list([1, 2, 3])));
        EqualityAssertion::assertEqual(ImmutableList::empty(), ImmutableList::pairs($this->list([1])));
        EqualityAssertion::assertEqual(ImmutableList::empty(), ImmutableList::pairs($this->list(items: [])));
    }

    public function test_two_lists_zipped_pair_their_elements_by_position(): void
    {
        EqualityAssertion::assertEqual(
            Success::of($this->list([ImmutableListPair::of(left: 1, right: 'a'), ImmutableListPair::of(left: 2, right: 'b')])),
            ImmutableList::zip($this->list([1, 2]), $this->list(['a', 'b'])),
        );
        EqualityAssertion::assertEqual(Success::of($this->list(items: [])), ImmutableList::zip($this->list(items: []), $this->list(items: [])));
        EqualityAssertion::assertEqual(Failure::of(ImmutableListError::DifferentLengths), ImmutableList::zip($this->list([1, 2]), $this->list(['a'])));
        EqualityAssertion::assertEqual(Failure::of(ImmutableListError::DifferentLengths), ImmutableList::zip($this->list([1]), $this->list(['a', 'b'])));
    }

    public function test_a_list_indexed_by_position_gives_each_element_with_its_position(): void
    {
        EqualityAssertion::assertEqual(
            $this->list([ImmutableListElement::of(position: 0, element: 'a'), ImmutableListElement::of(position: 1, element: 'b')]),
            ImmutableList::indexed($this->list(['a', 'b'])),
        );
    }

    public function test_a_list_mapped_by_a_function_that_can_fail_is_the_list_or_the_first_failure(): void
    {
        $under = static fn (int $n): Success|Failure => match (true) {
            $n < 10 => Success::of('n' . $n),
            $n < 20 => Failure::of(KeyError::NotANumber),
            default => Failure::of(KeyError::NotAValue),
        };

        EqualityAssertion::assertEqual(Success::of($this->list(['n1', 'n2'])), ImmutableList::mapOrFail($this->list([1, 2]), $under));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), ImmutableList::mapOrFail($this->list([1, 11, 21]), $under));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), ImmutableList::mapOrFail($this->list([21, 11]), $under));
    }

    public function test_a_fold_applies_the_function_to_what_is_built_so_far_and_each_element_in_order(): void
    {
        $this->assertSame('-123', ImmutableList::fold($this->list([1, 2, 3]), '-', static fn (string $built, int $n): string => $built . $n));
        $this->assertSame('-', ImmutableList::fold(list: $this->list(items: []), seed: '-', step: static fn (string $built, int $n): string => $built . $n));
    }

    public function test_a_list_is_empty_when_it_holds_no_element(): void
    {
        $this->assertTrue(ImmutableList::empty()->isEmpty());
        $this->assertFalse($this->list([null])->isEmpty());
    }

    public function test_the_first_and_the_last_element_are_null_for_an_empty_list(): void
    {
        $this->assertSame('a', $this->list(['a', 'b', 'c'])->first());
        $this->assertSame('c', $this->list(['a', 'b', 'c'])->last());

        $none = ImmutableList::filter($this->list(['a']), static fn (string $text): bool => $text === '');
        $this->assertNull($none->first());
        $this->assertNull($none->last());
    }

    public function test_a_generated_list_holds_what_the_function_gives_for_each_position_from_0(): void
    {
        $this->assertSame([0, 10, 20], ImmutableList::generate(count: 3, make: static fn (int $position): int => $position * 10)->toArray());
        $this->assertSame([], ImmutableList::generate(count: 0, make: static fn (int $position): int => $position)->toArray());
    }

    public function test_a_list_reversed_holds_its_elements_from_last_to_first(): void
    {
        $this->assertSame([3, 1, 2], ImmutableList::reverse($this->list([2, 1, 3]))->toArray());
        $this->assertSame([], ImmutableList::reverse($this->list(items: []))->toArray());
    }

    public function test_taking_elements_from_either_end_gives_as_many_as_there_are_up_to_the_count(): void
    {
        $list = $this->list([1, 2, 3]);

        $this->assertSame([1, 2], ImmutableList::take(list: $list, count: 2)->toArray());
        $this->assertSame([], ImmutableList::take(list: $list, count: 0)->toArray());
        $this->assertSame([1, 2, 3], ImmutableList::take(list: $list, count: 4)->toArray());
        $this->assertSame([2, 3], ImmutableList::takeLast(list: $list, count: 2)->toArray());
        $this->assertSame([], ImmutableList::takeLast(list: $list, count: 0)->toArray());
        $this->assertSame([1, 2, 3], ImmutableList::takeLast(list: $list, count: 4)->toArray());
    }

    public function test_dropping_elements_from_either_end_leaves_the_rest(): void
    {
        $list = $this->list([1, 2, 3]);

        $this->assertSame([3], ImmutableList::drop(list: $list, count: 2)->toArray());
        $this->assertSame([1, 2, 3], ImmutableList::drop(list: $list, count: 0)->toArray());
        $this->assertSame([], ImmutableList::drop(list: $list, count: 4)->toArray());
        $this->assertSame([1], ImmutableList::dropLast(list: $list, count: 2)->toArray());
        $this->assertSame([1, 2, 3], ImmutableList::dropLast(list: $list, count: 0)->toArray());
        $this->assertSame([], ImmutableList::dropLast(list: $list, count: 4)->toArray());
    }

    public function test_taking_or_dropping_while_elements_pass_splits_the_list_at_the_first_that_does_not(): void
    {
        $small = static fn (int $n): bool => $n < 3;

        $this->assertSame([1, 2], ImmutableList::takeWhile($this->list([1, 2, 3, 1]), $small)->toArray());
        $this->assertSame([3, 1], ImmutableList::dropWhile($this->list([1, 2, 3, 1]), $small)->toArray());
        $this->assertSame([], ImmutableList::takeWhile($this->list([3, 1]), $small)->toArray());
        $this->assertSame([3, 1], ImmutableList::dropWhile($this->list([3, 1]), $small)->toArray());
        $this->assertSame([1, 2], ImmutableList::takeWhile($this->list([1, 2]), $small)->toArray());
        $this->assertSame([], ImmutableList::dropWhile($this->list([1, 2]), $small)->toArray());
    }

    public function test_taking_or_dropping_passes_the_function_the_element_and_nothing_else(): void
    {
        $this->assertSame(['a'], ImmutableList::takeWhile($this->list(['a', '']), $this->hasText(...))->toArray());
        $this->assertSame([''], ImmutableList::dropWhile($this->list(['a', '']), $this->hasText(...))->toArray());
    }

    public function test_a_list_of_lists_flattened_joins_them_one_level_deep(): void
    {
        $this->assertSame([2, 1, 3], ImmutableList::flatten($this->list([$this->list([2, 1]), $this->list(items: []), $this->list([3])]))->toArray());
        EqualityAssertion::assertEqual(
            $this->list([$this->list([1])]),
            ImmutableList::flatten($this->list([$this->list([$this->list([1])])])),
        );
    }

    public function test_a_list_mapped_without_nulls_holds_every_other_result_in_order(): void
    {
        $this->assertSame(
            [0, false, ''],
            ImmutableList::mapNotNull($this->list(['zero', 'none', 'no', 'empty']), static fn (string $text): int|bool|string|null => match ($text) {
                'zero' => 0,
                'no' => false,
                'empty' => '',
                default => null,
            })->toArray(),
        );
    }

    public function test_a_list_mapped_without_nulls_narrows_a_sealed_union_to_one_variant(): void
    {
        $shapes = $this->list([Circle::of(size: 1), Square::of(size: 2), Circle::of(size: 3)]);

        $circles = ImmutableList::mapNotNull($shapes, static fn (Shape $shape): ?Circle => $shape instanceof Circle ? $shape : null);

        $this->assertSame([1, 3], $this->sizesOfCircles($circles)->toArray());
    }

    public function test_a_list_sorted_descending_has_the_greatest_key_first_and_equals_in_the_order_they_had(): void
    {
        $this->assertSame(['ddd', 'cc', 'b', 'a'], ImmutableList::sortByDescending($this->list(['b', 'cc', 'a', 'ddd']), static fn (string $text): int => strlen($text))->toArray());
    }

    public function test_strings_joined_have_the_separator_between_each_two(): void
    {
        $this->assertSame('b, a', ImmutableList::join($this->list(['b', 'a']), ', '));
        $this->assertSame('b', ImmutableList::join($this->list(['b']), ', '));
        $this->assertSame('', ImmutableList::join(ImmutableList::empty(), ', '));
    }

    public function test_a_running_fold_holds_the_seed_and_then_what_is_built_after_each_element(): void
    {
        $add = static fn (int $total, int $n): int => $total + $n;

        $this->assertSame([10, 11, 13, 16], ImmutableList::runningFold(list: $this->list([1, 2, 3]), seed: 10, step: $add)->toArray());
        $this->assertSame([10], ImmutableList::runningFold(list: $this->list(items: []), seed: 10, step: $add)->toArray());
    }

    public function test_a_fold_by_a_function_that_can_fail_is_what_is_built_or_the_first_failure(): void
    {
        $add = static fn (string $built, int $n): Success|Failure => match (true) {
            $n < 10 => Success::of($built . $n),
            $n < 20 => Failure::of(KeyError::NotANumber),
            default => Failure::of(KeyError::NotAValue),
        };

        EqualityAssertion::assertEqual(Success::of('-12'), ImmutableList::foldOrFail($this->list([1, 2]), '-', $add));
        EqualityAssertion::assertEqual(Success::of('-'), ImmutableList::foldOrFail($this->list(items: []), '-', $add));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), ImmutableList::foldOrFail($this->list([1, 11, 21]), '-', $add));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), ImmutableList::foldOrFail($this->list([21, 11]), '-', $add));
    }

    /**
     * @template T
     *
     * @param  list<T>  $items
     * @return ImmutableList<T>
     */
    private function list(array $items): ImmutableList
    {
        return ImmutableList::fromArray($items);
    }

    /**
     * Takes a list of one variant of a sealed union.
     *
     * @param  ImmutableList<Circle>  $circles
     * @return ImmutableList<int>
     */
    private function sizesOfCircles(ImmutableList $circles): ImmutableList
    {
        return ImmutableList::map($circles, static fn (Circle $circle): int => $circle->size);
    }

    private function hasText(string $text, int ...$more): bool
    {
        return $text !== '' && $more === [];
    }

    /**
     * The value the result holds, failing the test when it holds none.
     *
     * @template T of Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null
     *
     * @param  Success<T>|Failure<ResultErrorInterface>  $result
     * @return T
     */
    private function succeeded(Success|Failure $result): Value|UnitEnum|array|string|int|float|bool|null
    {
        if (! $result instanceof Success) {
            $this->fail('Expected a success.');
        }

        return $result->value;
    }
}
