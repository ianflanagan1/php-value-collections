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
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Appointment;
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
        $this->assertSame([], ImmutableSet::empty()->toList()->toArray());
        $this->assertFalse(ImmutableSet::has(ImmutableSet::empty(), 'a'));
    }

    public function test_a_set_from_an_empty_list_equals_the_empty_set(): void
    {
        EqualityAssertion::assertEqual(ImmutableSet::empty(), $this->set(members: []));
    }

    public function test_a_set_from_a_list_holds_each_element(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $this->assertSame(2, $set->size());
        $this->assertTrue(ImmutableSet::has($set, Sku::of('A1')));
        $this->assertTrue(ImmutableSet::has($set, Sku::of('B2')));
    }

    public function test_a_set_has_a_member_equal_to_the_one_asked_for_whichever_instance_it_is(): void
    {
        $held = Money::of(minorUnits: 500, currency: Currency::Eur);
        $set = $this->set([$held]);

        $this->assertTrue(ImmutableSet::has($set, $held));
        $this->assertTrue(ImmutableSet::has($set, Money::of(minorUnits: 500, currency: Currency::Eur)));
    }

    public function test_a_set_does_not_have_a_value_that_differs_from_each_member(): void
    {
        $set = $this->set([Money::of(minorUnits: 500, currency: Currency::Eur)]);

        $this->assertFalse(ImmutableSet::has($set, Money::of(minorUnits: 501, currency: Currency::Eur)));
        $this->assertFalse(ImmutableSet::has($set, Money::of(minorUnits: 500, currency: Currency::Usd)));
        $this->assertFalse(ImmutableSet::has($set, Price::of(minorUnits: 500, currency: Currency::Eur)));
        $this->assertFalse(ImmutableSet::has(set: $set, member: 500));
    }

    public function test_a_set_tells_a_string_of_digits_from_the_integer_and_from_another_spelling_of_the_number(): void
    {
        $set = $this->set(['42', '007']);

        $this->assertTrue(ImmutableSet::has($set, '42'));
        $this->assertTrue(ImmutableSet::has($set, '007'));
        $this->assertFalse(ImmutableSet::has(set: $set, member: 42));
        $this->assertFalse(ImmutableSet::has($set, '7'));
        $this->assertFalse(ImmutableSet::has($set, '042'));
        $this->assertSame(['42', '007'], $set->toList()->toArray());
    }

    public function test_a_set_tells_two_ids_whose_text_reads_as_the_same_number_apart(): void
    {
        $set = $this->set([Sku::of('1e3')]);

        $this->assertTrue(ImmutableSet::has($set, Sku::of('1e3')));
        $this->assertFalse(ImmutableSet::has($set, Sku::of('1000')));
    }

    public function test_a_set_holds_enum_cases_strings_and_integers(): void
    {
        $set = $this->set([Currency::Eur, Unit::Each, 'EUR', 7]);

        $this->assertSame(4, $set->size());
        $this->assertTrue(ImmutableSet::has($set, Currency::Eur));
        $this->assertTrue(ImmutableSet::has($set, Unit::Each));
        $this->assertTrue(ImmutableSet::has($set, 'EUR'));
        $this->assertTrue(ImmutableSet::has(set: $set, member: 7));
        $this->assertFalse(ImmutableSet::has($set, Currency::Usd));
        $this->assertFalse(ImmutableSet::has($set, '7'));
    }

    public function test_a_set_from_a_list_keeps_the_first_of_equal_elements(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('A1'), Sku::of('C3'), Sku::of('B2')]);

        $this->assertSame(3, $set->size());
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')], $set->toList()->toArray());
    }

    public function test_a_set_lists_its_members_in_the_order_they_were_added(): void
    {
        EqualityAssertion::assertEqual(
            [Sku::of('C3'), Sku::of('A1'), Sku::of('B2')],
            $this->set([Sku::of('C3'), Sku::of('A1'), Sku::of('B2')])->toList()->toArray(),
        );
        $this->assertSame([3, 1, 2], $this->set([3, 1, 2])->toList()->toArray());
    }

    public function test_two_sets_with_the_same_members_are_equal_in_whatever_order_each_was_filled(): void
    {
        EqualityAssertion::assertEqual(
            $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]),
            $this->set([Sku::of('C3'), Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]),
        );
    }

    public function test_two_sets_that_differ_in_one_member_differ(): void
    {
        $this->assertFalse(Equality::equal($this->set([Sku::of('A1'), Sku::of('B2')]), $this->set([Sku::of('A1'), Sku::of('C3')])));
        $this->assertFalse(Equality::equal($this->set([Sku::of('A1'), Sku::of('B2')]), $this->set([Sku::of('A1')])));
        $this->assertFalse(Equality::equal($this->set([Sku::of('A1')]), $this->set([Sku::of('A1'), Sku::of('B2')])));
        $this->assertFalse(Equality::equal($this->set([1]), $this->set(['1'])));
        $this->assertFalse(Equality::equal($this->set([Money::of(minorUnits: 500, currency: Currency::Eur)]), $this->set([Price::of(minorUnits: 500, currency: Currency::Eur)])));
    }

    public function test_a_set_with_a_new_member_holds_it_after_the_others(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $with = $this->succeeded(ImmutableSet::with($set, Sku::of('C3')));
        $this->assertTrue(ImmutableSet::has($with, Sku::of('C3')));
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')], $with->toList()->toArray());
    }

    public function test_adding_a_member_leaves_the_set_it_was_added_to_as_it_was(): void
    {
        $set = $this->set([Sku::of('A1')]);

        $with = $this->succeeded(ImmutableSet::with($set, Sku::of('B2')));
        $this->assertFalse(ImmutableSet::has($set, Sku::of('B2')));
        EqualityAssertion::assertEqual([Sku::of('A1')], $set->toList()->toArray());
    }

    public function test_a_set_with_a_member_it_already_holds_equals_the_set_and_keeps_the_members_place(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]);

        $with = $this->succeeded(ImmutableSet::with($set, Sku::of('A1')));
        EqualityAssertion::assertEqual($set, $with);
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')], $with->toList()->toArray());
    }

    public function test_the_empty_set_with_a_member_holds_that_member(): void
    {
        $with = $this->succeeded(ImmutableSet::with(ImmutableSet::empty(), Sku::of('A1')));
        EqualityAssertion::assertEqual($this->set([Sku::of('A1')]), $with);
    }

    public function test_a_set_without_a_member_holds_the_rest_in_their_order(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]);

        $without = ImmutableSet::without($set, Sku::of('B2'));

        $this->assertFalse(ImmutableSet::has($without, Sku::of('B2')));
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('C3')], $without->toList()->toArray());
    }

    public function test_removing_a_member_leaves_the_set_it_was_removed_from_as_it_was(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $without = ImmutableSet::without($set, Sku::of('B2'));

        $this->assertSame(1, $without->size());
        $this->assertTrue(ImmutableSet::has($set, Sku::of('B2')));
        $this->assertSame(2, $set->size());
    }

    public function test_a_set_without_a_value_it_does_not_hold_equals_the_set(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        EqualityAssertion::assertEqual($set, ImmutableSet::without($set, Sku::of('C3')));
        EqualityAssertion::assertEqual(ImmutableSet::empty(), ImmutableSet::without(ImmutableSet::empty(), Sku::of('C3')));
    }

    public function test_the_union_of_two_sets_holds_the_members_of_the_first_and_then_those_only_the_second_holds(): void
    {
        $union = ImmutableSet::union($this->set([Sku::of('A1'), Sku::of('B2')]), $this->set([Sku::of('C3'), Sku::of('B2'), Sku::of('D4')]));

        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3'), Sku::of('D4')], $union->toList()->toArray());
    }

    public function test_the_union_of_a_set_and_the_empty_set_equals_the_set(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        EqualityAssertion::assertEqual($set, ImmutableSet::union($set, ImmutableSet::empty()));
        EqualityAssertion::assertEqual($set, ImmutableSet::union(ImmutableSet::empty(), $set));
    }

    public function test_the_union_of_sets_of_two_variants_is_a_set_of_their_sealed_union(): void
    {
        $shapes = ImmutableSet::union($this->set([Circle::of(size: 3)]), $this->set([Square::of(size: 3)]));

        $this->assertSame(2, $this->sizeOfShapes($shapes));
        $this->assertSame(1, $this->sizeOfShapes($this->set([Circle::of(size: 3)])));
        $this->assertSame(0, $this->sizeOfShapes(ImmutableSet::empty()));
    }

    public function test_the_intersection_of_two_sets_holds_the_members_of_the_first_that_the_second_holds_in_the_firsts_order(): void
    {
        $intersection = ImmutableSet::intersection($this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]), $this->set([Sku::of('C3'), Sku::of('D4'), Sku::of('A1')]));

        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('C3')], $intersection->toList()->toArray());
    }

    public function test_the_intersection_of_two_sets_with_no_member_in_common_is_the_empty_set(): void
    {
        EqualityAssertion::assertEqual(ImmutableSet::empty(), ImmutableSet::intersection($this->set([Sku::of('A1')]), $this->set([Sku::of('B2')])));
        EqualityAssertion::assertEqual(ImmutableSet::empty(), ImmutableSet::intersection($this->set([1]), $this->set(['1'])));
    }

    public function test_the_difference_of_two_sets_holds_the_members_of_the_first_that_the_second_does_not_hold(): void
    {
        $difference = ImmutableSet::difference($this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]), $this->set([Sku::of('B2'), Sku::of('D4')]));

        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('C3')], $difference->toList()->toArray());
    }

    public function test_the_difference_of_a_set_and_itself_is_the_empty_set(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        EqualityAssertion::assertEqual(ImmutableSet::empty(), ImmutableSet::difference($set, $set));
        EqualityAssertion::assertEqual($set, ImmutableSet::difference($set, ImmutableSet::empty()));
    }

    public function test_a_set_is_a_value_so_a_set_holds_sets_and_finds_one_whatever_order_it_was_filled_in(): void
    {
        $sets = $this->set([$this->set([1, 2]), $this->set([3])]);

        $this->assertTrue(ImmutableSet::has($sets, $this->set([2, 1])));
        $this->assertFalse(ImmutableSet::has($sets, $this->set([1])));

        $with = $this->succeeded(ImmutableSet::with($sets, $this->set([2, 1])));
        $this->assertSame(2, $with->size());
    }

    public function test_a_set_from_a_bag_holds_each_of_the_bags_members_once_in_the_order_they_were_added(): void
    {
        $bag = $this->succeeded(ImmutableBag::fromList(ImmutableList::fromArray([Sku::of('B2'), Sku::of('A1'), Sku::of('B2'), Sku::of('C3'), Sku::of('A1')])));

        $set = ImmutableSet::fromBag($bag);

        $this->assertSame(3, $set->size());
        EqualityAssertion::assertEqual([Sku::of('B2'), Sku::of('A1'), Sku::of('C3')], $set->toList()->toArray());
    }

    public function test_a_set_from_the_keys_of_a_map_holds_each_in_the_order_they_were_added(): void
    {
        $map = $this->succeeded(ImmutableMap::fromListIndexedBy(ImmutableList::fromArray(['B2', 'A1']), static fn (string $text): Sku => Sku::of($text)));

        $keys = ImmutableSet::fromKeys($map);

        EqualityAssertion::assertEqual([Sku::of('B2'), Sku::of('A1')], $keys->toList()->toArray());
        $this->assertTrue(ImmutableSet::has($keys, Sku::of('A1')));
        EqualityAssertion::assertEqual(ImmutableSet::empty(), ImmutableSet::fromKeys(ImmutableMap::empty()));
    }

    public function test_a_set_from_the_empty_bag_is_the_empty_set(): void
    {
        EqualityAssertion::assertEqual(ImmutableSet::empty(), ImmutableSet::fromBag(ImmutableBag::empty()));
    }

    public function test_a_list_with_a_member_that_holds_an_object_that_is_no_value_makes_no_set(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotAValue),
            ImmutableSet::fromList(ImmutableList::fromArray([Appointment::at(new DateTimeImmutable('2026-01-01'))])),
        );
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotAValue),
            ImmutableSet::fromList(ImmutableList::fromArray([Sku::of('A1'), Appointment::at(new DateTimeImmutable('2026-01-01'))])),
        );
    }

    public function test_a_list_with_a_member_that_holds_a_float_that_is_not_a_number_makes_no_set(): void
    {
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), ImmutableSet::fromList(ImmutableList::fromArray([Reading::of(level: 1.5), Reading::of(NAN)])));
    }

    public function test_a_set_does_not_take_a_member_that_has_no_key(): void
    {
        $set = $this->set([Reading::of(level: 1.5)]);

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), ImmutableSet::with($set, Reading::of(NAN)));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), ImmutableSet::with($set, Appointment::at(new DateTimeImmutable('2026-01-01'))));
        $this->assertSame(1, $set->size());
    }

    public function test_a_set_does_not_have_a_value_that_has_no_key_since_it_equals_no_member(): void
    {
        $set = $this->set([Reading::of(level: 1.5)]);

        $this->assertFalse(ImmutableSet::has($set, Reading::of(NAN)));
        $this->assertFalse(ImmutableSet::has($set, Appointment::at(new DateTimeImmutable('2026-01-01'))));
    }

    public function test_a_set_without_a_value_that_has_no_key_equals_the_set(): void
    {
        $set = $this->set([Reading::of(level: 1.5)]);

        EqualityAssertion::assertEqual($set, ImmutableSet::without($set, Reading::of(NAN)));
        EqualityAssertion::assertEqual($set, ImmutableSet::without($set, Appointment::at(new DateTimeImmutable('2026-01-01'))));
    }

    public function test_a_set_filtered_holds_the_members_that_pass(): void
    {
        $filtered = ImmutableSet::filter($this->set([5, 1, 4, 2]), static fn (int $n): bool => $n > 1);

        $this->assertSame([5, 4, 2], $filtered->toList()->toArray());
        EqualityAssertion::assertEqual(ImmutableSet::empty(), ImmutableSet::filter($this->set([1, 2]), static fn (int $n): bool => $n > 9));
    }

    public function test_a_set_partitioned_gives_the_members_that_pass_and_the_rest(): void
    {
        $partition = ImmutableSet::partition($this->set([5, 1, 4, 2]), static fn (int $n): bool => $n > 2);

        $this->assertSame([5, 4], $partition->passing->toList()->toArray());
        $this->assertSame([1, 2], $partition->rest->toList()->toArray());
    }

    public function test_some_member_of_a_set_passes_when_at_least_one_does(): void
    {
        $this->assertTrue(ImmutableSet::some($this->set([1, 5]), static fn (int $n): bool => $n > 4));
        $this->assertFalse(ImmutableSet::some($this->set([1, 5]), static fn (int $n): bool => $n > 5));
        $this->assertFalse(ImmutableSet::some(ImmutableSet::empty(), static fn (): bool => true));
    }

    public function test_every_member_of_a_set_passes_when_none_fails(): void
    {
        $this->assertTrue(ImmutableSet::every($this->set([1, 5]), static fn (int $n): bool => $n > 0));
        $this->assertFalse(ImmutableSet::every($this->set([1, 5]), static fn (int $n): bool => $n > 1));
        $this->assertTrue(ImmutableSet::every(ImmutableSet::empty(), static fn (): bool => false));
    }

    public function test_an_operation_passes_a_function_the_member_of_a_set_and_nothing_else(): void
    {
        $this->assertTrue(ImmutableSet::some($this->set(['', 'a']), $this->hasText(...)));
        $this->assertTrue(ImmutableSet::every($this->set(['b', 'a']), $this->hasText(...)));
        $this->assertSame(['a'], ImmutableSet::filter($this->set(['', 'a']), $this->hasText(...))->toList()->toArray());
    }

    public function test_a_set_mapped_holds_each_result_once(): void
    {
        $mapped = $this->succeeded(ImmutableSet::map($this->set([1, 2, 3]), static fn (int $n): string => $n > 1 ? 'many' : 'one'));

        $this->assertSame(['one', 'many'], $mapped->toList()->toArray());
    }

    public function test_a_set_mapped_to_a_value_with_no_key_is_a_failure(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotANumber),
            ImmutableSet::map($this->set([1]), static fn (int $n): Reading => Reading::of(NAN)),
        );
    }

    public function test_a_set_flat_mapped_is_the_union_of_the_sets_its_members_give(): void
    {
        $flat = ImmutableSet::flatMap($this->set([1, 2, 3]), fn (int $n): ImmutableSet => $this->set([$n, $n + 1]));

        $this->assertSame([1, 2, 3, 4], $flat->toList()->toArray());
    }

    public function test_the_members_of_a_set_that_pass_are_counted(): void
    {
        $this->assertSame(2, ImmutableSet::countWhere($this->set([1, 2, 3]), static fn (int $n): bool => $n > 1));
        $this->assertSame(0, ImmutableSet::countWhere(ImmutableSet::empty(), static fn (): bool => true));
    }

    public function test_the_sum_of_a_set_is_the_total_of_its_members(): void
    {
        EqualityAssertion::assertEqual(Success::of(value: 6), ImmutableSet::sum($this->set([1, 2, 3])));
        EqualityAssertion::assertEqual(Success::of(value: 0), ImmutableSet::sum(ImmutableSet::empty()));
    }

    public function test_a_set_grouped_is_a_map_from_each_key_to_the_set_of_its_members(): void
    {
        $groups = $this->succeeded(ImmutableSet::groupBy($this->set([3, 4, 5]), static fn (int $n): Sku => Sku::of($n % 2 === 0 ? 'even' : 'odd')));

        EqualityAssertion::assertEqual([Sku::of('odd'), Sku::of('even')], $groups->keys()->toArray());
        EqualityAssertion::assertEqual([$this->set([3, 5]), $this->set([4])], $groups->values()->toArray());
    }

    public function test_a_set_grouped_by_a_key_with_no_key_of_its_own_is_a_failure(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotANumber),
            ImmutableSet::groupBy($this->set([1]), static fn (int $n): Reading => Reading::of(NAN)),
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

        $this->assertTrue(ImmutableSet::isSubsetOf($set, $this->set([Sku::of('C3'), Sku::of('B2'), Sku::of('A1')])));
        $this->assertTrue(ImmutableSet::isSubsetOf($set, $set));
        $this->assertTrue(ImmutableSet::isSubsetOf(ImmutableSet::empty(), $set));
        $this->assertFalse(ImmutableSet::isSubsetOf($set, $this->set([Sku::of('A1'), Sku::of('C3')])));
        $this->assertFalse(ImmutableSet::isSubsetOf($set, ImmutableSet::empty()));
    }

    public function test_two_sets_are_disjoint_when_no_member_is_in_both(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $this->assertTrue(ImmutableSet::isDisjointFrom($set, $this->set([Sku::of('C3')])));
        $this->assertTrue(ImmutableSet::isDisjointFrom($set, ImmutableSet::empty()));
        $this->assertFalse(ImmutableSet::isDisjointFrom($set, $this->set([Sku::of('C3'), Sku::of('B2')])));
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
