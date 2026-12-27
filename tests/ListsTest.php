<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableListElement;
use IanFlanagan\PhpValueCollections\ImmutableListError;
use IanFlanagan\PhpValueCollections\ImmutableListPair;
use IanFlanagan\PhpValueCollections\ImmutableMapError;
use IanFlanagan\PhpValueCollections\Lists;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Reading;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Sku;
use IanFlanagan\PhpValueEquality\KeyError;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;
use UnitEnum;

final class ListsTest extends TestCase
{
    public function test_a_list_mapped_holds_each_result_in_order(): void
    {
        $this->assertSame(['n2', 'n1', 'n2'], Lists::map([2, 1, 2], static fn (int $n): string => 'n' . $n));
    }

    public function test_a_list_flat_mapped_joins_the_lists_its_elements_give(): void
    {
        $this->assertSame([1, 10, 2, 20], Lists::flatMap([1, 2], static fn (int $n): array => [$n, $n * 10]));
        $this->assertSame([], Lists::flatMap(list: [], transform: static fn (int $n): array => [$n]));
    }

    public function test_a_list_filtered_is_a_list_of_the_elements_that_pass(): void
    {
        $this->assertSame([5, 4], Lists::filter([5, 1, 4], static fn (int $n): bool => $n > 1));
        $this->assertSame([4], Lists::filter([1, 4], static fn (int $n): bool => $n > 1));
    }

    public function test_a_list_partitioned_gives_the_elements_that_pass_and_the_rest_each_a_list(): void
    {
        $partition = Lists::partition([1, 5, 2, 4], static fn (int $n): bool => $n > 2);

        $this->assertSame([5, 4], $partition->passing);
        $this->assertSame([1, 2], $partition->rest);
    }

    public function test_some_or_every_element_passes(): void
    {
        $this->assertTrue(Lists::some($this->numbers(1, 5), static fn (int $n): bool => $n > 4));
        $this->assertFalse(Lists::some($this->numbers(1, 5), static fn (int $n): bool => $n > 5));
        $this->assertFalse(Lists::some(list: [], passes: static fn (): bool => true));
        $this->assertTrue(Lists::every($this->numbers(1, 5), static fn (int $n): bool => $n > 0));
        $this->assertFalse(Lists::every($this->numbers(1, 5), static fn (int $n): bool => $n > 1));
        $this->assertTrue(Lists::every(list: [], passes: static fn (): bool => false));
    }

    public function test_the_first_element_that_passes_is_found(): void
    {
        $this->assertSame(5, Lists::find([1, 5, 7], static fn (int $n): bool => $n > 4));
        $this->assertNull(Lists::find($this->numbers(1), static fn (int $n): bool => $n > 4));
    }

    public function test_an_operation_passes_a_function_the_element_and_nothing_else(): void
    {
        $this->assertTrue(Lists::some(['a'], $this->hasText(...)));
        $this->assertTrue(Lists::every(['a'], $this->hasText(...)));
        $this->assertSame('a', Lists::find(['', 'a'], $this->hasText(...)));
    }

    public function test_the_elements_that_pass_are_counted(): void
    {
        $this->assertSame(2, Lists::countWhere([1, 2, 3], static fn (int $n): bool => $n > 1));
    }

    public function test_the_sum_of_a_list_is_the_total_of_its_elements(): void
    {
        $this->assertSame(7, Lists::sum([1, 3, 3]));
        $this->assertSame(0, Lists::sum(list: []));
    }

    public function test_a_list_grouped_is_a_map_from_each_key_to_the_list_of_its_elements(): void
    {
        $groups = $this->succeeded(Lists::groupBy([3, 4, 5, 3], static fn (int $n): string => $n % 2 === 0 ? 'even' : 'odd'));

        $this->assertSame(['odd', 'even'], $groups->keys());
        $this->assertSame([[3, 5, 3], [4]], $groups->values());
    }

    public function test_a_list_indexed_is_a_map_from_each_key_to_its_element(): void
    {
        $byText = $this->succeeded(Lists::indexBy([1, 2], static fn (int $n): Sku => Sku::of('n' . $n)));

        EqualityAssertion::assertEqual([Sku::of('n1'), Sku::of('n2')], $byText->keys());
        $this->assertSame([1, 2], $byText->values());
        EqualityAssertion::assertEqual(
            Failure::of(ImmutableMapError::DuplicateKey),
            Lists::indexBy([1, 2], static fn (int $n): string => 'same'),
        );
    }

    public function test_a_list_unique_by_a_key_keeps_the_first_element_with_each(): void
    {
        $this->assertSame(['b1', 'a1'], $this->succeeded(Lists::uniqueBy(['b1', 'a1', 'b2'], static fn (string $text): Sku => Sku::of($text[0]))));
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotANumber),
            Lists::uniqueBy([1], static fn (int $n): Reading => Reading::of(NAN)),
        );
    }

    public function test_the_element_with_the_least_or_greatest_key_is_the_first_of_equals(): void
    {
        $length = static fn (string $text): int => strlen($text);

        $this->assertSame('a', Lists::minBy(['ccc', 'a', 'b', 'ddd'], $length));
        $this->assertSame('ccc', Lists::maxBy(['a', 'ccc', 'b', 'ddd'], $length));
        $this->assertNull(Lists::minBy($this->texts(), $length));
        $this->assertNull(Lists::maxBy($this->texts(), $length));
    }

    public function test_a_list_sorted_is_in_order_of_the_key_with_equals_in_the_order_they_had(): void
    {
        $this->assertSame(['b', 'a', 'cc', 'ddd'], Lists::sortBy(['ddd', 'b', 'cc', 'a'], static fn (string $text): int => strlen($text)));
    }

    public function test_keys_that_are_strings_are_ordered_by_their_bytes_even_when_they_read_as_numbers(): void
    {
        $this->assertSame(['10', '1e1', '9'], Lists::sortBy(['9', '1e1', '10'], static fn (string $text): string => $text));
        $this->assertSame('10', Lists::minBy(['9', '10'], static fn (string $text): string => $text));
    }

    public function test_keys_that_are_integers_come_before_keys_that_are_strings(): void
    {
        $this->assertSame([5, 10, '1', 'a'], Lists::sortBy(['a', 10, '1', 5], static fn (int|string $key): int|string => $key));
    }

    public function test_a_list_chunked_is_lists_of_the_length_the_last_shorter(): void
    {
        $this->assertSame([[1, 2], [3]], Lists::chunk(list: [1, 2, 3], length: 2));
        $this->assertSame([], Lists::chunk(list: [], length: 2));
    }

    public function test_the_pairs_of_a_list_are_each_element_with_the_next(): void
    {
        EqualityAssertion::assertEqual([ImmutableListPair::of(left: 1, right: 2), ImmutableListPair::of(left: 2, right: 3)], Lists::pairs([1, 2, 3]));
        $this->assertSame([], Lists::pairs([1]));
        $this->assertSame([], Lists::pairs(list: []));
    }

    public function test_two_lists_zipped_pair_their_elements_by_position(): void
    {
        EqualityAssertion::assertEqual(
            Success::of([ImmutableListPair::of(left: 1, right: 'a'), ImmutableListPair::of(left: 2, right: 'b')]),
            Lists::zip([1, 2], ['a', 'b']),
        );
        EqualityAssertion::assertEqual(Success::of(value: []), Lists::zip(left: [], right: []));
        EqualityAssertion::assertEqual(Failure::of(ImmutableListError::DifferentLengths), Lists::zip([1, 2], ['a']));
        EqualityAssertion::assertEqual(Failure::of(ImmutableListError::DifferentLengths), Lists::zip([1], ['a', 'b']));
    }

    public function test_a_list_indexed_by_position_gives_each_element_with_its_position(): void
    {
        EqualityAssertion::assertEqual(
            [ImmutableListElement::of(position: 0, element: 'a'), ImmutableListElement::of(position: 1, element: 'b')],
            Lists::indexed(['a', 'b']),
        );
    }

    public function test_a_list_mapped_by_a_function_that_can_fail_is_the_list_or_the_first_failure(): void
    {
        $under = static fn (int $n): Success|Failure => match (true) {
            $n < 10 => Success::of('n' . $n),
            $n < 20 => Failure::of(KeyError::NotANumber),
            default => Failure::of(KeyError::NotAValue),
        };

        EqualityAssertion::assertEqual(Success::of(['n1', 'n2']), Lists::mapOrFail([1, 2], $under));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), Lists::mapOrFail([1, 11, 21], $under));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), Lists::mapOrFail([21, 11], $under));
    }

    public function test_a_fold_applies_the_function_to_what_is_built_so_far_and_each_element_in_order(): void
    {
        $this->assertSame('-123', Lists::fold([1, 2, 3], '-', static fn (string $built, int $n): string => $built . $n));
        $this->assertSame('-', Lists::fold(list: [], seed: '-', step: static fn (string $built, int $n): string => $built . $n));
    }

    /**
     * The numbers as a list whose type doesn't say which they are.
     *
     * @return list<int>
     */
    private function numbers(int ...$numbers): array
    {
        return array_values($numbers);
    }

    /**
     * The texts as a list whose type doesn't say which they are.
     *
     * @return list<string>
     */
    private function texts(string ...$texts): array
    {
        return array_values($texts);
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
