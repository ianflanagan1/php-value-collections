<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use DateTimeImmutable;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\Bag;
use IanFlanagan\PhpValueCollections\Set;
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

final class SetTest extends TestCase
{
    public function test_an_empty_set_holds_nothing(): void
    {
        $this->assertSame(0, Set::empty()->size());
        $this->assertSame([], Set::empty()->toList());
        $this->assertFalse(Set::has(Set::empty(), 'a'));
    }

    public function test_a_set_from_an_empty_list_equals_the_empty_set(): void
    {
        EqualityAssertion::assertEqual(Set::empty(), $this->set(members: []));
    }

    public function test_a_set_from_a_list_holds_each_element(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $this->assertSame(2, $set->size());
        $this->assertTrue(Set::has($set, Sku::of('A1')));
        $this->assertTrue(Set::has($set, Sku::of('B2')));
    }

    public function test_a_set_has_a_member_equal_to_the_one_asked_for_whichever_instance_it_is(): void
    {
        $held = Money::of(minorUnits: 500, currency: Currency::Eur);
        $set = $this->set([$held]);

        $this->assertTrue(Set::has($set, $held));
        $this->assertTrue(Set::has($set, Money::of(minorUnits: 500, currency: Currency::Eur)));
    }

    public function test_a_set_does_not_have_a_value_that_differs_from_each_member(): void
    {
        $set = $this->set([Money::of(minorUnits: 500, currency: Currency::Eur)]);

        $this->assertFalse(Set::has($set, Money::of(minorUnits: 501, currency: Currency::Eur)));
        $this->assertFalse(Set::has($set, Money::of(minorUnits: 500, currency: Currency::Usd)));
        $this->assertFalse(Set::has($set, Price::of(minorUnits: 500, currency: Currency::Eur)));
        $this->assertFalse(Set::has(set: $set, member: 500));
    }

    public function test_a_set_tells_a_string_of_digits_from_the_integer_and_from_another_spelling_of_the_number(): void
    {
        $set = $this->set(['42', '007']);

        $this->assertTrue(Set::has($set, '42'));
        $this->assertTrue(Set::has($set, '007'));
        $this->assertFalse(Set::has(set: $set, member: 42));
        $this->assertFalse(Set::has($set, '7'));
        $this->assertFalse(Set::has($set, '042'));
        $this->assertSame(['42', '007'], $set->toList());
    }

    public function test_a_set_tells_two_ids_whose_text_reads_as_the_same_number_apart(): void
    {
        $set = $this->set([Sku::of('1e3')]);

        $this->assertTrue(Set::has($set, Sku::of('1e3')));
        $this->assertFalse(Set::has($set, Sku::of('1000')));
    }

    public function test_a_set_holds_enum_cases_strings_and_integers(): void
    {
        $set = $this->set([Currency::Eur, Unit::Each, 'EUR', 7]);

        $this->assertSame(4, $set->size());
        $this->assertTrue(Set::has($set, Currency::Eur));
        $this->assertTrue(Set::has($set, Unit::Each));
        $this->assertTrue(Set::has($set, 'EUR'));
        $this->assertTrue(Set::has(set: $set, member: 7));
        $this->assertFalse(Set::has($set, Currency::Usd));
        $this->assertFalse(Set::has($set, '7'));
    }

    public function test_a_set_from_a_list_keeps_the_first_of_equal_elements(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('A1'), Sku::of('C3'), Sku::of('B2')]);

        $this->assertSame(3, $set->size());
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')], $set->toList());
    }

    public function test_a_set_lists_its_members_in_the_order_they_were_added(): void
    {
        EqualityAssertion::assertEqual(
            [Sku::of('C3'), Sku::of('A1'), Sku::of('B2')],
            $this->set([Sku::of('C3'), Sku::of('A1'), Sku::of('B2')])->toList(),
        );
        $this->assertSame([3, 1, 2], $this->set([3, 1, 2])->toList());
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

        $with = $this->succeeded(Set::with($set, Sku::of('C3')));
        $this->assertTrue(Set::has($with, Sku::of('C3')));
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')], $with->toList());
    }

    public function test_adding_a_member_leaves_the_set_it_was_added_to_as_it_was(): void
    {
        $set = $this->set([Sku::of('A1')]);

        $with = $this->succeeded(Set::with($set, Sku::of('B2')));
        $this->assertFalse(Set::has($set, Sku::of('B2')));
        EqualityAssertion::assertEqual([Sku::of('A1')], $set->toList());
    }

    public function test_a_set_with_a_member_it_already_holds_equals_the_set_and_keeps_the_members_place(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]);

        $with = $this->succeeded(Set::with($set, Sku::of('A1')));
        EqualityAssertion::assertEqual($set, $with);
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')], $with->toList());
    }

    public function test_the_empty_set_with_a_member_holds_that_member(): void
    {
        $with = $this->succeeded(Set::with(Set::empty(), Sku::of('A1')));
        EqualityAssertion::assertEqual($this->set([Sku::of('A1')]), $with);
    }

    public function test_a_set_without_a_member_holds_the_rest_in_their_order(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]);

        $without = Set::without($set, Sku::of('B2'));

        $this->assertFalse(Set::has($without, Sku::of('B2')));
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('C3')], $without->toList());
    }

    public function test_removing_a_member_leaves_the_set_it_was_removed_from_as_it_was(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        $without = Set::without($set, Sku::of('B2'));

        $this->assertSame(1, $without->size());
        $this->assertTrue(Set::has($set, Sku::of('B2')));
        $this->assertSame(2, $set->size());
    }

    public function test_a_set_without_a_value_it_does_not_hold_equals_the_set(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        EqualityAssertion::assertEqual($set, Set::without($set, Sku::of('C3')));
        EqualityAssertion::assertEqual(Set::empty(), Set::without(Set::empty(), Sku::of('C3')));
    }

    public function test_the_union_of_two_sets_holds_the_members_of_the_first_and_then_those_only_the_second_holds(): void
    {
        $union = Set::union($this->set([Sku::of('A1'), Sku::of('B2')]), $this->set([Sku::of('C3'), Sku::of('B2'), Sku::of('D4')]));

        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3'), Sku::of('D4')], $union->toList());
    }

    public function test_the_union_of_a_set_and_the_empty_set_equals_the_set(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        EqualityAssertion::assertEqual($set, Set::union($set, Set::empty()));
        EqualityAssertion::assertEqual($set, Set::union(Set::empty(), $set));
    }

    public function test_the_union_of_sets_of_two_variants_is_a_set_of_their_sealed_union(): void
    {
        $shapes = Set::union($this->set([Circle::of(size: 3)]), $this->set([Square::of(size: 3)]));

        $this->assertSame(2, $this->sizeOfShapes($shapes));
        $this->assertSame(1, $this->sizeOfShapes($this->set([Circle::of(size: 3)])));
        $this->assertSame(0, $this->sizeOfShapes(Set::empty()));
    }

    public function test_the_intersection_of_two_sets_holds_the_members_of_the_first_that_the_second_holds_in_the_firsts_order(): void
    {
        $intersection = Set::intersection($this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]), $this->set([Sku::of('C3'), Sku::of('D4'), Sku::of('A1')]));

        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('C3')], $intersection->toList());
    }

    public function test_the_intersection_of_two_sets_with_no_member_in_common_is_the_empty_set(): void
    {
        EqualityAssertion::assertEqual(Set::empty(), Set::intersection($this->set([Sku::of('A1')]), $this->set([Sku::of('B2')])));
        EqualityAssertion::assertEqual(Set::empty(), Set::intersection($this->set([1]), $this->set(['1'])));
    }

    public function test_the_difference_of_two_sets_holds_the_members_of_the_first_that_the_second_does_not_hold(): void
    {
        $difference = Set::difference($this->set([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]), $this->set([Sku::of('B2'), Sku::of('D4')]));

        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('C3')], $difference->toList());
    }

    public function test_the_difference_of_a_set_and_itself_is_the_empty_set(): void
    {
        $set = $this->set([Sku::of('A1'), Sku::of('B2')]);

        EqualityAssertion::assertEqual(Set::empty(), Set::difference($set, $set));
        EqualityAssertion::assertEqual($set, Set::difference($set, Set::empty()));
    }

    public function test_a_set_is_a_value_so_a_set_holds_sets_and_finds_one_whatever_order_it_was_filled_in(): void
    {
        $sets = $this->set([$this->set([1, 2]), $this->set([3])]);

        $this->assertTrue(Set::has($sets, $this->set([2, 1])));
        $this->assertFalse(Set::has($sets, $this->set([1])));

        $with = $this->succeeded(Set::with($sets, $this->set([2, 1])));
        $this->assertSame(2, $with->size());
    }

    public function test_a_set_from_a_bag_holds_each_of_the_bags_members_once_in_the_order_they_were_added(): void
    {
        $bag = $this->succeeded(Bag::fromList([Sku::of('B2'), Sku::of('A1'), Sku::of('B2'), Sku::of('C3'), Sku::of('A1')]));

        $set = Set::fromBag($bag);

        $this->assertSame(3, $set->size());
        EqualityAssertion::assertEqual([Sku::of('B2'), Sku::of('A1'), Sku::of('C3')], $set->toList());
    }

    public function test_a_set_from_the_empty_bag_is_the_empty_set(): void
    {
        EqualityAssertion::assertEqual(Set::empty(), Set::fromBag(Bag::empty()));
    }

    public function test_a_list_with_a_member_that_holds_an_object_that_is_no_value_makes_no_set(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotAValue),
            Set::fromList([Appointment::at(new DateTimeImmutable('2026-01-01'))]),
        );
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotAValue),
            Set::fromList([Sku::of('A1'), Appointment::at(new DateTimeImmutable('2026-01-01'))]),
        );
    }

    public function test_a_list_with_a_member_that_holds_a_float_that_is_not_a_number_makes_no_set(): void
    {
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), Set::fromList([Reading::of(level: 1.5), Reading::of(NAN)]));
    }

    public function test_a_set_does_not_take_a_member_that_has_no_key(): void
    {
        $set = $this->set([Reading::of(level: 1.5)]);

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), Set::with($set, Reading::of(NAN)));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), Set::with($set, Appointment::at(new DateTimeImmutable('2026-01-01'))));
        $this->assertSame(1, $set->size());
    }

    public function test_a_set_does_not_have_a_value_that_has_no_key_since_it_equals_no_member(): void
    {
        $set = $this->set([Reading::of(level: 1.5)]);

        $this->assertFalse(Set::has($set, Reading::of(NAN)));
        $this->assertFalse(Set::has($set, Appointment::at(new DateTimeImmutable('2026-01-01'))));
    }

    public function test_a_set_without_a_value_that_has_no_key_equals_the_set(): void
    {
        $set = $this->set([Reading::of(level: 1.5)]);

        EqualityAssertion::assertEqual($set, Set::without($set, Reading::of(NAN)));
        EqualityAssertion::assertEqual($set, Set::without($set, Appointment::at(new DateTimeImmutable('2026-01-01'))));
    }

    /**
     * @template T of Value|UnitEnum|string|int
     *
     * @param  list<T>  $members
     * @return Set<T>
     */
    private function set(array $members): Set
    {
        return $this->succeeded(Set::fromList($members));
    }

    /**
     * Takes a set of a sealed union, which a set of one of its variants is.
     *
     * @param  Set<Shape>  $shapes
     */
    private function sizeOfShapes(Set $shapes): int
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
