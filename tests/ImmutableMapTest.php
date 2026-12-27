<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use DateTimeImmutable;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\ResultErrorInterface;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableList;
use IanFlanagan\PhpValueCollections\ImmutableMap;
use IanFlanagan\PhpValueCollections\ImmutableMapEntry;
use IanFlanagan\PhpValueCollections\ImmutableMapError;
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

final class ImmutableMapTest extends TestCase
{
    public function test_an_empty_map_holds_nothing(): void
    {
        $this->assertSame(0, ImmutableMap::empty()->size());
        $this->assertSame([], ImmutableMap::empty()->entries()->toArray());
        $this->assertSame([], ImmutableMap::empty()->keys()->toArray());
        $this->assertSame([], ImmutableMap::empty()->values()->toArray());
        $this->assertFalse(ImmutableMap::has(ImmutableMap::empty(), 'a'));
    }

    public function test_a_map_from_no_entries_equals_the_empty_map(): void
    {
        EqualityAssertion::assertEqual(ImmutableMap::empty(), $this->map(ImmutableMap::empty()->entries()->toArray()));
    }

    public function test_a_map_from_entries_holds_each_value_under_its_key(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5)]);

        $this->assertSame(2, $map->size());
        $this->assertSame(3, ImmutableMap::get($map, Sku::of('A1')));
        $this->assertSame(5, ImmutableMap::get($map, Sku::of('B2')));
    }

    public function test_a_map_finds_a_key_equal_to_the_one_asked_for_whichever_instance_it_is(): void
    {
        $held = Money::of(minorUnits: 500, currency: Currency::Eur);
        $map = $this->map([ImmutableMapEntry::of($held, 'five euros')]);

        $this->assertTrue(ImmutableMap::has($map, $held));
        $this->assertTrue(ImmutableMap::has($map, Money::of(minorUnits: 500, currency: Currency::Eur)));
        $this->assertSame('five euros', ImmutableMap::get($map, Money::of(minorUnits: 500, currency: Currency::Eur)));
    }

    public function test_a_map_gives_nothing_for_a_key_it_does_not_hold(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]);

        $this->assertFalse(ImmutableMap::has($map, Sku::of('B2')));
        $this->assertNull(ImmutableMap::get($map, Sku::of('B2')));
        $this->assertFalse(ImmutableMap::has($map, 'A1'));
        $this->assertNull(ImmutableMap::get($map, 'A1'));
    }

    public function test_a_map_tells_a_key_that_is_a_string_of_digits_from_the_integer_and_from_another_spelling_of_the_number(): void
    {
        $map = $this->map([ImmutableMapEntry::of('42', 'text'), ImmutableMapEntry::of(key: 42, value: 'number'), ImmutableMapEntry::of('007', 'agent')]);

        $this->assertSame('text', ImmutableMap::get($map, '42'));
        $this->assertSame('number', ImmutableMap::get(map: $map, key: 42));
        $this->assertSame('agent', ImmutableMap::get($map, '007'));
        $this->assertNull(ImmutableMap::get($map, '7'));
        $this->assertNull(ImmutableMap::get(map: $map, key: 7));
        $this->assertSame(['42', 42, '007'], $map->keys()->toArray());
    }

    public function test_a_map_is_keyed_by_enum_cases(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Currency::Eur, value: 100), ImmutableMapEntry::of(key: Currency::Usd, value: 110)]);

        $this->assertSame(110, ImmutableMap::get($map, Currency::Usd));
        $this->assertNull(ImmutableMap::get($map, 'USD'));
    }

    public function test_a_map_holding_null_under_a_key_has_the_key(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: null), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5)]);

        $this->assertTrue(ImmutableMap::has($map, Sku::of('A1')));
        $this->assertNull(ImmutableMap::get($map, Sku::of('A1')));
        $this->assertFalse(ImmutableMap::has($map, Sku::of('C3')));
        $this->assertNull(ImmutableMap::get($map, Sku::of('C3')));
    }

    public function test_a_map_lists_its_keys_values_and_entries_in_the_order_the_keys_were_added(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('C3'), value: 1), ImmutableMapEntry::of(key: Sku::of('A1'), value: 2), ImmutableMapEntry::of(key: Sku::of('B2'), value: 3)]);

        EqualityAssertion::assertEqual([Sku::of('C3'), Sku::of('A1'), Sku::of('B2')], $map->keys()->toArray());
        $this->assertSame([1, 2, 3], $map->values()->toArray());
        EqualityAssertion::assertEqual(
            [ImmutableMapEntry::of(key: Sku::of('C3'), value: 1), ImmutableMapEntry::of(key: Sku::of('A1'), value: 2), ImmutableMapEntry::of(key: Sku::of('B2'), value: 3)],
            $map->entries()->toArray(),
        );
    }

    public function test_two_entries_with_equal_keys_make_no_map(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(ImmutableMapError::DuplicateKey),
            ImmutableMap::fromEntries(ImmutableList::fromArray([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5), ImmutableMapEntry::of(key: Sku::of('A1'), value: 7)])),
        );
        EqualityAssertion::assertEqual(
            Failure::of(ImmutableMapError::DuplicateKey),
            ImmutableMap::fromEntries(ImmutableList::fromArray([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)])),
        );
    }

    public function test_two_maps_with_the_same_keys_and_equal_values_are_equal_in_whatever_order_each_was_filled(): void
    {
        EqualityAssertion::assertEqual(
            $this->map([ImmutableMapEntry::of(Sku::of('A1'), Money::of(minorUnits: 500, currency: Currency::Eur)), ImmutableMapEntry::of(Sku::of('B2'), Money::of(minorUnits: 120, currency: Currency::Eur))]),
            $this->map([ImmutableMapEntry::of(Sku::of('B2'), Money::of(minorUnits: 120, currency: Currency::Eur)), ImmutableMapEntry::of(Sku::of('A1'), Money::of(minorUnits: 500, currency: Currency::Eur))]),
        );
    }

    public function test_two_maps_that_differ_in_one_key_or_one_value_differ(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5)]);

        $this->assertFalse(Equality::equal($map, $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 6)])));
        $this->assertFalse(Equality::equal($map, $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('C3'), value: 5)])));
        $this->assertFalse(Equality::equal($map, $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)])));
        $this->assertFalse(Equality::equal($this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]), $map));
        $this->assertFalse(Equality::equal($this->map([ImmutableMapEntry::of(key: 1, value: 'a')]), $this->map([ImmutableMapEntry::of('1', 'a')])));
        $this->assertFalse(Equality::equal($this->map([ImmutableMapEntry::of(key: 'a', value: 1)]), $this->map([ImmutableMapEntry::of('a', '1')])));
    }

    public function test_a_map_with_a_new_key_holds_its_value_after_the_others(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]);

        $with = $this->succeeded(ImmutableMap::with(map: $map, key: Sku::of('B2'), value: 5));
        $this->assertSame(5, ImmutableMap::get($with, Sku::of('B2')));
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2')], $with->keys()->toArray());
    }

    public function test_adding_a_key_leaves_the_map_it_was_added_to_as_it_was(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]);

        $with = $this->succeeded(ImmutableMap::with(map: $map, key: Sku::of('B2'), value: 5));
        $this->assertFalse(ImmutableMap::has($map, Sku::of('B2')));
        $this->assertSame(1, $map->size());
    }

    public function test_a_map_with_a_key_it_already_holds_has_the_new_value_under_it_in_the_keys_place(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5), ImmutableMapEntry::of(key: Sku::of('C3'), value: 7)]);

        $with = $this->succeeded(ImmutableMap::with(map: $map, key: Sku::of('A1'), value: 4));
        $this->assertSame(3, $with->size());
        $this->assertSame(4, ImmutableMap::get($with, Sku::of('A1')));
        $this->assertSame([4, 5, 7], $with->values()->toArray());
        $this->assertSame(3, ImmutableMap::get($map, Sku::of('A1')));
    }

    public function test_the_empty_map_with_a_key_holds_its_value(): void
    {
        $with = $this->succeeded(ImmutableMap::with(map: ImmutableMap::empty(), key: Sku::of('A1'), value: 3));
        EqualityAssertion::assertEqual($this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]), $with);
    }

    public function test_a_map_without_a_key_holds_the_rest_in_their_order(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5), ImmutableMapEntry::of(key: Sku::of('C3'), value: 7)]);

        $without = ImmutableMap::without($map, Sku::of('B2'));

        $this->assertFalse(ImmutableMap::has($without, Sku::of('B2')));
        $this->assertSame([3, 7], $without->values()->toArray());
        $this->assertSame(3, $map->size());
    }

    public function test_a_map_without_a_key_it_does_not_hold_equals_the_map(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]);

        EqualityAssertion::assertEqual($map, ImmutableMap::without($map, Sku::of('B2')));
        EqualityAssertion::assertEqual(ImmutableMap::empty(), ImmutableMap::without(ImmutableMap::empty(), Sku::of('B2')));
    }

    public function test_a_map_keyed_by_one_variant_is_a_map_keyed_by_its_sealed_union(): void
    {
        $byCircle = $this->map([ImmutableMapEntry::of(Circle::of(size: 3), 'round')]);

        $byShape = $this->succeeded(ImmutableMap::with($byCircle, Square::of(size: 3), 'square'));
        $this->assertSame(2, $this->sizeOfMapByShape($byShape));
        $this->assertSame(1, $this->sizeOfMapByShape($byCircle));
        $this->assertSame(0, $this->sizeOfMapByShape(ImmutableMap::empty()));
    }

    public function test_a_maps_values_need_no_key(): void
    {
        $date = new DateTimeImmutable('2026-01-01');
        $map = $this->map([ImmutableMapEntry::of('opens', $date), ImmutableMapEntry::of('level', NAN), ImmutableMapEntry::of('readings', [1.5, 2.5])]);

        $this->assertSame($date, ImmutableMap::get($map, 'opens'));
        $this->assertSame([1.5, 2.5], ImmutableMap::get($map, 'readings'));
        $this->assertSame(3, $map->size());
    }

    public function test_an_entry_whose_key_holds_an_object_that_is_no_value_makes_no_map(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotAValue),
            ImmutableMap::fromEntries(ImmutableList::fromArray([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Appointment::at(new DateTimeImmutable('2026-01-01')), value: 5)])),
        );
    }

    public function test_an_entry_whose_key_holds_a_float_that_is_not_a_number_makes_no_map(): void
    {
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), ImmutableMap::fromEntries(ImmutableList::fromArray([ImmutableMapEntry::of(key: Reading::of(NAN), value: 3)])));
    }

    public function test_a_map_does_not_take_a_key_that_has_no_key_of_its_own(): void
    {
        $map = $this->map([ImmutableMapEntry::of(Reading::of(level: 1.5), 'low')]);

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), ImmutableMap::with($map, Reading::of(NAN), 'none'));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), ImmutableMap::with($map, Appointment::at(new DateTimeImmutable('2026-01-01')), 'booked'));
        $this->assertSame(1, $map->size());
    }

    public function test_a_map_holds_nothing_under_a_value_that_has_no_key_since_it_equals_no_key_of_the_map(): void
    {
        $map = $this->map([ImmutableMapEntry::of(Reading::of(level: 1.5), 'low')]);

        $this->assertFalse(ImmutableMap::has($map, Reading::of(NAN)));
        $this->assertNull(ImmutableMap::get($map, Reading::of(NAN)));
        $this->assertFalse(ImmutableMap::has($map, Appointment::at(new DateTimeImmutable('2026-01-01'))));
        EqualityAssertion::assertEqual($map, ImmutableMap::without($map, Reading::of(NAN)));
    }

    public function test_a_map_with_its_values_mapped_has_the_same_keys(): void
    {
        $mapped = ImmutableMap::mapValues($this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5)]), static fn (int $n): string => 'n' . $n);

        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2')], $mapped->keys()->toArray());
        $this->assertSame(['n3', 'n5'], $mapped->values()->toArray());
        $this->assertSame('n5', ImmutableMap::get($mapped, Sku::of('B2')));
    }

    public function test_a_map_filtered_or_partitioned_tests_each_entry(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: 'a', value: 1), ImmutableMapEntry::of(key: 'b', value: 2), ImmutableMapEntry::of(key: 'c', value: 3)]);
        $passes = static fn (ImmutableMapEntry $entry): bool => $entry->key !== 'a' && $entry->value < 3;

        $partition = ImmutableMap::partition($map, $passes);

        $this->assertSame(['b'], ImmutableMap::filter($map, $passes)->keys()->toArray());
        $this->assertSame(['b'], $partition->passing->keys()->toArray());
        $this->assertSame(['a', 'c'], $partition->rest->keys()->toArray());
    }

    public function test_some_or_every_entry_of_a_map_passes(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: 'a', value: 1), ImmutableMapEntry::of(key: 'b', value: 2)]);

        $this->assertTrue(ImmutableMap::some($map, static fn (ImmutableMapEntry $entry): bool => $entry->value === 2));
        $this->assertFalse(ImmutableMap::some($map, static fn (ImmutableMapEntry $entry): bool => $entry->value === 3));
        $this->assertTrue(ImmutableMap::every($map, static fn (ImmutableMapEntry $entry): bool => $entry->value > 0));
        $this->assertFalse(ImmutableMap::every($map, static fn (ImmutableMapEntry $entry): bool => $entry->value > 1));
        $this->assertFalse(ImmutableMap::some(ImmutableMap::empty(), static fn (): bool => true));
        $this->assertTrue(ImmutableMap::every(ImmutableMap::empty(), static fn (): bool => false));
    }

    public function test_an_operation_passes_a_function_the_entry_of_a_map_and_nothing_else(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: 'a', value: 1)]);

        $this->assertTrue(ImmutableMap::some($map, $this->isAlone(...)));
        $this->assertTrue(ImmutableMap::every($map, $this->isAlone(...)));
    }

    public function test_the_entries_of_a_map_that_pass_are_counted(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: 'a', value: 1), ImmutableMapEntry::of(key: 'b', value: 2), ImmutableMapEntry::of(key: 'c', value: 3)]);

        $this->assertSame(2, ImmutableMap::countWhere($map, static fn (ImmutableMapEntry $entry): bool => $entry->value > 1));
    }

    public function test_a_map_of_groups_holds_the_elements_that_give_each_key_in_order(): void
    {
        $groups = $this->succeeded(ImmutableMap::fromListGroupedBy(ImmutableList::fromArray(['b1', 'a1', 'b2']), static fn (string $text): Sku => Sku::of($text[0])));

        EqualityAssertion::assertEqual([Sku::of('b'), Sku::of('a')], $groups->keys()->toArray());
        EqualityAssertion::assertEqual([ImmutableList::fromArray(['b1', 'b2']), ImmutableList::fromArray(['a1'])], $groups->values()->toArray());
        EqualityAssertion::assertEqual(ImmutableList::fromArray(['a1']), ImmutableMap::get($groups, Sku::of('a')));
    }

    public function test_elements_that_give_a_key_with_no_key_of_its_own_make_no_map_of_groups(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotANumber),
            ImmutableMap::fromListGroupedBy(ImmutableList::fromArray([1]), static fn (int $n): Reading => Reading::of(NAN)),
        );
    }

    public function test_a_map_from_a_list_indexed_by_a_key_holds_each_element_under_its_key(): void
    {
        $byText = $this->succeeded(ImmutableMap::fromListIndexedBy(ImmutableList::fromArray([1, 2]), static fn (int $n): Sku => Sku::of('n' . $n)));

        EqualityAssertion::assertEqual([Sku::of('n1'), Sku::of('n2')], $byText->keys()->toArray());
        $this->assertSame([1, 2], $byText->values()->toArray());
    }

    public function test_a_list_with_two_elements_under_one_key_makes_no_map(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(ImmutableMapError::DuplicateKey),
            ImmutableMap::fromListIndexedBy(ImmutableList::fromArray([1, 2]), static fn (int $n): string => 'same'),
        );
    }

    public function test_a_map_is_empty_when_it_holds_no_key(): void
    {
        $this->assertTrue(ImmutableMap::empty()->isEmpty());
        $this->assertFalse($this->map([ImmutableMapEntry::of(key: 'a', value: null)])->isEmpty());
    }

    public function test_a_map_with_all_of_another_has_the_others_value_under_a_key_both_hold(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 1), ImmutableMapEntry::of(key: Sku::of('B2'), value: 2)]);
        $other = $this->map([ImmutableMapEntry::of(key: Sku::of('C3'), value: 30), ImmutableMapEntry::of(key: Sku::of('A1'), value: 10)]);

        $with = ImmutableMap::withAll($map, $other);

        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')], $with->keys()->toArray());
        $this->assertSame([10, 2, 30], $with->values()->toArray());
    }

    public function test_two_maps_merged_combine_the_two_values_under_a_key_both_hold(): void
    {
        $map = $this->map([ImmutableMapEntry::of(Sku::of('A1'), 'a'), ImmutableMapEntry::of(Sku::of('B2'), 'b')]);
        $other = $this->map([ImmutableMapEntry::of(key: Sku::of('C3'), value: 3), ImmutableMapEntry::of(key: Sku::of('A1'), value: 1)]);

        $merged = ImmutableMap::merge($map, $other, static fn (string $held, int $added): string => $held . $added);

        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2'), Sku::of('C3')], $merged->keys()->toArray());
        $this->assertSame(['a1', 'b', 3], $merged->values()->toArray());
    }

    public function test_a_map_with_its_values_mapped_by_a_function_that_can_fail_is_the_map_or_the_first_failure(): void
    {
        $under = static fn (int $n): Success|Failure => match (true) {
            $n < 10 => Success::of('n' . $n),
            $n < 20 => Failure::of(KeyError::NotANumber),
            default => Failure::of(KeyError::NotAValue),
        };

        EqualityAssertion::assertEqual(
            Success::of($this->map([ImmutableMapEntry::of('a', 'n1'), ImmutableMapEntry::of('b', 'n2')])),
            ImmutableMap::mapValuesOrFail($this->map([ImmutableMapEntry::of(key: 'a', value: 1), ImmutableMapEntry::of(key: 'b', value: 2)]), $under),
        );
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotANumber),
            ImmutableMap::mapValuesOrFail($this->map([ImmutableMapEntry::of(key: 'a', value: 1), ImmutableMapEntry::of(key: 'b', value: 11), ImmutableMapEntry::of(key: 'c', value: 21)]), $under),
        );
    }

    /**
     * @param  ImmutableMapEntry<string, int>  $entry
     */
    private function isAlone(ImmutableMapEntry $entry, string ...$more): bool
    {
        return $entry->value === 1 && $more === [];
    }

    /**
     * @template K of Value|UnitEnum|string|int
     * @template V
     *
     * @param  list<ImmutableMapEntry<K, V>>  $entries
     * @return ImmutableMap<K, V>
     */
    private function map(array $entries): ImmutableMap
    {
        return $this->succeeded(ImmutableMap::fromEntries(ImmutableList::fromArray($entries)));
    }

    /**
     * Takes a map keyed by a sealed union, which a map keyed by one of its variants is.
     *
     * @param  ImmutableMap<Shape, string>  $byShape
     */
    private function sizeOfMapByShape(ImmutableMap $byShape): int
    {
        return $byShape->size();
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
