<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * Why integers have no total: what the Failure that a collection's sum() returns holds.
 */
enum SumError implements ResultErrorInterface
{
    /** The total is more than PHP_INT_MAX or less than PHP_INT_MIN. */
    case OutOfRange;
}
