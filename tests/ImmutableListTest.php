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
        $this->assertSame(
            [3, 1, 3],
            $this->list([3, 1, 3])->items,
        );
        $this->assertSame(
            3,
            $this->list([3, 1, 3])->size(),
        );
        $this->assertSame([], ImmutableList::empty()->items);
        $this->assertSame(0, ImmutableList::empty()->size());
    }

    public function test_two_lists_are_equal_when_they_hold_equal_elements_in_the_same_order(): void
    {
        EqualityAssertion::assertEqual(
            expected: $this->list([Sku::of('A1'), Sku::of('B2')]),
            actual: $this->list([Sku::of('A1'), Sku::of('B2')]),
        );
        $this->assertFalse(Equality::equal(
            a: $this->list([1, 2]),
            b: $this->list([2, 1]),
        ));
        $this->assertFalse(Equality::equal(
            a: $this->list([1, 2]),
            b: $this->list([1]),
        ));
    }

    public function test_the_element_at_a_position_counts_from_0_and_is_null_past_either_end(): void
    {
        $list = $this->list(['a', 'b']);

        $this->assertSame('a', $list->at(0));
        $this->assertSame('b', $list->at(1));
        $this->assertNull($list->at(2));
        $this->assertNull($list->at(-1));
    }

    public function test_a_list_with_an_element_holds_it_last_and_leaves_the_list_as_it_was(): void
    {
        $list = $this->list([1, 2]);

        $this->assertSame(
            [1, 2, 3],
            $list->with(3)->items,
        );
        $this->assertSame(
            [1, 2],
            $list->items,
        );
    }

    public function test_two_lists_concatenated_hold_the_elements_of_the_first_and_then_of_the_second(): void
    {
        $this->assertSame(
            [2, 1, 3, 2],
            $this->list([2, 1])->concat($this->list([3, 2]))->items,
        );
    }

    public function test_a_list_mapped_holds_each_result_in_order(): void
    {
        $this->assertSame(
            ['n2', 'n1', 'n2'],
            $this->list([2, 1, 2])->map(static fn (int $n): string => 'n' . $n)->items,
        );
    }

    public function test_a_list_flat_mapped_joins_the_lists_its_elements_give(): void
    {
        $this->assertSame(
            [1, 10, 2, 20],
            $this->list([1, 2])->flatMap(fn (int $n): ImmutableList => $this->list([$n, $n * 10]))->items,
        );
        $this->assertSame([], $this->list([])->flatMap(fn (int $n): ImmutableList => $this->list([$n]))->items);
    }

    public function test_a_list_filtered_is_a_list_of_the_elements_that_pass(): void
    {
        $this->assertSame(
            [5, 4],
            $this->list([5, 1, 4])->filter(static fn (int $n): bool => $n > 1)->items,
        );
        $this->assertSame(
            [4],
            $this->list([1, 4])->filter(static fn (int $n): bool => $n > 1)->items,
        );
    }

    public function test_a_list_partitioned_gives_the_elements_that_pass_and_the_rest_each_a_list(): void
    {
        $partition = $this->list([1, 5, 2, 4])->partition(static fn (int $n): bool => $n > 2);

        $this->assertSame(
            [5, 4],
            $partition->passing->items,
        );
        $this->assertSame(
            [1, 2],
            $partition->rest->items,
        );
    }

    public function test_some_or_every_element_passes(): void
    {
        $this->assertTrue($this->list([1, 5])->some(static fn (int $n): bool => $n > 4));
        $this->assertFalse($this->list([1, 5])->some(static fn (int $n): bool => $n > 5));
        $this->assertFalse($this->list([])->some(static fn (): bool => true));
        $this->assertTrue($this->list([1, 5])->every(static fn (int $n): bool => $n > 0));
        $this->assertFalse($this->list([1, 5])->every(static fn (int $n): bool => $n > 1));
        $this->assertTrue($this->list([])->every(static fn (): bool => false));
    }

    public function test_the_first_element_that_passes_is_found(): void
    {
        $this->assertSame(
            5,
            $this->list([1, 5, 7])->find(static fn (int $n): bool => $n > 4),
        );
        $this->assertNull($this->list([1])->find(static fn (int $n): bool => $n > 4));
    }

    public function test_an_operation_passes_a_function_the_element_and_nothing_else(): void
    {
        $this->assertTrue($this->list(['a'])->some($this->hasText(...)));
        $this->assertTrue($this->list(['a'])->every($this->hasText(...)));
        $this->assertSame(
            'a',
            $this->list(['', 'a'])->find($this->hasText(...)),
        );
    }

    public function test_the_elements_that_pass_are_counted(): void
    {
        $this->assertSame(
            2,
            $this->list([1, 2, 3])->countWhere(static fn (int $n): bool => $n > 1),
        );
    }

    public function test_the_sum_of_a_list_is_the_total_of_its_elements(): void
    {
        EqualityAssertion::assertEqual(
            expected: Success::of(7),
            actual: ImmutableList::sum($this->list([1, 3, 3])),
        );
        EqualityAssertion::assertEqual(Success::of(0), ImmutableList::sum($this->list([])));
    }

    public function test_a_sum_is_exact_up_to_either_end_of_the_range_of_an_integer(): void
    {
        EqualityAssertion::assertEqual(
            expected: Success::of(PHP_INT_MAX),
            actual: ImmutableList::sum($this->list([PHP_INT_MAX - 1, 1])),
        );
        EqualityAssertion::assertEqual(
            expected: Success::of(PHP_INT_MIN),
            actual: ImmutableList::sum($this->list([PHP_INT_MIN + 1, -1])),
        );
        EqualityAssertion::assertEqual(
            expected: Success::of(4294967296),
            actual: ImmutableList::sum($this->list([4294967295, 1])),
        );
        EqualityAssertion::assertEqual(
            expected: Success::of(-4294967297),
            actual: ImmutableList::sum($this->list([-4294967296, -1])),
        );
    }

    public function test_a_total_outside_the_range_of_an_integer_is_a_failure(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(SumError::OutOfRange),
            actual: ImmutableList::sum($this->list([PHP_INT_MAX, 1])),
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(SumError::OutOfRange),
            actual: ImmutableList::sum($this->list([PHP_INT_MIN, -1])),
        );
    }

    public function test_the_order_of_the_elements_never_changes_whether_a_total_fits(): void
    {
        EqualityAssertion::assertEqual(
            expected: Success::of(PHP_INT_MAX),
            actual: ImmutableList::sum($this->list([PHP_INT_MAX, 1, -1])),
        );
        EqualityAssertion::assertEqual(
            expected: Success::of(PHP_INT_MAX),
            actual: ImmutableList::sum($this->list([-1, 1, PHP_INT_MAX])),
        );
        EqualityAssertion::assertEqual(
            expected: Success::of(-1),
            actual: ImmutableList::sum($this->list([PHP_INT_MIN, PHP_INT_MAX])),
        );
    }

    public function test_a_list_unique_by_a_key_keeps_the_first_element_with_each(): void
    {
        $this->assertSame(
            ['b1', 'a1'],
            $this->succeeded($this->list(['b1', 'a1', 'b2'])->uniqueBy(
                static fn (string $text): Sku => Sku::of($text[0]),
            ))->items,
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: $this->list([1])->uniqueBy(static fn (int $n): Reading => Reading::of(NAN)),
        );
    }

    public function test_the_element_with_the_least_or_greatest_key_is_the_first_of_equals(): void
    {
        $length = static fn (string $text): int => strlen($text);
        $none = $this->list(['a'])->filter(static fn (string $text): bool => $text === '');

        $this->assertSame(
            'a',
            $this->list(['ccc', 'a', 'b', 'ddd'])->minBy($length),
        );
        $this->assertSame(
            'ccc',
            $this->list(['a', 'ccc', 'b', 'ddd'])->maxBy($length),
        );
        $this->assertNull($none->minBy($length));
        $this->assertNull($none->maxBy($length));
    }

    public function test_a_list_sorted_is_in_order_of_the_key_with_equals_in_the_order_they_had(): void
    {
        $this->assertSame(
            ['b', 'a', 'cc', 'ddd'],
            $this->list(['ddd', 'b', 'cc', 'a'])->sortBy(static fn (string $text): int => strlen($text))->items,
        );
    }

    public function test_keys_that_are_strings_are_ordered_by_their_bytes_even_when_they_read_as_numbers(): void
    {
        $this->assertSame(
            ['10', '1e1', '9'],
            $this->list(['9', '1e1', '10'])->sortBy(static fn (string $text): string => $text)->items,
        );
        $this->assertSame(
            '10',
            $this->list(['9', '10'])->minBy(static fn (string $text): string => $text),
        );
    }

    public function test_keys_that_are_integers_come_before_keys_that_are_strings(): void
    {
        $this->assertSame(
            [5, 10, '1', 'a'],
            $this->list(['a', 10, '1', 5])->sortBy(static fn (int|string $key): int|string => $key)->items,
        );
    }

    public function test_a_list_chunked_is_lists_of_the_length_the_last_shorter(): void
    {
        EqualityAssertion::assertEqual(
            expected: $this->list([$this->list([1, 2]), $this->list([3])]),
            actual: $this->list([1, 2, 3])->chunk(2),
        );
        EqualityAssertion::assertEqual(ImmutableList::empty(), $this->list([])->chunk(2));
    }

    public function test_the_pairs_of_a_list_are_each_element_with_the_next(): void
    {
        EqualityAssertion::assertEqual(
            expected: $this->list([ImmutableListPair::of(left: 1, right: 2), ImmutableListPair::of(left: 2, right: 3)]),
            actual: $this->list([1, 2, 3])->pairs(),
        );
        EqualityAssertion::assertEqual(ImmutableList::empty(), $this->list([1])->pairs());
        EqualityAssertion::assertEqual(ImmutableList::empty(), $this->list([])->pairs());
    }

    public function test_two_lists_zipped_pair_their_elements_by_position(): void
    {
        EqualityAssertion::assertEqual(
            expected: Success::of($this->list(
                [ImmutableListPair::of(left: 1, right: 'a'), ImmutableListPair::of(left: 2, right: 'b')],
            )),
            actual: $this->list([1, 2])->zip($this->list(['a', 'b'])),
        );
        EqualityAssertion::assertEqual(Success::of($this->list([])), $this->list([])->zip($this->list([])));
        EqualityAssertion::assertEqual(
            expected: Failure::of(ImmutableListError::DifferentLengths),
            actual: $this->list([1, 2])->zip($this->list(['a'])),
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(ImmutableListError::DifferentLengths),
            actual: $this->list([1])->zip($this->list(['a', 'b'])),
        );
    }

    public function test_a_list_indexed_by_position_gives_each_element_with_its_position(): void
    {
        EqualityAssertion::assertEqual(
            expected: $this->list(
                [ImmutableListElement::of(position: 0, element: 'a'), ImmutableListElement::of(
                    position: 1,
                    element: 'b',
                )],
            ),
            actual: $this->list(['a', 'b'])->indexed(),
        );
    }

    public function test_a_list_mapped_by_a_function_that_can_fail_is_the_list_or_the_first_failure(): void
    {
        $under = static fn (int $n): Success|Failure => match (true) {
            $n < 10 => Success::of('n' . $n),
            $n < 20 => Failure::of(KeyError::NotANumber),
            default => Failure::of(KeyError::NotAValue),
        };

        EqualityAssertion::assertEqual(
            expected: Success::of($this->list(['n1', 'n2'])),
            actual: $this->list([1, 2])->mapOrFail($under),
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: $this->list([1, 11, 21])->mapOrFail($under),
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotAValue),
            actual: $this->list([21, 11])->mapOrFail($under),
        );
    }

    public function test_a_fold_applies_the_function_to_what_is_built_so_far_and_each_element_in_order(): void
    {
        $this->assertSame(
            '-123',
            $this->list([1, 2, 3])->fold(
                seed: '-',
                step: static fn (string $built, int $n): string => $built . $n,
            ),
        );
        $this->assertSame(
            '-',
            $this->list([])->fold(
                seed: '-',
                step: static fn (string $built, int $n): string => $built . $n,
            ),
        );
    }

    public function test_a_list_is_empty_when_it_holds_no_element(): void
    {
        $this->assertTrue(ImmutableList::empty()->isEmpty());
        $this->assertFalse($this->list([null])->isEmpty());
    }

    public function test_the_first_and_the_last_element_are_null_for_an_empty_list(): void
    {
        $this->assertSame(
            'a',
            $this->list(['a', 'b', 'c'])->first(),
        );
        $this->assertSame(
            'c',
            $this->list(['a', 'b', 'c'])->last(),
        );

        $none = $this->list(['a'])->filter(static fn (string $text): bool => $text === '');
        $this->assertNull($none->first());
        $this->assertNull($none->last());
    }

    public function test_a_generated_list_holds_what_the_function_gives_for_each_position_from_0(): void
    {
        $this->assertSame(
            [0, 10, 20],
            ImmutableList::generate(count: 3, make: static fn (int $position): int => $position * 10)->items,
        );
        $this->assertSame(
            [],
            ImmutableList::generate(count: 0, make: static fn (int $position): int => $position)->items,
        );
    }

    public function test_a_list_reversed_holds_its_elements_from_last_to_first(): void
    {
        $this->assertSame(
            [3, 1, 2],
            $this->list([2, 1, 3])->reverse()->items,
        );
        $this->assertSame([], $this->list([])->reverse()->items);
    }

    public function test_taking_elements_from_either_end_gives_as_many_as_there_are_up_to_the_count(): void
    {
        $list = $this->list([1, 2, 3]);

        $this->assertSame(
            [1, 2],
            $list->take(2)->items,
        );
        $this->assertSame([], $list->take(0)->items);
        $this->assertSame(
            [1, 2, 3],
            $list->take(4)->items,
        );
        $this->assertSame(
            [2, 3],
            $list->takeLast(2)->items,
        );
        $this->assertSame([], $list->takeLast(0)->items);
        $this->assertSame(
            [1, 2, 3],
            $list->takeLast(4)->items,
        );
    }

    public function test_dropping_elements_from_either_end_leaves_the_rest(): void
    {
        $list = $this->list([1, 2, 3]);

        $this->assertSame([3], $list->drop(2)->items);
        $this->assertSame(
            [1, 2, 3],
            $list->drop(0)->items,
        );
        $this->assertSame([], $list->drop(4)->items);
        $this->assertSame([1], $list->dropLast(2)->items);
        $this->assertSame(
            [1, 2, 3],
            $list->dropLast(0)->items,
        );
        $this->assertSame([], $list->dropLast(4)->items);
    }

    public function test_taking_or_dropping_while_elements_pass_splits_the_list_at_the_first_that_does_not(): void
    {
        $small = static fn (int $n): bool => $n < 3;

        $this->assertSame(
            [1, 2],
            $this->list([1, 2, 3, 1])->takeWhile($small)->items,
        );
        $this->assertSame(
            [3, 1],
            $this->list([1, 2, 3, 1])->dropWhile($small)->items,
        );
        $this->assertSame(
            [],
            $this->list([3, 1])->takeWhile($small)->items,
        );
        $this->assertSame(
            [3, 1],
            $this->list([3, 1])->dropWhile($small)->items,
        );
        $this->assertSame(
            [1, 2],
            $this->list([1, 2])->takeWhile($small)->items,
        );
        $this->assertSame(
            [],
            $this->list([1, 2])->dropWhile($small)->items,
        );
    }

    public function test_taking_or_dropping_passes_the_function_the_element_and_nothing_else(): void
    {
        $this->assertSame(
            ['a'],
            $this->list(['a', ''])->takeWhile($this->hasText(...))->items,
        );
        $this->assertSame(
            [''],
            $this->list(['a', ''])->dropWhile($this->hasText(...))->items,
        );
    }

    public function test_a_list_of_lists_flattened_joins_them_one_level_deep(): void
    {
        $this->assertSame(
            [2, 1, 3],
            ImmutableList::flatten($this->list([$this->list([2, 1]), $this->list([]), $this->list([3])]))->items,
        );
        EqualityAssertion::assertEqual(
            expected: $this->list([$this->list([1])]),
            actual: ImmutableList::flatten($this->list([$this->list([$this->list([1])])])),
        );
    }

    public function test_a_list_mapped_without_nulls_holds_every_other_result_in_order(): void
    {
        $this->assertSame(
            [0, false, ''],
            $this->list(['zero', 'none', 'no', 'empty'])->mapNotNull(static fn (string $text): int|bool|string|null => match ($text) {
                'zero' => 0,
                'no' => false,
                'empty' => '',
                default => null,
            })->items,
        );
    }

    public function test_a_list_mapped_without_nulls_narrows_a_sealed_union_to_one_variant(): void
    {
        $shapes = $this->list([Circle::of(1), Square::of(2), Circle::of(3)]);

        $circles = $shapes->mapNotNull(static fn (Shape $shape): ?Circle => $shape instanceof Circle ? $shape : null);

        $this->assertSame(
            [1, 3],
            $this->sizesOfCircles($circles)->items,
        );
    }

    public function test_a_list_sorted_descending_has_the_greatest_key_first_and_equals_in_the_order_they_had(): void
    {
        $this->assertSame(
            ['ddd', 'cc', 'b', 'a'],
            $this->list(['b', 'cc', 'a', 'ddd'])->sortByDescending(static fn (string $text): int => strlen($text))->items,
        );
    }

    public function test_strings_joined_have_the_separator_between_each_two(): void
    {
        $this->assertSame(
            'b, a',
            ImmutableList::join(
                list: $this->list(['b', 'a']),
                separator: ', ',
            ),
        );
        $this->assertSame(
            'b',
            ImmutableList::join($this->list(['b']), ', '),
        );
        $this->assertSame(
            '',
            ImmutableList::join(ImmutableList::empty(), ', '),
        );
    }

    public function test_a_running_fold_holds_the_seed_and_then_what_is_built_after_each_element(): void
    {
        $add = static fn (int $total, int $n): int => $total + $n;

        $this->assertSame(
            [10, 11, 13, 16],
            $this->list([1, 2, 3])->runningFold(seed: 10, step: $add)->items,
        );
        $this->assertSame(
            [10],
            $this->list([])->runningFold(seed: 10, step: $add)->items,
        );
    }

    public function test_a_fold_by_a_function_that_can_fail_is_what_is_built_or_the_first_failure(): void
    {
        $add = static fn (string $built, int $n): Success|Failure => match (true) {
            $n < 10 => Success::of($built . $n),
            $n < 20 => Failure::of(KeyError::NotANumber),
            default => Failure::of(KeyError::NotAValue),
        };

        EqualityAssertion::assertEqual(
            expected: Success::of('-12'),
            actual: $this->list([1, 2])->foldOrFail('-', $add),
        );
        EqualityAssertion::assertEqual(
            expected: Success::of('-'),
            actual: $this->list([])->foldOrFail('-', $add),
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: $this->list([1, 11, 21])->foldOrFail('-', $add),
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotAValue),
            actual: $this->list([21, 11])->foldOrFail('-', $add),
        );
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
        return $circles->map(static fn (Circle $circle): int => $circle->size);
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
