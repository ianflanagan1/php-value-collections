<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use DateTimeImmutable;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableBag;
use IanFlanagan\PhpValueCollections\ImmutableBagTally;
use IanFlanagan\PhpValueCollections\ImmutableList;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Box;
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
use OverflowException;
use PHPUnit\Framework\TestCase;
use UnitEnum;

final class ImmutableBagTest extends TestCase
{
    public function test_an_empty_bag_holds_nothing(): void
    {
        $this->assertSame(0, ImmutableBag::empty()->size());
        $this->assertSame([], ImmutableBag::empty()->toList()->items);
        $this->assertSame(0, ImmutableBag::empty()->count('a'));
    }

    public function test_a_bag_from_an_empty_list_equals_the_empty_bag(): void
    {
        EqualityAssertion::assertEqual(ImmutableBag::empty(), $this->bag([]));
    }

    public function test_a_bag_from_a_list_holds_each_element_as_many_times_as_the_list_does(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]);

        $this->assertSame(2, $bag->count(Sku::of('A1')));
        $this->assertSame(1, $bag->count(Sku::of('B2')));
    }

    public function test_a_bags_size_is_how_many_members_it_holds_counting_each_as_many_times_as_it_is_held(): void
    {
        $this->assertSame(
            3,
            $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')])->size(),
        );
        $this->assertSame(1, $this->bag([Sku::of('A1')])->size());
    }

    public function test_a_size_that_no_int_can_hold_is_refused(): void
    {
        $bag = $this->bag(['a', 'b']);
        for ($doubled = 0; $doubled < 62; $doubled++) {
            $bag = $bag->plus($bag);
        }

        $this->expectExceptionObject(new OverflowException('The bag holds more members than an int can count.'));

        $this->fail("The size was {$bag->size()}.");
    }

    public function test_a_bag_counts_the_members_equal_to_the_one_asked_for_whichever_instances_they_are(): void
    {
        $held = Money::of(minorUnits: 500, currency: Currency::Eur);
        $bag = $this->bag(
            [$held, Money::of(minorUnits: 500, currency: Currency::Eur), Money::of(
                minorUnits: 500,
                currency: Currency::Usd,
            )],
        );

        $this->assertSame(2, $bag->count($held));
        $this->assertSame(
            2,
            $bag->count(Money::of(minorUnits: 500, currency: Currency::Eur)),
        );
    }

    public function test_a_bag_holds_a_value_that_differs_from_each_member_no_times(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('A1')]);

        $this->assertSame(0, $bag->count(Sku::of('B2')));
        $this->assertSame(0, $bag->count('A1'));
    }

    public function test_a_bag_tells_a_string_of_digits_from_the_integer_and_from_another_spelling_of_the_number(): void
    {
        $bag = $this->bag(['42', 42, '42', '042']);

        $this->assertSame(2, $bag->count('42'));
        $this->assertSame(1, $bag->count(42));
        $this->assertSame(1, $bag->count('042'));
        $this->assertSame(0, $bag->count(' 42'));
    }

    public function test_a_bag_lists_each_member_as_many_times_as_it_holds_it_in_the_order_each_was_first_added(): void
    {
        $bag = $this->bag([Sku::of('B2'), Sku::of('A1'), Sku::of('B2'), Sku::of('C3'), Sku::of('B2')]);

        EqualityAssertion::assertEqual(
            expected: [Sku::of('B2'), Sku::of('B2'), Sku::of('B2'), Sku::of('A1'), Sku::of('C3')],
            actual: $bag->toList()->items,
        );
    }

    public function test_two_bags_holding_the_same_members_the_same_number_of_times_are_equal_in_whatever_order_each_was_filled(): void
    {
        EqualityAssertion::assertEqual(
            expected: $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]),
            actual: $this->bag([Sku::of('A1'), Sku::of('A1'), Sku::of('B2')]),
        );
        EqualityAssertion::assertEqual(
            expected: $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]),
            actual: $this->bag([Sku::of('B2'), Sku::of('A1'), Sku::of('A1')]),
        );
    }

    public function test_two_bags_that_differ_in_one_member_or_in_how_many_times_they_hold_one_differ(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')]);

        $this->assertFalse(Equality::equal(
            a: $bag,
            b: $this->bag([Sku::of('A1'), Sku::of('B2')]),
        ));
        $this->assertFalse(Equality::equal(
            a: $bag,
            b: $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('B2')]),
        ));
        $this->assertFalse(Equality::equal(
            a: $bag,
            b: $this->bag([Sku::of('A1'), Sku::of('C3'), Sku::of('A1')]),
        ));
        $this->assertFalse(Equality::equal(
            a: $bag,
            b: $this->bag([Sku::of('A1'), Sku::of('A1')]),
        ));
        $this->assertFalse(Equality::equal(
            a: $this->bag([1, 1]),
            b: $this->bag(['1', '1']),
        ));
    }

    public function test_a_bag_with_a_member_holds_it_once_more(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('B2')]);

        $withHeld = $this->succeeded($bag->with(Sku::of('A1')));
        $withNew = $this->succeeded($bag->with(Sku::of('C3')));
        $this->assertSame(2, $withHeld->count(Sku::of('A1')));
        $this->assertSame(3, $withHeld->size());
        $this->assertSame(1, $withNew->count(Sku::of('C3')));
        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('A1'), Sku::of('B2')],
            actual: $withHeld->toList()->items,
        );
        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('B2'), Sku::of('C3')],
            actual: $withNew->toList()->items,
        );
    }

    public function test_adding_a_member_leaves_the_bag_it_was_added_to_as_it_was(): void
    {
        $bag = $this->bag([Sku::of('A1')]);

        $with = $this->succeeded($bag->with(Sku::of('A1')));

        $this->assertSame(2, $with->size());
        $this->assertSame(1, $bag->count(Sku::of('A1')));
        $this->assertSame(1, $bag->size());
    }

    public function test_the_empty_bag_with_a_member_holds_it_once(): void
    {
        $with = $this->succeeded(ImmutableBag::empty()->with(Sku::of('A1')));
        EqualityAssertion::assertEqual($this->bag([Sku::of('A1')]), $with);
    }

    public function test_a_bag_without_a_member_holds_it_once_less(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1'), Sku::of('C3')]);

        $without = $bag->without(Sku::of('A1'));

        $this->assertSame(1, $without->count(Sku::of('A1')));
        $this->assertSame(3, $without->size());
        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('B2'), Sku::of('C3')],
            actual: $without->toList()->items,
        );
        $this->assertSame(2, $bag->count(Sku::of('A1')));
    }

    public function test_a_bag_without_a_member_it_holds_once_holds_it_no_more(): void
    {
        $without = $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')])->without(Sku::of('B2'));

        $this->assertSame(0, $without->count(Sku::of('B2')));
        EqualityAssertion::assertEqual(
            expected: $this->bag([Sku::of('A1'), Sku::of('C3')]),
            actual: $without,
        );
        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('C3')],
            actual: $without->toList()->items,
        );
    }

    public function test_a_bag_without_a_value_it_does_not_hold_equals_the_bag(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('A1')]);

        EqualityAssertion::assertEqual($bag, $bag->without(Sku::of('B2')));
        EqualityAssertion::assertEqual(ImmutableBag::empty(), ImmutableBag::empty()->without(Sku::of('B2')));
    }

    public function test_a_bag_plus_another_holds_each_member_as_many_times_as_both_do_together(): void
    {
        $sum = $this->bag([Sku::of('A1'), Sku::of('B2'), Sku::of('A1')])->plus($this->bag(
            [Sku::of('C3'), Sku::of('A1'), Sku::of('C3')],
        ));

        $this->assertSame(3, $sum->count(Sku::of('A1')));
        $this->assertSame(1, $sum->count(Sku::of('B2')));
        $this->assertSame(2, $sum->count(Sku::of('C3')));
        $this->assertSame(6, $sum->size());
        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('A1'), Sku::of('A1'), Sku::of('B2'), Sku::of('C3'), Sku::of('C3')],
            actual: $sum->toList()->items,
        );
    }

    public function test_a_bag_plus_the_empty_bag_equals_the_bag(): void
    {
        $bag = $this->bag([Sku::of('A1'), Sku::of('A1')]);

        EqualityAssertion::assertEqual($bag, $bag->plus(ImmutableBag::empty()));
        EqualityAssertion::assertEqual($bag, ImmutableBag::empty()->plus($bag));
    }

    public function test_adding_two_bags_leaves_both_as_they_were(): void
    {
        $first = $this->bag([Sku::of('A1')]);
        $second = $this->bag([Sku::of('A1'), Sku::of('B2')]);

        $sum = $first->plus($second);

        $this->assertSame(3, $sum->size());
        $this->assertSame(1, $first->size());
        $this->assertSame(2, $second->size());
    }

    public function test_a_bag_of_two_variants_is_a_bag_of_their_sealed_union(): void
    {
        $shapes = $this->bag([Circle::of(3)])->plus($this->bag([Square::of(3), Square::of(3)]));

        $this->assertSame(3, $this->sizeOfShapes($shapes));
        $this->assertSame(1, $this->sizeOfShapes($this->bag([Circle::of(3)])));
        $this->assertSame(0, $this->sizeOfShapes(ImmutableBag::empty()));
    }

    public function test_a_list_with_a_member_that_holds_an_object_that_is_no_value_makes_no_bag(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotAValue),
            actual: ImmutableBag::fromList(ImmutableList::fromArray(
                [Sku::of('A1'), Box::of(new DateTimeImmutable('2026-01-01'))],
            )),
        );
    }

    public function test_a_list_with_a_member_that_holds_a_float_that_is_not_a_number_makes_no_bag(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: ImmutableBag::fromList(ImmutableList::fromArray([Reading::of(1.5), Reading::of(NAN)])),
        );
    }

    public function test_a_bag_does_not_take_a_member_that_has_no_key(): void
    {
        $bag = $this->bag([Reading::of(1.5)]);

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), $bag->with(Reading::of(NAN)));
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotAValue),
            actual: $bag->with(Box::of(new DateTimeImmutable('2026-01-01'))),
        );
        $this->assertSame(1, $bag->size());
    }

    public function test_a_bag_holds_a_value_that_has_no_key_no_times_since_it_equals_no_member(): void
    {
        $bag = $this->bag([Reading::of(1.5)]);

        $this->assertSame(0, $bag->count(Reading::of(NAN)));
        $this->assertSame(0, $bag->count(Box::of(new DateTimeImmutable('2026-01-01'))));
        EqualityAssertion::assertEqual($bag, $bag->without(Reading::of(NAN)));
    }

    public function test_a_bag_filtered_holds_the_members_that_pass(): void
    {
        $filtered = $this->bag([5, 1, 4, 2])->filter(static fn (int $n): bool => $n > 1);

        $this->assertSame(
            [5, 4, 2],
            $filtered->toList()->items,
        );
        EqualityAssertion::assertEqual(
            expected: ImmutableBag::empty(),
            actual: $this->bag([1, 2])->filter(static fn (int $n): bool => $n > 9),
        );
    }

    public function test_a_bag_partitioned_gives_the_members_that_pass_and_the_rest(): void
    {
        $partition = $this->bag([5, 1, 4, 2])->partition(static fn (int $n): bool => $n > 2);

        $this->assertSame(
            [5, 4],
            $partition->passing->toList()->items,
        );
        $this->assertSame(
            [1, 2],
            $partition->rest->toList()->items,
        );
    }

    public function test_some_member_of_a_bag_passes_when_at_least_one_does(): void
    {
        $this->assertTrue($this->bag([1, 5])->some(static fn (int $n): bool => $n > 4));
        $this->assertFalse($this->bag([1, 5])->some(static fn (int $n): bool => $n > 5));
        $this->assertFalse(ImmutableBag::empty()->some(static fn (): bool => true));
    }

    public function test_every_member_of_a_bag_passes_when_none_fails(): void
    {
        $this->assertTrue($this->bag([1, 5])->every(static fn (int $n): bool => $n > 0));
        $this->assertFalse($this->bag([1, 5])->every(static fn (int $n): bool => $n > 1));
        $this->assertTrue(ImmutableBag::empty()->every(static fn (): bool => false));
    }

    public function test_an_operation_passes_a_function_the_member_of_a_bag_and_nothing_else(): void
    {
        $this->assertTrue($this->bag(['', 'a'])->some($this->hasText(...)));
        $this->assertTrue($this->bag(['b', 'a'])->every($this->hasText(...)));
        $this->assertSame(
            ['a'],
            $this->bag(['', 'a'])->filter($this->hasText(...))->toList()->items,
        );
    }

    public function test_a_bag_filtered_or_partitioned_keeps_how_many_times_it_holds_each_member(): void
    {
        $partition = $this->bag([1, 2, 1, 2, 2])->partition(static fn (int $n): bool => $n > 1);

        $this->assertSame(
            [2, 2, 2],
            $partition->passing->toList()->items,
        );
        $this->assertSame(
            [1, 1],
            $partition->rest->toList()->items,
        );
        EqualityAssertion::assertEqual(
            expected: $partition->passing,
            actual: $this->bag([1, 2, 1, 2, 2])->filter(static fn (int $n): bool => $n > 1),
        );
    }

    public function test_a_bag_mapped_holds_a_result_as_many_times_as_members_give_it(): void
    {
        $mapped = $this->succeeded($this->bag([1, 2, 3, 3])->map(static fn (int $n): string => $n > 1 ? 'many' : 'one'));

        $this->assertSame(
            ['one', 'many', 'many', 'many'],
            $mapped->toList()->items,
        );
    }

    public function test_a_bag_mapped_to_a_value_with_no_key_is_a_failure(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: $this->bag([1])->map(static fn (): Reading => Reading::of(NAN)),
        );
    }

    public function test_a_bag_flat_mapped_adds_the_bags_its_members_give_once_for_each_time_it_holds_them(): void
    {
        $flat = $this->bag([1, 2, 1])->flatMap(fn (int $n): ImmutableBag => $this->bag([$n, $n + 1, $n + 1]));

        EqualityAssertion::assertEqual(
            expected: $this->bag([1, 1, 2, 2, 2, 2, 2, 3, 3]),
            actual: $flat,
        );
    }

    public function test_the_members_of_a_bag_that_pass_are_counted_as_many_times_as_it_holds_them(): void
    {
        $this->assertSame(
            3,
            $this->bag([1, 2, 2, 3])->countWhere(static fn (int $n): bool => $n > 1),
        );
    }

    public function test_the_sum_of_a_bag_adds_each_member_as_many_times_as_it_holds_it(): void
    {
        EqualityAssertion::assertEqual(
            expected: Success::of(7),
            actual: ImmutableBag::sum($this->bag([1, 3, 3])),
        );
        EqualityAssertion::assertEqual(Success::of(0), ImmutableBag::sum(ImmutableBag::empty()));
    }

    public function test_a_bag_grouped_is_a_map_from_each_key_to_the_bag_of_its_members(): void
    {
        $groups = $this->succeeded($this->bag([3, 4, 5, 3])->groupBy(
            static fn (int $n): string => $n % 2 === 0 ? 'even' : 'odd',
        ));

        $this->assertSame(
            ['odd', 'even'],
            $groups->keys()->items,
        );
        EqualityAssertion::assertEqual(
            expected: [$this->bag([3, 3, 5]), $this->bag([4])],
            actual: $groups->values()->items,
        );
    }

    public function test_grouping_a_bag_by_a_key_that_no_map_can_hold_fails(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: $this->bag([1])->groupBy(static fn (): Reading => Reading::of(NAN)),
        );
    }

    public function test_a_bag_is_empty_when_it_holds_no_member(): void
    {
        $this->assertTrue(ImmutableBag::empty()->isEmpty());
        $this->assertFalse($this->bag([0])->isEmpty());
    }

    public function test_the_tallies_of_a_bag_are_each_member_once_with_how_many_times_it_is_held(): void
    {
        $tallies = $this->bag(['b', 'a', 'b'])->tallies();

        $this->assertSame(
            ['b', 'a'],
            $tallies->map(static fn (ImmutableBagTally $tally): string => $tally->member)->items,
        );
        $this->assertSame(
            [2, 1],
            $tallies->map(static fn (ImmutableBagTally $tally): int => $tally->count)->items,
        );
    }

    private function hasText(string $text, string ...$more): bool
    {
        return $text !== '' && $more === [];
    }

    /**
     * @template T of Value|UnitEnum|string|int
     *
     * @param  list<T>  $members
     * @return ImmutableBag<T>
     */
    private function bag(array $members): ImmutableBag
    {
        return $this->succeeded(ImmutableBag::fromList(ImmutableList::fromArray($members)));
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
