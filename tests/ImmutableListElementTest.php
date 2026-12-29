<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Tests;

use IanFlanagan\PhpValueCollections\ImmutableListElement;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use PHPUnit\Framework\TestCase;

final class ImmutableListElementTest extends TestCase
{
    public function test_a_list_element_holds_what_it_is_built_from(): void
    {
        $value = ImmutableListElement::of(position: 2, element: 'a');

        $this->assertSame(2, $value->position);
        $this->assertSame('a', $value->element);
    }

    public function test_two_list_elements_that_hold_equal_values_are_equal(): void
    {
        EqualityAssertion::assertEqual(
            expected: ImmutableListElement::of(position: 2, element: 'a'),
            actual: ImmutableListElement::of(position: 2, element: 'a'),
        );
    }
}
