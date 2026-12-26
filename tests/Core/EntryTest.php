<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests\Core;

use IanFlanagan\PhpValueCollections\Core\Entry;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Sku;
use IanFlanagan\PhpValueEquality\Core\Equality;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;

final class EntryTest extends TestCase
{
    public function test_an_entry_holds_its_key_and_its_value(): void
    {
        $entry = Entry::of(key: Sku::of('A1'), value: 3);

        EqualityAssertion::assertEqual(Sku::of('A1'), $entry->key);
        $this->assertSame(3, $entry->value);
    }

    public function test_two_entries_with_equal_keys_and_equal_values_are_equal(): void
    {
        EqualityAssertion::assertEqual(Entry::of(Sku::of('A1'), [3, 5]), Entry::of(Sku::of('A1'), [3, 5]));
    }

    public function test_two_entries_that_differ_in_the_key_or_the_value_differ(): void
    {
        $this->assertFalse(Equality::equal(Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Sku::of('B2'), value: 3)));
        $this->assertFalse(Equality::equal(Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: Sku::of('A1'), value: 5)));
        $this->assertFalse(Equality::equal(Entry::of(key: Sku::of('A1'), value: 3), Entry::of(key: 'A1', value: 3)));
    }
}
