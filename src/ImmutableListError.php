<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * Why two lists make no list of pairs: what the Failure that ImmutableList::zip() returns holds.
 */
enum ImmutableListError implements ResultErrorInterface
{
    /** One list is longer, so some of its elements have no partner. */
    case DifferentLengths;
}
