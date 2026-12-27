<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use IanFlanagan\PhpValueCollections\Tally;
use IanFlanagan\PhpValueCollections\Tests\Fixtures\Sku;
use IanFlanagan\PhpValueEquality\Equality;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;

final class TallyTest extends TestCase
{
    public function test_a_tally_of_a_member_held_once_counts_one(): void
    {
        $tally = Tally::once(Sku::of('A1'));

        EqualityAssertion::assertEqual(Sku::of('A1'), $tally->member);
        $this->assertSame(1, $tally->count);
    }

    public function test_a_tally_plus_another_counts_its_member_as_many_times_as_both(): void
    {
        $twice = Tally::plus(Tally::once(Sku::of('A1')), Tally::once(Sku::of('A1')));
        $fiveTimes = Tally::plus(Tally::plus($twice, $twice), Tally::once(Sku::of('A1')));

        $this->assertSame(2, $twice->count);
        $this->assertSame(5, $fiveTimes->count);
        EqualityAssertion::assertEqual(Sku::of('A1'), $fiveTimes->member);
    }

    public function test_adding_to_a_tally_leaves_it_as_it_was(): void
    {
        $once = Tally::once(Sku::of('A1'));

        $twice = Tally::plus($once, $once);

        $this->assertSame(2, $twice->count);
        $this->assertSame(1, $once->count);
    }

    public function test_a_tally_with_one_fewer_counts_one_less(): void
    {
        $twice = Tally::plus(Tally::once(Sku::of('A1')), Tally::once(Sku::of('A1')));

        $fewer = Tally::oneFewer($twice);

        $this->assertInstanceOf(Tally::class, $fewer);
        EqualityAssertion::assertEqual(Tally::once(Sku::of('A1')), $fewer);
        $this->assertSame(2, $twice->count);
    }

    public function test_there_is_no_tally_of_one_fewer_than_once_since_none_counts_nothing(): void
    {
        $this->assertNull(Tally::oneFewer(Tally::once(Sku::of('A1'))));
    }

    public function test_two_tallies_of_equal_members_and_the_same_count_are_equal(): void
    {
        EqualityAssertion::assertEqual(
            Tally::plus(Tally::once(Sku::of('A1')), Tally::once(Sku::of('A1'))),
            Tally::plus(Tally::once(Sku::of('A1')), Tally::once(Sku::of('A1'))),
        );
    }

    public function test_two_tallies_that_differ_in_the_member_or_the_count_differ(): void
    {
        $once = Tally::once(Sku::of('A1'));

        $this->assertFalse(Equality::equal($once, Tally::once(Sku::of('B2'))));
        $this->assertFalse(Equality::equal($once, Tally::plus($once, $once)));
    }
}
