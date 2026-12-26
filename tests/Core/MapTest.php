<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests\Core;

use DateTimeImmutable;
use IanFlanagan\PhpResultObject\Core\Failure;
use IanFlanagan\PhpResultObject\Core\ResultErrorInterface;
use IanFlanagan\PhpResultObject\Core\Results;
use IanFlanagan\PhpResultObject\Core\ResultUnion;
use IanFlanagan\PhpResultObject\Core\Value;
use IanFlanagan\PhpValueCollections\Core\Entry;
use IanFlanagan\PhpValueCollections\Core\Map;
use IanFlanagan\PhpValueCollections\Core\MapError;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Appointment;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Circle;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Currency;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Money;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Reading;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Shape;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Sku;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Square;
use IanFlanagan\PhpValueEquality\Core\Equality;
use IanFlanagan\PhpValueEquality\Core\KeyError;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;
use UnitEnum;

final class MapTest extends TestCase
{
    public function test_an_empty_map_holds_nothing(): void
    {
        $this->assertSame(0, Map::empty()->size());
        $this->assertSame([], Map::empty()->entries());
        $this->assertSame([], Map::empty()->keys());
        $this->assertSame([], Map::empty()->values());
        $this->assertFalse(Map::empty()->has('a'));
    }

    public function test_a_map_from_no_entries_equals_the_empty_map(): void
    {
        EqualityAssertion::assertEqual(Map::empty(), $this->map(Map::empty()->entries()));
    }

    public function test_a_map_from_entries_holds_each_value_under_its_key(): void
    {
        $map = $this->map([Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Sku::of('B2'), value: 5)]);

        $this->assertSame(2, $map->size());
        $this->assertSame(3, $map->get(Sku::of('A1')));
        $this->assertSame(5, $map->get(Sku::of('B2')));
    }

    public function test_a_map_finds_a_key_equal_to_the_one_asked_for_whichever_instance_it_is(): void
    {
        $held = Money::of(minorUnits: 500, currency: Currency::Eur);
        $map = $this->map([Entry::of($held, 'five euros')]);

        $this->assertTrue($map->has($held));
        $this->assertTrue($map->has(Money::of(minorUnits: 500, currency: Currency::Eur)));
        $this->assertSame('five euros', $map->get(Money::of(minorUnits: 500, currency: Currency::Eur)));
    }

    public function test_a_map_gives_nothing_for_a_key_it_does_not_hold(): void
    {
        $map = $this->map([Entry::of(key: Sku::of('A1'), value: 3)]);

        $this->assertFalse($map->has(Sku::of('B2')));
        $this->assertNull($map->get(Sku::of('B2')));
        $this->assertFalse($map->has('A1'));
        $this->assertNull($map->get('A1'));
    }

    public function test_a_map_tells_a_key_that_is_a_string_of_digits_from_the_integer_and_from_another_spelling_of_the_number(): void
    {
        $map = $this->map([Entry::of('42', 'text'), Entry::of(key: 42, value: 'number'), Entry::of('007', 'agent')]);

        $this->assertSame('text', $map->get('42'));
        $this->assertSame('number', $map->get(key: 42));
        $this->assertSame('agent', $map->get('007'));
        $this->assertNull($map->get('7'));
        $this->assertNull($map->get(key: 7));
        $this->assertSame(['42', 42, '007'], $map->keys());
    }

    public function test_a_map_is_keyed_by_enum_cases(): void
    {
        $map = $this->map([Entry::of(key: Currency::Eur, value: 100), Entry::of(key: Currency::Usd, value: 110)]);

        $this->assertSame(110, $map->get(Currency::Usd));
        $this->assertNull($map->get('USD'));
    }

    public function test_a_map_holding_null_under_a_key_has_the_key(): void
    {
        $map = $this->map([Entry::of(key: Sku::of('A1'), value: null), Entry::of(key: Sku::of('B2'), value: 5)]);

        $this->assertTrue($map->has(Sku::of('A1')));
        $this->assertNull($map->get(Sku::of('A1')));
        $this->assertFalse($map->has(Sku::of('C3')));
        $this->assertNull($map->get(Sku::of('C3')));
    }

    public function test_a_map_lists_its_keys_values_and_entries_in_the_order_the_keys_were_added(): void
    {
        $map = $this->map([Entry::of(key: Sku::of('C3'), value: 1), Entry::of(key: Sku::of('A1'), value: 2), Entry::of(key: Sku::of('B2'), value: 3)]);

        EqualityAssertion::assertEqual([Sku::of('C3'), Sku::of('A1'), Sku::of('B2')], $map->keys());
        $this->assertSame([1, 2, 3], $map->values());
        EqualityAssertion::assertEqual(
            [Entry::of(key: Sku::of('C3'), value: 1), Entry::of(key: Sku::of('A1'), value: 2), Entry::of(key: Sku::of('B2'), value: 3)],
            $map->entries(),
        );
    }

    public function test_two_entries_with_equal_keys_make_no_map(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(MapError::DuplicateKey),
            Map::fromEntries([Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Sku::of('B2'), value: 5), Entry::of(key: Sku::of('A1'), value: 7)]),
        );
        EqualityAssertion::assertEqual(
            Failure::of(MapError::DuplicateKey),
            Map::fromEntries([Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Sku::of('A1'), value: 3)]),
        );
    }

    public function test_two_maps_with_the_same_keys_and_equal_values_are_equal_in_whatever_order_each_was_filled(): void
    {
        EqualityAssertion::assertEqual(
            $this->map([Entry::of(Sku::of('A1'), Money::of(minorUnits: 500, currency: Currency::Eur)), Entry::of(Sku::of('B2'), Money::of(minorUnits: 120, currency: Currency::Eur))]),
            $this->map([Entry::of(Sku::of('B2'), Money::of(minorUnits: 120, currency: Currency::Eur)), Entry::of(Sku::of('A1'), Money::of(minorUnits: 500, currency: Currency::Eur))]),
        );
    }

    public function test_two_maps_that_differ_in_one_key_or_one_value_differ(): void
    {
        $map = $this->map([Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Sku::of('B2'), value: 5)]);

        $this->assertFalse(Equality::equal($map, $this->map([Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Sku::of('B2'), value: 6)])));
        $this->assertFalse(Equality::equal($map, $this->map([Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Sku::of('C3'), value: 5)])));
        $this->assertFalse(Equality::equal($map, $this->map([Entry::of(key: Sku::of('A1'), value: 3)])));
        $this->assertFalse(Equality::equal($this->map([Entry::of(key: Sku::of('A1'), value: 3)]), $map));
        $this->assertFalse(Equality::equal($this->map([Entry::of(key: 1, value: 'a')]), $this->map([Entry::of('1', 'a')])));
        $this->assertFalse(Equality::equal($this->map([Entry::of(key: 'a', value: 1)]), $this->map([Entry::of('a', '1')])));
    }

    public function test_a_map_with_a_new_key_holds_its_value_after_the_others(): void
    {
        $map = $this->map([Entry::of(key: Sku::of('A1'), value: 3)]);

        $with = $this->succeeded($map->with(key: Sku::of('B2'), value: 5));
        $this->assertSame(5, $with->get(Sku::of('B2')));
        EqualityAssertion::assertEqual([Sku::of('A1'), Sku::of('B2')], $with->keys());
    }

    public function test_adding_a_key_leaves_the_map_it_was_added_to_as_it_was(): void
    {
        $map = $this->map([Entry::of(key: Sku::of('A1'), value: 3)]);

        $with = $this->succeeded($map->with(key: Sku::of('B2'), value: 5));
        $this->assertFalse($map->has(Sku::of('B2')));
        $this->assertSame(1, $map->size());
    }

    public function test_a_map_with_a_key_it_already_holds_has_the_new_value_under_it_in_the_keys_place(): void
    {
        $map = $this->map([Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Sku::of('B2'), value: 5), Entry::of(key: Sku::of('C3'), value: 7)]);

        $with = $this->succeeded($map->with(key: Sku::of('A1'), value: 4));
        $this->assertSame(3, $with->size());
        $this->assertSame(4, $with->get(Sku::of('A1')));
        $this->assertSame([4, 5, 7], $with->values());
        $this->assertSame(3, $map->get(Sku::of('A1')));
    }

    public function test_the_empty_map_with_a_key_holds_its_value(): void
    {
        $with = $this->succeeded(Map::empty()->with(key: Sku::of('A1'), value: 3));
        EqualityAssertion::assertEqual($this->map([Entry::of(key: Sku::of('A1'), value: 3)]), $with);
    }

    public function test_a_map_without_a_key_holds_the_rest_in_their_order(): void
    {
        $map = $this->map([Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Sku::of('B2'), value: 5), Entry::of(key: Sku::of('C3'), value: 7)]);

        $without = $map->without(Sku::of('B2'));

        $this->assertFalse($without->has(Sku::of('B2')));
        $this->assertSame([3, 7], $without->values());
        $this->assertSame(3, $map->size());
    }

    public function test_a_map_without_a_key_it_does_not_hold_equals_the_map(): void
    {
        $map = $this->map([Entry::of(key: Sku::of('A1'), value: 3)]);

        EqualityAssertion::assertEqual($map, $map->without(Sku::of('B2')));
        EqualityAssertion::assertEqual(Map::empty(), Map::empty()->without(Sku::of('B2')));
    }

    public function test_a_map_keyed_by_one_variant_is_a_map_keyed_by_its_sealed_union(): void
    {
        $byCircle = $this->map([Entry::of(Circle::of(size: 3), 'round')]);

        $byShape = $this->succeeded($byCircle->with(Square::of(size: 3), 'square'));
        $this->assertSame(2, $this->sizeOfMapByShape($byShape));
        $this->assertSame(1, $this->sizeOfMapByShape($byCircle));
        $this->assertSame(0, $this->sizeOfMapByShape(Map::empty()));
    }

    public function test_a_maps_values_need_no_key(): void
    {
        $date = new DateTimeImmutable('2026-01-01');
        $map = $this->map([Entry::of('opens', $date), Entry::of('level', NAN), Entry::of('readings', [1.5, 2.5])]);

        $this->assertSame($date, $map->get('opens'));
        $this->assertSame([1.5, 2.5], $map->get('readings'));
        $this->assertSame(3, $map->size());
    }

    public function test_an_entry_whose_key_holds_an_object_that_is_no_value_makes_no_map(): void
    {
        EqualityAssertion::assertEqual(
            Failure::of(KeyError::NotAValue),
            Map::fromEntries([Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Appointment::at(new DateTimeImmutable('2026-01-01')), value: 5)]),
        );
    }

    public function test_an_entry_whose_key_holds_a_float_that_is_not_a_number_makes_no_map(): void
    {
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), Map::fromEntries([Entry::of(key: Reading::of(NAN), value: 3)]));
    }

    public function test_a_map_does_not_take_a_key_that_has_no_key_of_its_own(): void
    {
        $map = $this->map([Entry::of(Reading::of(level: 1.5), 'low')]);

        EqualityAssertion::assertEqual(Failure::of(KeyError::NotANumber), $map->with(Reading::of(NAN), 'none'));
        EqualityAssertion::assertEqual(Failure::of(KeyError::NotAValue), $map->with(Appointment::at(new DateTimeImmutable('2026-01-01')), 'booked'));
        $this->assertSame(1, $map->size());
    }

    public function test_a_map_holds_nothing_under_a_value_that_has_no_key_since_it_equals_no_key_of_the_map(): void
    {
        $map = $this->map([Entry::of(Reading::of(level: 1.5), 'low')]);

        $this->assertFalse($map->has(Reading::of(NAN)));
        $this->assertNull($map->get(Reading::of(NAN)));
        $this->assertFalse($map->has(Appointment::at(new DateTimeImmutable('2026-01-01'))));
        EqualityAssertion::assertEqual($map, $map->without(Reading::of(NAN)));
    }

    /**
     * @template K of Value|UnitEnum|string|int
     * @template V
     *
     * @param  list<Entry<K, V>>  $entries
     * @return Map<K, V>
     */
    private function map(array $entries): Map
    {
        return $this->succeeded(Map::fromEntries($entries));
    }

    /**
     * Takes a map keyed by a sealed union, which a map keyed by one of its variants is.
     *
     * @param  Map<Shape, string>  $byShape
     */
    private function sizeOfMapByShape(Map $byShape): int
    {
        return $byShape->size();
    }

    /**
     * The value the result holds, failing the test when it holds none.
     *
     * @template T of Value|UnitEnum|array<array-key, mixed>|string|int|float|bool|null
     *
     * @param  ResultUnion<T, ResultErrorInterface>  $result
     * @return T
     */
    private function succeeded(ResultUnion $result): Value|UnitEnum|array|string|int|float|bool|null
    {
        if (! Results::isSuccess($result)) {
            $this->fail('Expected a success.');
        }

        return $result->value;
    }
}
