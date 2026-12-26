<?php

declare(strict_types=1);

namespace IanFlanagan\PhpValueCollections\Core;

use IanFlanagan\PhpResultObject\Core\ResultErrorInterface;

/**
 * Why entries make no map: what the Failure that Map::fromEntries() returns holds, when
 * each entry's key has a key of its own. A key that has none is a KeyError.
 */
enum MapError implements ResultErrorInterface
{
    /** Two of the entries have equal keys, and a map holds one value under each key. */
    case DuplicateKey;
}
