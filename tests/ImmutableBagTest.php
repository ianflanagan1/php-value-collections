<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use DateTimeImmutable;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableBag;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Appointment;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Circle;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Currency;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Money;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Reading;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Shape;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Sku;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Square;
use IanFlanagan\PhpValueEquality\Equality;
use IanFlanagan\PhpValueEquality\KeyError;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;
use UnitEnum;

final class ImmutableBagTest extends TestCase
{
    public function test_an_empty_bag_holds_nothing(): void
    {
        $this->assertSame(0, ImmutableBag::empty()->size());
        $this->assertSame([], ImmutableBag::empty()->toList());
        $this->assertSame(0, ImmutableBag::count(ImmutableBag::empty(), 'a'));
    }

    public function test_a_bag_from_an_empty_list_equals_the_empty_bag(): void
    {
        EqualityAssertion::assertEqual(ImmutableBag::empty(), $this->bag(members: []));
    }

    public function test_a_bag_from_a_list_holds_each_element_as_many_times_as_the_list_does(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]);

        $this->assertSame(2, ImmutableBag::count($bag, Sku::of('A1')));
        $this->assertSame(1, ImmutableBag::count($bag, Sku::of('B2')));
    }

    public function test_a_bags_size_is_how_many_members_it_holds_counting_each_as_many_times_as_it_is_held(): void
    {
        $this->assertSame(3, $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')])->size());
        $this->assertSame(1, $this->bag([Sku::of('A1')])->size());
    }

    public function test_a_bag_counts_the_members_equal_to_the_one_asked_for_whichever_instances_they_are(): void
    {
        $held = Money::of(minorUnits: 500, currency: Currency::Eur);
        $bag = $this->bag([$held, Money::of(minorUnits: 500, currency: Currency::Eur), Money::of(minorUnits: 500, currency: Currency::Usd)]);

        $this->assertSame(2, ImmutableBag::count($bag, $held));
        $this->assertSame(2, ImmutableBag::count($bag, Money::of(minorUnits: 500, currency: Currency::Eur)));
    }

    public function test_a_bag_holds_a_value_that_differs_from_each_member_no_times(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('A1')]);

        $this->assertSame(0, ImmutableBag::count($bag, Sku::of('B2')));
        $this->assertSame(0, ImmutableBag::count($bag, 'A1'));
    }

    public function test_a_bag_tells_a_string_of_digits_from_the_integer_and_from_another_spelling_of_the_number(): void
    {
        $bag = $this->bag(['42', 42, '42', '042']);

        $this->assertSame(2, ImmutableBag::count($bag, '42'));
        $this->assertSame(1, ImmutableBag::count(bag: $bag, member: 42));
        $this->assertSame(1, ImmutableBag::count($bag, '042'));
        $this->assertSame(0, ImmutableBag::count($bag, ' 42'));
    }

    public function test_a_bag_lists_each_member_as_many_times_as_it_holds_it_in_the_order_each_was_first_added(): void
    {
        $bag = $this->bag([Sku::of('B2'), Sku::of('A1'), Sku::of('B2'), Sku::of('C3'), Sku::of('B2')]);

        EqualityAssertion::assertEqual(
            [Sku::of('B2'), Sku::of('B2'), Sku::of('B2'), Sku::of('A1'), Sku::of('C3')],
            $bag->toList(),
        );
    }

    public function test_two_bags_holding_the_same_members_the_same_number_of_times_are_equal_in_whatever_order_each_was_filled(): void
    {
        EqualityAssertion::assertEqual(
            $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]),
            $this->bag([Sku::of('A1'), Sku::of('A1'), Sku::of('B2')]),
        );
        EqualityAssertion::assertEqual(
            $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]),
            $this->bag([Sku::of('B2'), Sku::of('A1'), Sku::of('A1')]),
        );
    }

    public function test_two_bags_that_differ_in_one_member_or_in_how_many_times_they_hold_one_differ(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]);

        $this->assertFalse(Equality::equal($bag, $this->bag([Sku::of('A1'), Sku::of('B2')])));
        $this->assertFalse(Equality::equal($bag, $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('B2')])));
        $this->assertFalse(Equality::equal($bag, $this->bag([Sku::of('A1'), Sku::of('C3'), Sku::of('A1')])));
        $this->assertFalse(Equality::equal($bag, $this->bag([Sku::of('A1'), Sku::of('A1')])));
        $this->assertFalse(Equality::equal($this->bag([1, 1]), $this->bag(['1', '1'])));
    }

    public function test_a_bag_with_a_member_holds_it_once_more(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('B2')]);

        $withHeld = $this->succeeded(ImmutableBag::with($bag, Sku::of('A1')));
        $withNew = $this->succeeded(ImmutableBag::with($bag, Sku::of('C3')));
        $this->assertSame(2, ImmutableBag::count($withHeld, Sku::of('A1')));
        $this->assertSame(3, $withHeld->size());
        $this->assertSame(1, ImmutableBag::count($withNew, Sku::of('C3')));
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('A1'), Sku::of('B2')], $withHeld->toList());
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')], $withNew->toList());
    }

    public function test_adding_a_member_leaves_the_bag_it_was_added_to_as_it_was(): void
    {
        $bag = $this->bag([Sku::of('A1')]);

        $with = $this->succeeded(ImmutableBag::with($bag, Sku::of('A1')));
        $this->assertSame(1, ImmutableBag::count($bag, Sku::of('A1')));
        $this->assertSame(1, $bag->size());
    }

    public function test_the_empty_bag_with_a_member_holds_it_once(): void
    {
        $with = $this->succeeded(ImmutableBag::with(ImmutableBag::empty(), Sku::of('A1')));
        EqualityAssertion::assertEqual($this->bag([Sku::of('A1')]), $with);
    }

    public function test_a_bag_without_a_member_holds_it_once_less(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1'), Sku::of('C3')]);

        $without = ImmutableBag::without($bag, Sku::of('A1'));

        $this->assertSame(1, ImmutableBag::count($without, Sku::of('A1')));
        $this->assertSame(3, $without->size());
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')], $without->toList());
        $this->assertSame(2, ImmutableBag::count($bag, Sku::of('A1')));
    }

    public function test_a_bag_without_a_member_it_holds_once_holds_it_no_more(): void
    {
        $without = ImmutableBag::without($this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')]), Sku::of('B2'));

        $this->assertSame(0, ImmutableBag::count($without, Sku::of('B2')));
        EqualityAssertion::assertEqual($this->bag([Sku::of('A1'), Sku::of('C3')]), $without);
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('C3')], $without->toList());
    }

    public function test_a_bag_without_a_value_it_does_not_hold_equals_the_bag(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('A1')]);

        EqualityAssertion::assertEqual($bag, ImmutableBag::without($bag, Sku::of('B2')));
        EqualityAssertion::assertEqual(ImmutableBag::empty(), ImmutableBag::without(ImmutableBag::empty(), Sku::of('B2')));
    }

    public function test_a_bag_plus_another_holds_each_member_as_many_times_as_both_do_together(): void
    {
        $sum = ImmutableBag::plus($this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]), $this->bag([Sku::of('C3'), Sku::of('A1'), Sku::of('C3')]));

        $this->assertSame(3, ImmutableBag::count($sum, Sku::of('A1')));
        $this->assertSame(1, ImmutableBag::count($sum, Sku::of('B2')));
        $this->assertSame(2, ImmutableBag::count($sum, Sku::of('C3')));
        $this->assertSame(6, $sum->size());
        EqualityAssertion::assertEqual(
            [Sku::of('A1'), Sku::of('A1'), Sku::of('A1'), Sku::of('B2'), Sku::of('C3'), Sku::of('C3')],
            $sum->toList(),
        );
    }

    public function test_a_bag_plus_the_empty_bag_equals_the_bag(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('A1')]);

        EqualityAssertion::assertEqual($bag, ImmutableBag::plus($bag, ImmutableBag::empty()));
        EqualityAssertion::assertEqual($bag, ImmutableBag::plus(ImmutableBag::empty(), $bag));
    }

    public function test_adding_two_bags_leaves_both_as_they_were(): void
    {
        $first = $this->bag([Sku::of('A1')]);
        $second = $this->bag([Sku::of('A1'), Sku::of('B2')]);

        $sum = ImmutableBag::plus($first, $second);

        $this->assertSame(3, $sum->size());
        $this->assertSame(1, $first->size());
        $this->assertSame(2, $second->size());
    }

    public function test_a_bag_of_two_variants_is_a_bag_of_their_sealed_union(): void
    {
        $shapes = ImmutableBag::plus($this->bag([Circle::of(size: 3)]), $this->bag([Square::of(size: 3), Square::of(size: 3)]));

        $this->assertSame(3, $this->sizeOfShapes($shapes));
        $this->assertSame(1, $this->sizeOfShapes($this->bag([Circle::of(size: 3)])));
        $this->assertSame(0, $this->sizeOfShapes(ImmutableBag::empty()));
    }

    public function test_a_list_with_a_member_that_holds_an_object_that_is_no_value_makes_no_bag(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotAValue),
            ImmutableBag::fromList([Sku::of('A1'), Appointment::at(new DateTimeImmutable('2026-01-01'))]),
        );
    }

    public function test_a_list_with_a_member_that_holds_a_float_that_is_not_a_number_makes_no_bag(): void
    {
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), ImmutableBag::fromList([Reading::of(level: 1.5), Reading::of(NAN)]));
    }

    public function test_a_bag_does_not_take_a_member_that_has_no_key(): void
    {
        $bag = $this->bag([Reading::of(level: 1.5)]);

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), ImmutableBag::with($bag, Reading::of(NAN)));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), ImmutableBag::with($bag, Appointment::at(new DateTimeImmutable('2026-01-01'))));
        $this->assertSame(1, $bag->size());
    }

    public function test_a_bag_holds_a_value_that_has_no_key_no_times_since_it_equals_no_member(): void
    {
        $bag = $this->bag([Reading::of(level: 1.5)]);

        $this->assertSame(0, ImmutableBag::count($bag, Reading::of(NAN)));
        $this->assertSame(0, ImmutableBag::count($bag, Appointment::at(new DateTimeImmutable('2026-01-01'))));
        EqualityAssertion::assertEqual($bag, ImmutableBag::without($bag, Reading::of(NAN)));
    }

    /**
     * @template T of Value|UnitEnum|string|int
     *
     * @param  list<T>  $members
     * @return ImmutableBag<T>
     */
    private function bag(array $members): ImmutableBag
    {
        return $this->succeeded(ImmutableBag::fromList($members));
    }

    /**
     * Takes a bag of a sealed union, which a bag of one of its variants is.
     *
     * @param  ImmutableBag<Shape>  $shapes
     */
    private function sizeOfShapes(ImmutableBag $shapes): int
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
