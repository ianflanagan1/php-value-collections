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
use PHPUnit\Framework\TestCase;
use UnitEnum;

final class ImmutableMapTest extends TestCase
{
    public function test_an_empty_map_holds_nothing(): void
    {
        $this->assertSame(0, ImmutableMap::empty()->size());
        $this->assertSame([], ImmutableMap::empty()->entries()->items);
        $this->assertSame([], ImmutableMap::empty()->keys()->items);
        $this->assertSame([], ImmutableMap::empty()->values()->items);
        $this->assertFalse(ImmutableMap::empty()->has('a'));
    }

    public function test_a_map_from_no_entries_equals_the_empty_map(): void
    {
        EqualityAssertion::assertEqual(ImmutableMap::empty(), $this->map(ImmutableMap::empty()->entries()->items));
    }

    public function test_a_map_from_entries_holds_each_value_under_its_key(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5)],
        );

        $this->assertSame(2, $map->size());
        $this->assertSame(3, $map->get(Sku::of('A1')));
        $this->assertSame(5, $map->get(Sku::of('B2')));
    }

    public function test_a_map_finds_a_key_equal_to_the_one_asked_for_whichever_instance_it_is(): void
    {
        $held = Money::of(minorUnits: 500, currency: Currency::Eur);
        $map = $this->map([ImmutableMapEntry::of($held, 'five euros')]);

        $this->assertTrue($map->has($held));
        $this->assertTrue($map->has(Money::of(minorUnits: 500, currency: Currency::Eur)));
        $this->assertSame(
            'five euros',
            $map->get(Money::of(minorUnits: 500, currency: Currency::Eur)),
        );
    }

    public function test_a_map_gives_nothing_for_a_key_it_does_not_hold(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]);

        $this->assertFalse($map->has(Sku::of('B2')));
        $this->assertNull($map->get(Sku::of('B2')));
        $this->assertFalse($map->has('A1'));
        $this->assertNull($map->get('A1'));
    }

    public function test_a_map_tells_a_key_that_is_a_string_of_digits_from_the_integer_and_from_another_spelling_of_the_number(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of('42', 'text'), ImmutableMapEntry::of(key: 42, value: 'number'), ImmutableMapEntry::of(
                key: '007',
                value: 'agent',
            )],
        );

        $this->assertSame('text', $map->get('42'));
        $this->assertSame('number', $map->get(42));
        $this->assertSame('agent', $map->get('007'));
        $this->assertNull($map->get('7'));
        $this->assertNull($map->get(7));
        $this->assertSame(
            ['42', 42, '007'],
            $map->keys()->items,
        );
    }

    public function test_a_map_is_keyed_by_enum_cases(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of(key: Currency::Eur, value: 100), ImmutableMapEntry::of(
                key: Currency::Usd,
                value: 110,
            )],
        );

        $this->assertSame(110, $map->get(Currency::Usd));
        $this->assertNull($map->get('USD'));
    }

    public function test_a_map_holding_null_under_a_key_has_the_key(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of(key: Sku::of('A1'), value: null), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5)],
        );

        $this->assertTrue($map->has(Sku::of('A1')));
        $this->assertNull($map->get(Sku::of('A1')));
        $this->assertFalse($map->has(Sku::of('C3')));
        $this->assertNull($map->get(Sku::of('C3')));
    }

    public function test_a_map_lists_its_keys_values_and_entries_in_the_order_the_keys_were_added(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of(key: Sku::of('C3'), value: 1), ImmutableMapEntry::of(key: Sku::of('A1'), value: 2), ImmutableMapEntry::of(
                key: Sku::of('B2'),
                value: 3,
            )],
        );

        EqualityAssertion::assertEqual(
            expected: [Sku::of('C3'), Sku::of('A1'), Sku::of('B2')],
            actual: $map->keys()->items,
        );
        $this->assertSame(
            [1, 2, 3],
            $map->values()->items,
        );
        EqualityAssertion::assertEqual(
            expected: [ImmutableMapEntry::of(key: Sku::of('C3'), value: 1), ImmutableMapEntry::of(key: Sku::of('A1'), value: 2), ImmutableMapEntry::of(
                key: Sku::of('B2'),
                value: 3,
            )],
            actual: $map->entries()->items,
        );
    }

    public function test_two_entries_with_equal_keys_make_no_map(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(ImmutableMapError::DuplicateKey),
            actual: ImmutableMap::fromEntries(ImmutableList::fromArray(
                [ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(
                    key: Sku::of('B2'),
                    value: 5,
                ), ImmutableMapEntry::of(key: Sku::of('A1'), value: 7)],
            )),
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(ImmutableMapError::DuplicateKey),
            actual: ImmutableMap::fromEntries(ImmutableList::fromArray(
                [ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(
                    key: Sku::of('A1'),
                    value: 3,
                )],
            )),
        );
    }

    public function test_two_maps_with_the_same_keys_and_equal_values_are_equal_in_whatever_order_each_was_filled(): void
    {
        EqualityAssertion::assertEqual(
            expected: $this->map(
                [ImmutableMapEntry::of(
                    key: Sku::of('A1'),
                    value: Money::of(minorUnits: 500, currency: Currency::Eur),
                ), ImmutableMapEntry::of(
                    key: Sku::of('B2'),
                    value: Money::of(minorUnits: 120, currency: Currency::Eur),
                )],
            ),
            actual: $this->map(
                [ImmutableMapEntry::of(
                    key: Sku::of('B2'),
                    value: Money::of(minorUnits: 120, currency: Currency::Eur),
                ), ImmutableMapEntry::of(
                    key: Sku::of('A1'),
                    value: Money::of(minorUnits: 500, currency: Currency::Eur),
                )],
            ),
        );
    }

    public function test_two_maps_that_differ_in_one_key_or_one_value_differ(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5)],
        );

        $this->assertFalse(Equality::equal(
            a: $map,
            b: $this->map(
                [ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(
                    key: Sku::of('B2'),
                    value: 6,
                )],
            ),
        ));
        $this->assertFalse(Equality::equal(
            a: $map,
            b: $this->map(
                [ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(
                    key: Sku::of('C3'),
                    value: 5,
                )],
            ),
        ));
        $this->assertFalse(Equality::equal(
            a: $map,
            b: $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]),
        ));
        $this->assertFalse(Equality::equal(
            a: $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]),
            b: $map,
        ));
        $this->assertFalse(Equality::equal(
            a: $this->map([ImmutableMapEntry::of(key: 1, value: 'a')]),
            b: $this->map([ImmutableMapEntry::of('1', 'a')]),
        ));
        $this->assertFalse(Equality::equal(
            a: $this->map([ImmutableMapEntry::of(key: 'a', value: 1)]),
            b: $this->map([ImmutableMapEntry::of('a', '1')]),
        ));
    }

    public function test_a_map_with_a_new_key_holds_its_value_after_the_others(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]);

        $with = $this->succeeded($map->with(key: Sku::of('B2'), value: 5));
        $this->assertSame(5, $with->get(Sku::of('B2')));
        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('B2')],
            actual: $with->keys()->items,
        );
    }

    public function test_adding_a_key_leaves_the_map_it_was_added_to_as_it_was(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]);

        $with = $this->succeeded($map->with(key: Sku::of('B2'), value: 5));

        $this->assertSame(2, $with->size());
        $this->assertFalse($map->has(Sku::of('B2')));
        $this->assertSame(1, $map->size());
    }

    public function test_a_map_with_a_key_it_already_holds_has_the_new_value_under_it_in_the_keys_place(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5), ImmutableMapEntry::of(
                key: Sku::of('C3'),
                value: 7,
            )],
        );

        $with = $this->succeeded($map->with(key: Sku::of('A1'), value: 4));
        $this->assertSame(3, $with->size());
        $this->assertSame(4, $with->get(Sku::of('A1')));
        $this->assertSame(
            [4, 5, 7],
            $with->values()->items,
        );
        $this->assertSame(3, $map->get(Sku::of('A1')));
    }

    public function test_the_empty_map_with_a_key_holds_its_value(): void
    {
        $with = $this->succeeded(ImmutableMap::empty()->with(key: Sku::of('A1'), value: 3));
        EqualityAssertion::assertEqual(
            expected: $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]),
            actual: $with,
        );
    }

    public function test_a_map_without_a_key_holds_the_rest_in_their_order(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5), ImmutableMapEntry::of(
                key: Sku::of('C3'),
                value: 7,
            )],
        );

        $without = $map->without(Sku::of('B2'));

        $this->assertFalse($without->has(Sku::of('B2')));
        $this->assertSame(
            [3, 7],
            $without->values()->items,
        );
        $this->assertSame(3, $map->size());
    }

    public function test_a_map_without_a_key_it_does_not_hold_equals_the_map(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: Sku::of('A1'), value: 3)]);

        EqualityAssertion::assertEqual($map, $map->without(Sku::of('B2')));
        EqualityAssertion::assertEqual(ImmutableMap::empty(), ImmutableMap::empty()->without(Sku::of('B2')));
    }

    public function test_a_map_keyed_by_one_variant_is_a_map_keyed_by_its_sealed_union(): void
    {
        $byCircle = $this->map([ImmutableMapEntry::of(Circle::of(3), 'round')]);

        $byShape = $this->succeeded($byCircle->with(Square::of(3), 'square'));
        $this->assertSame(2, $this->sizeOfMapByShape($byShape));
        $this->assertSame(1, $this->sizeOfMapByShape($byCircle));
        $this->assertSame(0, $this->sizeOfMapByShape(ImmutableMap::empty()));
    }

    public function test_a_maps_values_need_no_key(): void
    {
        $date = new DateTimeImmutable('2026-01-01');
        $map = $this->map(
            [ImmutableMapEntry::of('opens', $date), ImmutableMapEntry::of('level', NAN), ImmutableMapEntry::of(
                key: 'readings',
                value: [1.5, 2.5],
            )],
        );

        $this->assertSame($date, $map->get('opens'));
        $this->assertSame(
            [1.5, 2.5],
            $map->get('readings'),
        );
        $this->assertSame(3, $map->size());
    }

    public function test_an_entry_whose_key_holds_an_object_that_is_no_value_makes_no_map(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotAValue),
            actual: ImmutableMap::fromEntries(ImmutableList::fromArray(
                [ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(
                    key: Box::of(new DateTimeImmutable('2026-01-01')),
                    value: 5,
                )],
            )),
        );
    }

    public function test_an_entry_whose_key_holds_a_float_that_is_not_a_number_makes_no_map(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: ImmutableMap::fromEntries(ImmutableList::fromArray(
                [ImmutableMapEntry::of(key: Reading::of(NAN), value: 3)],
            )),
        );
    }

    public function test_a_map_does_not_take_a_key_that_has_no_key_of_its_own(): void
    {
        $map = $this->map([ImmutableMapEntry::of(Reading::of(1.5), 'low')]);

        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: $map->with(Reading::of(NAN), 'none'),
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotAValue),
            actual: $map->with(Box::of(new DateTimeImmutable('2026-01-01')), 'booked'),
        );
        $this->assertSame(1, $map->size());
    }

    public function test_a_map_holds_nothing_under_a_value_that_has_no_key_since_it_equals_no_key_of_the_map(): void
    {
        $map = $this->map([ImmutableMapEntry::of(Reading::of(1.5), 'low')]);

        $this->assertFalse($map->has(Reading::of(NAN)));
        $this->assertNull($map->get(Reading::of(NAN)));
        $this->assertFalse($map->has(Box::of(new DateTimeImmutable('2026-01-01'))));
        EqualityAssertion::assertEqual($map, $map->without(Reading::of(NAN)));
    }

    public function test_a_map_with_its_values_mapped_has_the_same_keys(): void
    {
        $mapped = $this->map(
            [ImmutableMapEntry::of(key: Sku::of('A1'), value: 3), ImmutableMapEntry::of(key: Sku::of('B2'), value: 5)],
        )->mapValues(static fn (int $n): string => 'n' . $n);

        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('B2')],
            actual: $mapped->keys()->items,
        );
        $this->assertSame(
            ['n3', 'n5'],
            $mapped->values()->items,
        );
        $this->assertSame('n5', $mapped->get(Sku::of('B2')));
    }

    public function test_a_map_filtered_or_partitioned_tests_each_entry(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of(key: 'a', value: 1), ImmutableMapEntry::of(key: 'b', value: 2), ImmutableMapEntry::of(
                key: 'c',
                value: 3,
            )],
        );
        $passes = static fn (ImmutableMapEntry $entry): bool => $entry->key !== 'a' && $entry->value < 3;

        $partition = $map->partition($passes);

        $this->assertSame(['b'], $map->filter($passes)->keys()->items);
        $this->assertSame(['b'], $partition->passing->keys()->items);
        $this->assertSame(
            ['a', 'c'],
            $partition->rest->keys()->items,
        );
    }

    public function test_some_or_every_entry_of_a_map_passes(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: 'a', value: 1), ImmutableMapEntry::of(key: 'b', value: 2)]);

        $this->assertTrue($map->some(static fn (ImmutableMapEntry $entry): bool => $entry->value === 2));
        $this->assertFalse($map->some(static fn (ImmutableMapEntry $entry): bool => $entry->value === 3));
        $this->assertTrue($map->every(static fn (ImmutableMapEntry $entry): bool => $entry->value > 0));
        $this->assertFalse($map->every(static fn (ImmutableMapEntry $entry): bool => $entry->value > 1));
        $this->assertFalse(ImmutableMap::empty()->some(static fn (): bool => true));
        $this->assertTrue(ImmutableMap::empty()->every(static fn (): bool => false));
    }

    public function test_an_operation_passes_a_function_the_entry_of_a_map_and_nothing_else(): void
    {
        $map = $this->map([ImmutableMapEntry::of(key: 'a', value: 1)]);

        $this->assertTrue($map->some($this->isAlone(...)));
        $this->assertTrue($map->every($this->isAlone(...)));
    }

    public function test_the_entries_of_a_map_that_pass_are_counted(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of(key: 'a', value: 1), ImmutableMapEntry::of(key: 'b', value: 2), ImmutableMapEntry::of(
                key: 'c',
                value: 3,
            )],
        );

        $this->assertSame(2, $map->countWhere(static fn (ImmutableMapEntry $entry): bool => $entry->value > 1));
    }

    public function test_a_map_of_groups_holds_the_elements_that_give_each_key_in_order(): void
    {
        $groups = $this->succeeded(ImmutableMap::fromListGroupedBy(
            list: ImmutableList::fromArray(['b1', 'a1', 'b2']),
            keyOf: static fn (string $text): Sku => Sku::of($text[0]),
        ));

        EqualityAssertion::assertEqual(
            expected: [Sku::of('b'), Sku::of('a')],
            actual: $groups->keys()->items,
        );
        EqualityAssertion::assertEqual(
            expected: [ImmutableList::fromArray(['b1', 'b2']), ImmutableList::fromArray(['a1'])],
            actual: $groups->values()->items,
        );
        EqualityAssertion::assertEqual(ImmutableList::fromArray(['a1']), $groups->get(Sku::of('a')));
    }

    public function test_elements_that_give_a_key_with_no_key_of_its_own_make_no_map_of_groups(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: ImmutableMap::fromListGroupedBy(
                list: ImmutableList::fromArray([1]),
                keyOf: static fn (int $n): Reading => Reading::of(NAN),
            ),
        );
    }

    public function test_a_map_from_a_list_indexed_by_a_key_holds_each_element_under_its_key(): void
    {
        $byText = $this->succeeded(ImmutableMap::fromListIndexedBy(
            list: ImmutableList::fromArray([1, 2]),
            keyOf: static fn (int $n): Sku => Sku::of('n' . $n),
        ));

        EqualityAssertion::assertEqual(
            expected: [Sku::of('n1'), Sku::of('n2')],
            actual: $byText->keys()->items,
        );
        $this->assertSame(
            [1, 2],
            $byText->values()->items,
        );
    }

    public function test_a_list_with_two_elements_under_one_key_makes_no_map(): void
    {
        EqualityAssertion::assertEqual(
            expected: Failure::of(ImmutableMapError::DuplicateKey),
            actual: ImmutableMap::fromListIndexedBy(
                list: ImmutableList::fromArray([1, 2]),
                keyOf: static fn (int $n): string => 'same',
            ),
        );
    }

    public function test_a_map_is_empty_when_it_holds_no_key(): void
    {
        $this->assertTrue(ImmutableMap::empty()->isEmpty());
        $this->assertFalse($this->map([ImmutableMapEntry::of(key: 'a', value: null)])->isEmpty());
    }

    public function test_a_map_with_all_of_another_has_the_others_value_under_a_key_both_hold(): void
    {
        $map = $this->map(
            [ImmutableMapEntry::of(key: Sku::of('A1'), value: 1), ImmutableMapEntry::of(key: Sku::of('B2'), value: 2)],
        );
        $other = $this->map(
            [ImmutableMapEntry::of(key: Sku::of('C3'), value: 30), ImmutableMapEntry::of(key: Sku::of('A1'), value: 10)],
        );

        $with = $map->withAll($other);

        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('B2'), Sku::of('C3')],
            actual: $with->keys()->items,
        );
        $this->assertSame(
            [10, 2, 30],
            $with->values()->items,
        );
    }

    public function test_two_maps_merged_combine_the_two_values_under_a_key_both_hold(): void
    {
        $map = $this->map([ImmutableMapEntry::of(Sku::of('A1'), 'a'), ImmutableMapEntry::of(Sku::of('B2'), 'b')]);
        $other = $this->map(
            [ImmutableMapEntry::of(key: Sku::of('C3'), value: 3), ImmutableMapEntry::of(key: Sku::of('A1'), value: 1)],
        );

        $merged = $map->merge(
            other: $other,
            combine: static fn (string $held, int $added): string => $held . $added,
        );

        EqualityAssertion::assertEqual(
            expected: [Sku::of('A1'), Sku::of('B2'), Sku::of('C3')],
            actual: $merged->keys()->items,
        );
        $this->assertSame(
            ['a1', 'b', 3],
            $merged->values()->items,
        );
    }

    public function test_a_map_with_its_values_mapped_by_a_function_that_can_fail_is_the_map_or_the_first_failure(): void
    {
        $under = static fn (int $n): Success|Failure => match (true) {
            $n < 10 => Success::of('n' . $n),
            $n < 20 => Failure::of(KeyError::NotANumber),
            default => Failure::of(KeyError::NotAValue),
        };

        EqualityAssertion::assertEqual(
            expected: Success::of($this->map([ImmutableMapEntry::of('a', 'n1'), ImmutableMapEntry::of('b', 'n2')])),
            actual: $this->map([ImmutableMapEntry::of(key: 'a', value: 1), ImmutableMapEntry::of(key: 'b', value: 2)])->mapValuesOrFail(
                $under,
            ),
        );
        EqualityAssertion::assertEqual(
            expected: Failure::of(KeyError::NotANumber),
            actual: $this->map(
                [ImmutableMapEntry::of(key: 'a', value: 1), ImmutableMapEntry::of(key: 'b', value: 11), ImmutableMapEntry::of(
                    key: 'c',
                    value: 21,
                )],
            )->mapValuesOrFail($under),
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
