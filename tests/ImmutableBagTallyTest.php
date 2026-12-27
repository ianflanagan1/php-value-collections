<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use IanFlanagan\PhpValueCollections\ImmutableBagTally;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Sku;
use IanFlanagan\PhpValueEquality\Equality;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;

final class ImmutableBagTallyTest extends TestCase
{
    public function test_a_tally_of_a_member_held_once_counts_one(): void
    {
        $tally = ImmutableBagTally::once(Sku::of('A1'));

        EqualityAssertion::assertEqual(Sku::of('A1'), $tally->member);
        $this->assertSame(1, $tally->count);
    }

    public function test_a_tally_plus_another_counts_its_member_as_many_times_as_both(): void
    {
        $twice = ImmutableBagTally::plus(ImmutableBagTally::once(Sku::of('A1')), ImmutableBagTally::once(Sku::of('A1')));
        $fiveTimes = ImmutableBagTally::plus(ImmutableBagTally::plus($twice, $twice), ImmutableBagTally::once(Sku::of('A1')));

        $this->assertSame(2, $twice->count);
        $this->assertSame(5, $fiveTimes->count);
        EqualityAssertion::assertEqual(Sku::of('A1'), $fiveTimes->member);
    }

    public function test_adding_to_a_tally_leaves_it_as_it_was(): void
    {
        $once = ImmutableBagTally::once(Sku::of('A1'));

        $twice = ImmutableBagTally::plus($once, $once);

        $this->assertSame(2, $twice->count);
        $this->assertSame(1, $once->count);
    }

    public function test_a_tally_with_one_fewer_counts_one_less(): void
    {
        $twice = ImmutableBagTally::plus(ImmutableBagTally::once(Sku::of('A1')), ImmutableBagTally::once(Sku::of('A1')));

        $fewer = ImmutableBagTally::oneFewer($twice);

        $this->assertInstanceOf(ImmutableBagTally::class, $fewer);
        EqualityAssertion::assertEqual(ImmutableBagTally::once(Sku::of('A1')), $fewer);
        $this->assertSame(2, $twice->count);
    }

    public function test_there_is_no_tally_of_one_fewer_than_once_since_none_counts_nothing(): void
    {
        $this->assertNull(ImmutableBagTally::oneFewer(ImmutableBagTally::once(Sku::of('A1'))));
    }

    public function test_two_tallies_of_equal_members_and_the_same_count_are_equal(): void
    {
        EqualityAssertion::assertEqual(
            ImmutableBagTally::plus(ImmutableBagTally::once(Sku::of('A1')), ImmutableBagTally::once(Sku::of('A1'))),
            ImmutableBagTally::plus(ImmutableBagTally::once(Sku::of('A1')), ImmutableBagTally::once(Sku::of('A1'))),
        );
    }

    public function test_two_tallies_that_differ_in_the_member_or_the_count_differ(): void
    {
        $once = ImmutableBagTally::once(Sku::of('A1'));

        $this->assertFalse(Equality::equal($once, ImmutableBagTally::once(Sku::of('B2'))));
        $this->assertFalse(Equality::equal($once, ImmutableBagTally::plus($once, $once)));
    }
}
