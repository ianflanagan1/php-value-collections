<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use IanFlanagan\PhpValueCollections\ImmutableMapEntry;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Sku;
use IanFlanagan\PhpValueEquality\Equality;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;

final class ImmutableMapEntryTest extends TestCase
{
    public function test_an_entry_holds_its_key_and_its_value(): void
    {
        $entry = ImmutableMapEntry::of(key: Sku::of('A1'), value: 3);

        EqualityAssertion::assertEqual(Sku::of('A1'), $entry->key);
        $this->assertSame(3, $entry->value);
    }

    public function test_two_entries_with_equal_keys_and_equal_values_are_equal(): void
    {
        EqualityAssertion::assertEqual(
            expected: ImmutableMapEntry::of(
                key: Sku::of('A1'),
                value: [3, 5],
            ),
            actual: ImmutableMapEntry::of(
                key: Sku::of('A1'),
                value: [3, 5],
            ),
        );
    }

    public function test_two_entries_that_differ_in_the_key_or_the_value_differ(): void
    {
        $this->assertFalse(Equality::equal(
            a: ImmutableMapEntry::of(key: Sku::of('A1'), value: 3),
            b: ImmutableMapEntry::of(key: Sku::of('B2'), value: 3),
        ));
        $this->assertFalse(Equality::equal(
            a: ImmutableMapEntry::of(key: Sku::of('A1'), value: 3),
            b: ImmutableMapEntry::of(key: Sku::of('A1'), value: 5),
        ));
        $this->assertFalse(Equality::equal(
            a: ImmutableMapEntry::of(key: Sku::of('A1'), value: 3),
            b: ImmutableMapEntry::of(key: 'A1', value: 3),
        ));
    }
}
