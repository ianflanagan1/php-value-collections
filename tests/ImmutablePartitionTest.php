<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use IanFlanagan\PhpValueCollections\ImmutableList;
use IanFlanagan\PhpValueCollections\ImmutablePartition;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;

final class ImmutablePartitionTest extends TestCase
{
    public function test_a_partition_holds_what_it_is_built_from(): void
    {
        $value = ImmutablePartition::of(ImmutableList::fromArray([1]), ImmutableList::fromArray([2]));

        $this->assertSame([1], $value->passing->items);
        $this->assertSame([2], $value->rest->items);
    }

    public function test_two_partitions_that_hold_equal_values_are_equal(): void
    {
        EqualityAssertion::assertEqual(
            expected: ImmutablePartition::of(ImmutableList::fromArray([1]), ImmutableList::fromArray([2])),
            actual: ImmutablePartition::of(ImmutableList::fromArray([1]), ImmutableList::fromArray([2])),
        );
    }
}
