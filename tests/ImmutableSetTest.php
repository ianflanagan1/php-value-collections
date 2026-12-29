<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use DateTimeImmutable;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableBag;
use IanFlanagan\PhpValueCollections\ImmutableList;
use IanFlanagan\PhpValueCollections\ImmutableMap;
use IanFlanagan\PhpValueCollections\ImmutableSet;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Box;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Circle;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Currency;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Money;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Price;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Reading;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Shape;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Sku;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Square;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Unit;
use IanFlanagan\PhpValueEquality\Equality;
use IanFlanagan\PhpValueEquality\KeyError;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;
use UnitEnum;

final class ImmutableSetTest extends TestCase
{
    public function test_an_empty_set_holds_nothing(): void
    {
        $this->assertSame(0, ImmutableSet::empty()->size());
        $this->assertSame([], ImmutableSet::empty()->toList()->items);
        $this->assertFalse(ImmutableSet::empty()->has('a'));
    }

    public function test_a_set_from_an_empty_list_equals_the_empty_set(): void
    {
        EqualityAssertion::assertEqual(ImmutableSet::empty(), $this->set([]));
    }

    public function test_a_set_from_a_list_holds_each_element(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $this->assertSame(2, $set->size());
        $this->assertTrue($set->has(Sku::of('A1')));
        $this->assertTrue($set->has(Sku::of('B2')));
    }

    public function test_a_set_has_a_member_equal_to_the_one_asked_for_whichever_instance_it_is(): void
    {
        $held = Money::of(minorUnits: 500, currency: Currency::Eur);
        $set = $this->set([$held]);

        $this->assertTrue($set->has($held));
        $this->assertTrue($set->has(Money::of(minorUnits: 500, currency: Currency::Eur)));
    }

    public function test_a_set_does_not_have_a_value_that_differs_from_each_member(): void
    {
        $set = $this->set([Money::of(minorUnits: 500, currency: Currency::Eur)]);

        $this->assertFalse($set->has(Money::of(minorUnits: 501, currency: Currency::Eur)));
        $this->assertFalse($set->has(Money::of(minorUnits: 500, currency: Currency::Usd)));
        $this->assertFalse($set->has(Price::of(minorUnits: 500, currency: Currency::Eur)));
        $this->assertFalse($set->has(500));
    }

    public function test_a_set_tells_a_string_of_digits_from_the_integer_and_from_another_spelling_of_the_number(): void
    {
        $set = $this->set(['42', '007']);

        $this->assertTrue($set->has('42'));
        $this->assertTrue($set->has('007'));
        $this->assertFalse($set->has(42));
        $this->assertFalse($set->has('7'));
        $this->assertFalse($set->has('042'));
        $this->assertSame(
            ['42', '007'],
            $set->toList()->items,
        );
    }

    public function test_a_set_tells_two_ids_whose_text_reads_as_the_same_number_apart(): void
    {
        $set = $this->set([Sku::of('1e3')]);

        $this->assertTrue($set->has(Sku::of('1e3')));
        $this->assertFalse($set->has(Sku::of('1000')));
    }

    public function test_a_set_holds_enum_cases_strings_and_integers(): void
    {
        $set = $this->set([Currency::Eur, Unit::Each, 'EUR', 7]);

        $this->assertSame(4, $set->size());
        $this->assertTrue($set->has(Currency::Eur));
        $this->assertTrue($set->has(Unit::Each));
        $this->assertTrue($set->has('EUR'));
        $this->assertTrue($set->has(7));
        $this->assertFalse($set->has(Currency::Usd));
        $this->assertFalse($set->has('7'));
    }

    public function test_a_set_from_a_list_keeps_the_first_of_equal_elements(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('A1'), Sku::of('C3'), Sku::of('B2')]);

        $this->assertSame(3, $set->size());
        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('B2'), Sku::of('C3')],
            actual: $set->toList()->items,
        );
    }

    public function test_a_set_lists_its_members_in_the_order_they_were_added(): void
    {
        EqualityAssertion::assertEqual(
            expected: [Sku::of('C3'), Sku::of('A1'), Sku::of('B2')],
            actual: $this->set([Sku::of('C3'), Sku::of('A1'), Sku::of('B2')])->toList()->items,
        );
        $this->assertSame(
            [3, 1, 2],
            $this->set([3, 1, 2])->toList()->items,
        );
    }

    public function test_two_sets_with_the_same_members_are_equal_in_whatever_order_each_was_filled(): void
    {
        EqualityAssertion::assertEqual(
            expected: $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]),
            actual: $this->set([Sku::of('C3'), Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]),
        );
    }

    public function test_two_sets_that_differ_in_one_member_differ(): void
    {
        $this->assertFalse(Equality::equal(
            a: $this->set([Sku::of('A1'), Sku::of('B2')]),
            b: $this->set([Sku::of('A1'), Sku::of('C3')]),
        ));
        $this->assertFalse(Equality::equal(
            a: $this->set([Sku::of('A1'), Sku::of('B2')]),
            b: $this->set([Sku::of('A1')]),
        ));
        $this->assertFalse(Equality::equal(
            a: $this->set([Sku::of('A1')]),
            b: $this->set([Sku::of('A1'), Sku::of('B2')]),
        ));
        $this->assertFalse(Equality::equal($this->set([1]), $this->set(['1'])));
        $this->assertFalse(Equality::equal(
            a: $this->set([Money::of(minorUnits: 500, currency: Currency::Eur)]),
            b: $this->set([Price::of(minorUnits: 500, currency: Currency::Eur)]),
        ));
    }

    public function test_a_set_with_a_new_member_holds_it_after_the_others(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $with = $this->succeeded($set->with(Sku::of('C3')));
        $this->assertTrue($with->has(Sku::of('C3')));
        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('B2'), Sku::of('C3')],
            actual: $with->toList()->items,
        );
    }

    public function test_adding_a_member_leaves_the_set_it_was_added_to_as_it_was(): void
    {
        $set = $this->set([Sku::of('A1')]);

        $with = $this->succeeded($set->with(Sku::of('B2')));

        $this->assertSame(2, $with->size());
        $this->assertFalse($set->has(Sku::of('B2')));
        EqualityAssertion::assertEqual([Sku::of('A1')], $set->toList()->items);
    }

    public function test_a_set_with_a_member_it_already_holds_equals_the_set_and_keeps_the_members_place(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]);

        $with = $this->succeeded($set->with(Sku::of('A1')));
        EqualityAssertion::assertEqual($set, $with);
        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('B2'), Sku::of('C3')],
            actual: $with->toList()->items,
        );
    }

    public function test_the_empty_set_with_a_member_holds_that_member(): void
    {
        $with = $this->succeeded(ImmutableSet::empty()->with(Sku::of('A1')));
        EqualityAssertion::assertEqual($this->set([Sku::of('A1')]), $with);
    }

    public function test_a_set_without_a_member_holds_the_rest_in_their_order(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]);

        $without = $set->without(Sku::of('B2'));

        $this->assertFalse($without->has(Sku::of('B2')));
        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('C3')],
            actual: $without->toList()->items,
        );
    }

    public function test_removing_a_member_leaves_the_set_it_was_removed_from_as_it_was(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $without = $set->without(Sku::of('B2'));

        $this->assertSame(1, $without->size());
        $this->assertTrue($set->has(Sku::of('B2')));
        $this->assertSame(2, $set->size());
    }

    public function test_a_set_without_a_value_it_does_not_hold_equals_the_set(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        EqualityAssertion::assertEqual($set, $set->without(Sku::of('C3')));
        EqualityAssertion::assertEqual(ImmutableSet::empty(), ImmutableSet::empty()->without(Sku::of('C3')));
    }

    public function test_the_union_of_two_sets_holds_the_members_of_the_first_and_then_those_only_the_second_holds(): void
    {
        $union = $this->set([Sku::of('A1'), Sku::of('B2')])->union($this->set(
            [Sku::of('C3'), Sku::of('B2'), Sku::of('D4')],
        ));

        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('B2'), Sku::of('C3'), Sku::of('D4')],
            actual: $union->toList()->items,
        );
    }

    public function test_the_union_of_a_set_and_the_empty_set_equals_the_set(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        EqualityAssertion::assertEqual($set, $set->union(ImmutableSet::empty()));
        EqualityAssertion::assertEqual($set, ImmutableSet::empty()->union($set));
    }

    public function test_the_union_of_sets_of_two_variants_is_a_set_of_their_sealed_union(): void
    {
        $shapes = $this->set([Circle::of(3)])->union($this->set([Square::of(3)]));

        $this->assertSame(2, $this->sizeOfShapes($shapes));
        $this->assertSame(1, $this->sizeOfShapes($this->set([Circle::of(3)])));
        $this->assertSame(0, $this->sizeOfShapes(ImmutableSet::empty()));
    }

    public function test_the_intersection_of_two_sets_holds_the_members_of_the_first_that_the_second_holds_in_the_firsts_order(): void
    {
        $intersection = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')])->intersection($this->set(
            [Sku::of('C3'), Sku::of('D4'), Sku::of('A1')],
        ));

        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('C3')],
            actual: $intersection->toList()->items,
        );
    }

    public function test_the_intersection_of_two_sets_with_no_member_in_common_is_the_empty_set(): void
    {
        EqualityAssertion::assertEqual(
            expected: ImmutableSet::empty(),
            actual: $this->set([Sku::of('A1')])->intersection($this->set([Sku::of('B2')])),
        );
        EqualityAssertion::assertEqual(ImmutableSet::empty(), $this->set([1])->intersection($this->set(['1'])));
    }

    public function test_the_difference_of_two_sets_holds_the_members_of_the_first_that_the_second_does_not_hold(): void
    {
        $difference = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')])->difference($this->set(
            [Sku::of('B2'), Sku::of('D4')],
        ));

        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('C3')],
            actual: $difference->toList()->items,
        );
    }

    public function test_the_difference_of_a_set_and_itself_is_the_empty_set(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        EqualityAssertion::assertEqual(ImmutableSet::empty(), $set->difference($set));
        EqualityAssertion::assertEqual($set, $set->difference(ImmutableSet::empty()));
    }

    public function test_a_set_is_a_value_so_a_set_holds_sets_and_finds_one_whatever_order_it_was_filled_in(): void
    {
        $sets = $this->set([$this->set([1, 2]), $this->set([3])]);

        $this->assertTrue($sets->has($this->set([2, 1])));
        $this->assertFalse($sets->has($this->set([1])));

        $with = $this->succeeded($sets->with($this->set([2, 1])));
        $this->assertSame(2, $with->size());
    }

    public function test_a_set_from_a_bag_holds_each_of_the_bags_members_once_in_the_order_they_were_added(): void
    {
        $bag = $this->succeeded(ImmutableBag::fromList(ImmutableList::fromArray(
            [Sku::of('B2'), Sku::of('A1'), Sku::of('B2'), Sku::of('C3'), Sku::of('A1')],
        )));

        $set = ImmutableSet::fromBag($bag);

        $this->assertSame(3, $set->size());
        EqualityAssertion::assertEqual(
            expected: [Sku::of('B2'), Sku::of('A1'), Sku::of('C3')],
            actual: $set->toList()->items,
        );
    }

    public function test_a_set_from_the_keys_of_a_map_holds_each_in_the_order_they_were_added(): void
    {
        $map = $this->succeeded(ImmutableMap::fromListIndexedBy(
            list: ImmutableList::fromArray(['B2', 'A1']),
            keyOf: static fn (string $text): Sku => Sku::of($text),
        ));

        $keys = ImmutableSet::fromKeys($map);

        EqualityAssertion::assertEqual(
            expected: [Sku::of('B2'), Sku::of('A1')],
            actual: $keys->toList()->items,
        );
        $this->assertTrue($keys->has(Sku::of('A1')));
        EqualityAssertion::assertEqual(ImmutableSet::empty(), ImmutableSet::fromKeys(ImmutableMap::empty()));
    }

    public function test_a_set_from_the_empty_bag_is_the_empty_set(): void
    {
        EqualityAssertion::assertEqual(ImmutableSet::empty(), ImmutableSet::fromBag(ImmutableBag::empty()));
    }

    public function test_a_list_with_a_member_that_holds_an_object_that_is_no_value_makes_no_set(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotAValue),
            actual: ImmutableSet::fromList(ImmutableList::fromArray([Box::of(new DateTimeImmutable('2026-01-01'))])),
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotAValue),
            actual: ImmutableSet::fromList(ImmutableList::fromArray(
                [Sku::of('A1'), Box::of(new DateTimeImmutable('2026-01-01'))],
            )),
        );
    }

    public function test_a_list_with_a_member_that_holds_a_float_that_is_not_a_number_makes_no_set(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: ImmutableSet::fromList(ImmutableList::fromArray([Reading::of(1.5), Reading::of(NAN)])),
        );
    }

    public function test_a_set_does_not_take_a_member_that_has_no_key(): void
    {
        $set = $this->set([Reading::of(1.5)]);

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), $set->with(Reading::of(NAN)));
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotAValue),
            actual: $set->with(Box::of(new DateTimeImmutable('2026-01-01'))),
        );
        $this->assertSame(1, $set->size());
    }

    public function test_a_set_does_not_have_a_value_that_has_no_key_since_it_equals_no_member(): void
    {
        $set = $this->set([Reading::of(1.5)]);

        $this->assertFalse($set->has(Reading::of(NAN)));
        $this->assertFalse($set->has(Box::of(new DateTimeImmutable('2026-01-01'))));
    }

    public function test_a_set_without_a_value_that_has_no_key_equals_the_set(): void
    {
        $set = $this->set([Reading::of(1.5)]);

        EqualityAssertion::assertEqual($set, $set->without(Reading::of(NAN)));
        EqualityAssertion::assertEqual($set, $set->without(Box::of(new DateTimeImmutable('2026-01-01'))));
    }

    public function test_a_set_filtered_holds_the_members_that_pass(): void
    {
        $filtered = $this->set([5, 1, 4, 2])->filter(static fn (int $n): bool => $n > 1);

        $this->assertSame(
            [5, 4, 2],
            $filtered->toList()->items,
        );
        EqualityAssertion::assertEqual(
            expected: ImmutableSet::empty(),
            actual: $this->set([1, 2])->filter(static fn (int $n): bool => $n > 9),
        );
    }

    public function test_a_set_partitioned_gives_the_members_that_pass_and_the_rest(): void
    {
        $partition = $this->set([5, 1, 4, 2])->partition(static fn (int $n): bool => $n > 2);

        $this->assertSame(
            [5, 4],
            $partition->passing->toList()->items,
        );
        $this->assertSame(
            [1, 2],
            $partition->rest->toList()->items,
        );
    }

    public function test_some_member_of_a_set_passes_when_at_least_one_does(): void
    {
        $this->assertTrue($this->set([1, 5])->some(static fn (int $n): bool => $n > 4));
        $this->assertFalse($this->set([1, 5])->some(static fn (int $n): bool => $n > 5));
        $this->assertFalse(ImmutableSet::empty()->some(static fn (): bool => true));
    }

    public function test_every_member_of_a_set_passes_when_none_fails(): void
    {
        $this->assertTrue($this->set([1, 5])->every(static fn (int $n): bool => $n > 0));
        $this->assertFalse($this->set([1, 5])->every(static fn (int $n): bool => $n > 1));
        $this->assertTrue(ImmutableSet::empty()->every(static fn (): bool => false));
    }

    public function test_an_operation_passes_a_function_the_member_of_a_set_and_nothing_else(): void
    {
        $this->assertTrue($this->set(['', 'a'])->some($this->hasText(...)));
        $this->assertTrue($this->set(['b', 'a'])->every($this->hasText(...)));
        $this->assertSame(
            ['a'],
            $this->set(['', 'a'])->filter($this->hasText(...))->toList()->items,
        );
    }

    public function test_a_set_mapped_holds_each_result_once(): void
    {
        $mapped = $this->succeeded($this->set([1, 2, 3])->map(static fn (int $n): string => $n > 1 ? 'many' : 'one'));

        $this->assertSame(
            ['one', 'many'],
            $mapped->toList()->items,
        );
    }

    public function test_a_set_mapped_to_a_value_with_no_key_is_a_failure(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: $this->set([1])->map(static fn (int $n): Reading => Reading::of(NAN)),
        );
    }

    public function test_a_set_flat_mapped_is_the_union_of_the_sets_its_members_give(): void
    {
        $flat = $this->set([1, 2, 3])->flatMap(fn (int $n): ImmutableSet => $this->set([$n, $n + 1]));

        $this->assertSame(
            [1, 2, 3, 4],
            $flat->toList()->items,
        );
    }

    public function test_the_members_of_a_set_that_pass_are_counted(): void
    {
        $this->assertSame(
            2,
            $this->set([1, 2, 3])->countWhere(static fn (int $n): bool => $n > 1),
        );
        $this->assertSame(0, ImmutableSet::empty()->countWhere(static fn (): bool => true));
    }

    public function test_the_sum_of_a_set_is_the_total_of_its_members(): void
    {
        EqualityAssertion::assertEqual(
            expected: Success::of(6),
            actual: ImmutableSet::sum($this->set([1, 2, 3])),
        );
        EqualityAssertion::assertEqual(Success::of(0), ImmutableSet::sum(ImmutableSet::empty()));
    }

    public function test_a_set_grouped_is_a_map_from_each_key_to_the_set_of_its_members(): void
    {
        $groups = $this->succeeded($this->set([3, 4, 5])->groupBy(
            static fn (int $n): Sku => Sku::of($n % 2 === 0 ? 'even' : 'odd'),
        ));

        EqualityAssertion::assertEqual(
            expected: [Sku::of('odd'), Sku::of('even')],
            actual: $groups->keys()->items,
        );
        EqualityAssertion::assertEqual(
            expected: [$this->set([3, 5]), $this->set([4])],
            actual: $groups->values()->items,
        );
    }

    public function test_a_set_grouped_by_a_key_with_no_key_of_its_own_is_a_failure(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: $this->set([1])->groupBy(static fn (int $n): Reading => Reading::of(NAN)),
        );
    }

    public function test_a_set_is_empty_when_it_holds_no_member(): void
    {
        $this->assertTrue(ImmutableSet::empty()->isEmpty());
        $this->assertFalse($this->set([0])->isEmpty());
    }

    public function test_a_set_is_a_subset_of_one_that_holds_all_its_members(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $this->assertTrue($set->isSubsetOf($this->set([Sku::of('C3'), Sku::of('B2'), Sku::of('A1')])));
        $this->assertTrue($set->isSubsetOf($set));
        $this->assertTrue(ImmutableSet::empty()->isSubsetOf($set));
        $this->assertFalse($set->isSubsetOf($this->set([Sku::of('A1'), Sku::of('C3')])));
        $this->assertFalse($set->isSubsetOf(ImmutableSet::empty()));
    }

    public function test_two_sets_are_disjoint_when_no_member_is_in_both(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $this->assertTrue($set->isDisjointFrom($this->set([Sku::of('C3')])));
        $this->assertTrue($set->isDisjointFrom(ImmutableSet::empty()));
        $this->assertFalse($set->isDisjointFrom($this->set([Sku::of('C3'), Sku::of('B2')])));
    }

    private function hasText(string $text, string ...$more): bool
    {
        return $text !== '' && $more === [];
    }

    /**
     * @template T of Value|UnitEnum|string|int
     *
     * @param  list<T>  $members
     * @return ImmutableSet<T>
     */
    private function set(array $members): ImmutableSet
    {
        return $this->succeeded(ImmutableSet::fromList(ImmutableList::fromArray($members)));
    }

    /**
     * Takes a set of a sealed union, which a set of one of its variants is.
     *
     * @param  ImmutableSet<Shape>  $shapes
     */
    private function sizeOfShapes(ImmutableSet $shapes): int
    {
        return $shapes->size();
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
