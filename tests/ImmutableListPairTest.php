<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use IanFlanagan\PhpValueCollections\ImmutableListPair;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;

final class ImmutableListPairTest extends TestCase
{
    public function test_a_pair_holds_what_it_is_built_from(): void
    {
        $value = ImmutableListPair::of(left: 1, right: 'a');

        $this->assertSame(1, $value->left);
        $this->assertSame('a', $value->right);
    }

    public function test_two_pairs_that_hold_equal_values_are_equal(): void
    {
        EqualityAssertion::assertEqual(
            expected: ImmutableListPair::of(left: 1, right: 'a'),
            actual: ImmutableListPair::of(left: 1, right: 'a'),
        );
    }
}
