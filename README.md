# php-value-collections

The collection types `ImmutableList`, `ImmutableSet`, `ImmutableMap` and `ImmutableBag`, and the operations on them, such as `map`, `filter` and `groupBy`. A set, a map and a bag find a member or a key by [php-value-equality](https://github.com/ianflanagan1/php-value-equality)'s `Equality::equal()`, and keep each under its `Key::of()`.

## Lists, sets, maps and bags

Each type is generic in what it holds. A PHP array is a list, a map and a variable that can be changed, all in one type, so code holds one only where it meets code that takes or gives arrays: `ImmutableList::fromArray()` turns one into a list, and `toArray()` turns a list into one.

```php
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableBag;
use IanFlanagan\PhpValueCollections\ImmutableList;
use IanFlanagan\PhpValueCollections\ImmutableMap;
use IanFlanagan\PhpValueCollections\ImmutableMapEntry;
use IanFlanagan\PhpValueCollections\ImmutableSet;

$orderIds = ImmutableList::fromArray([$orderIdA, $orderIdB]); // ImmutableList<OrderId>

$result = ImmutableSet::fromList($orderIds);                  // Success<ImmutableSet<OrderId>>|Failure<KeyError>
if (! $result instanceof Success) {
    // a member has no key: $result->error is a KeyError
}
$paid = $result->value;
ImmutableSet::has($paid, $orderIdB);                          // true for an equal ID, whichever instance
$all = ImmutableSet::with($paid, $orderIdC);                  // Success<ImmutableSet<OrderId>>|Failure<KeyError>

// Success<ImmutableMap<Sku, Money>>|Failure<KeyError|ImmutableMapError>
$prices = ImmutableMap::fromEntries(ImmutableList::fromArray([ImmutableMapEntry::of($skuA, $price)]));

// Success<ImmutableBag<Sku>>|Failure<KeyError>
$sold = ImmutableBag::fromList(ImmutableList::fromArray([$skuA, $skuB, $skuA]));
```

- **Found by equality.** A set or a bag finds a member, and a map a key, that `Equality::equal()` finds equal to the one asked for, never by which instance it is. A map keeps its keys' types: `'42'` and `42` are two keys.
- **Views are instance methods, the rest static.** A read that takes nothing but the collection is called on it, as `$paid->toList()`. A lookup or a changed copy is a static method that takes the collection first, as `ImmutableSet::has($paid, $orderId)` and `ImmutableSet::union($paid, $shipped)`.
- **Never changed.** `with()`, `without()` and the rest return another collection. Each is a `final readonly class`.
- **Equal by what they hold.** Each implements `Value` and has one public property, a PHP array, which a set, a map and a bag key by each member's or key's `Key::of()` string, so `Equality::equal()` and `EqualityAssertion::assertEqual()` compare two of them with no code of their own: two sets with the same members are equal in whatever order each was filled, and two lists only in the same order. Don't read that property; call the methods.
- **Listed in the order added.** `toList()` and `entries()` give a list in the order members or keys were first added, and a changed copy keeps the place of what it already held. That order is no part of the value, so code that needs one order sorts.
- **No iteration, no array access.** None implements `Traversable`, `ArrayAccess` or `Countable`: a loop visits what a list's `toArray()` returns.
- **Covariant.** An `ImmutableSet<Circle>` is an `ImmutableSet<Shape>`, and `ImmutableSet::empty()` is a set of anything.

A member of a set or a bag, and a key of a map, is a value object, an enum case, a string or an integer, so PHPStan refuses an `ImmutableSet<DateTimeImmutable>` or a float member. A list's elements and a map's values are of any type. PHPStan doesn't see inside a value object, so a member may still hold something that has no key. The methods that put a member or a key in return a `Failure` holding the `KeyError` then, each marked `#[\NoDiscard]`: `fromList()`, `fromEntries()` and `with()`. The reads and `without()` can't fail: a value with no key equals no member, so `has()` is false, `count()` is 0, `get()` is null and `without()` returns the collection as it is.

| | Built by | Views, on the instance | Lookups, static | Changed copies, static |
|---|---|---|---|---|
| `ImmutableList<T>` | `empty()`; `fromArray($items)`; `generate($count, $make)`, what the function gives for each position from 0 | `size()`, `isEmpty()`, `first()` and `last()`, null for an empty list; `toArray()` | `at($list, $position)`, null past either end | `with($list, $element)`, `concat($list, $other)` |
| `ImmutableSet<T>` | `empty()`; `fromList($list)`, which keeps the first of equal elements; `fromBag($bag)`, each of a bag's members once; `fromKeys($map)`, a map's keys | `size()`, `isEmpty()`, `toList()` | `has($set, $member)`, `isSubsetOf($set, $other)`, `isDisjointFrom($set, $other)` | `with($set, $member)`, `without($set, $member)`, `union($set, $other)`, `intersection($set, $other)`, `difference($set, $other)` |
| `ImmutableMap<K, V>` | `empty()`; `fromEntries($entries)`, which returns a `Failure` holding `ImmutableMapError::DuplicateKey` for two entries with equal keys; `fromListIndexedBy($list, $keyOf)`, which fails in the same way; `fromListGroupedBy($list, $keyOf)`, a map from each key to the list of its elements | `size()`, `isEmpty()`, `keys()`, `values()`, `entries()` | `has($map, $key)`, `get($map, $key)` | `with($map, $key, $value)`, which replaces the value under a key it holds; `withAll($map, $other)`, which does so for each key of the other; `merge($map, $other, $combine)`, which combines the two values under a key both hold; `without($map, $key)` |
| `ImmutableBag<T>` | `empty()`; `fromList($list)` | `size()`, which counts a member as many times as it is held; `isEmpty()`; `toList()`; `tallies()`, each member once with its count | `count($bag, $member)` | `with($bag, $member)`, one more; `without($bag, $member)`, one fewer; `plus($bag, $other)` |

Start from `empty()` where there is nothing yet: it returns the collection and no result, and PHPStan can't read an entry type from a list of none.

Each type's name says that it can't be changed, and `ImmutableMapEntry`, `ImmutableMapError` and `ImmutableBagTally` start with the collection they belong to.

An `ImmutableMapEntry` is a map's key and its value, built by `ImmutableMapEntry::of($key, $value)` and read as `$entry->key` and `$entry->value`. An `ImmutableBagTally` is a bag's member and how many times the bag holds it, once or more, read as `$tally->member` and `$tally->count` from `tallies()`.

A changed copy copies the whole collection, so adding members one at a time in a loop is quadratic: build the list first and call `fromList()` once.

## Operations

What a loop would compute comes from an operation. Each is a static method that takes the collection first and the function last, passes the function the member alone, and returns a new value:

```php
$large = ImmutableSet::filter($orders, static fn (Order $order): bool => $order->total->minorUnits > 10000);
$totals = ImmutableList::map($large->toList(), static fn (Order $order): Money => $order->total);
```

Each is on the class of the collection it takes. A map's functions take an `ImmutableMapEntry`, apart from those of `mapValues()` and `mapValuesOrFail()`, which take the value, and `merge()`'s, which takes the two values.

| Operation | `ImmutableList` | `ImmutableSet` | `ImmutableBag` | `ImmutableMap` |
|---|---|---|---|---|
| `filter`, `partition`, `some`, `every`, `countWhere` | yes | yes | yes | yes |
| `map`, `flatMap`, `sum` | yes | yes | yes | |
| `groupBy` | `ImmutableMap::fromListGroupedBy()` | yes | yes | |
| `mapValues`, `mapValuesOrFail` | | | | yes |
| `find`, `minBy`, `maxBy`, `uniqueBy`, `sortBy`, `sortByDescending`, `reverse` | yes | | | |
| `take`, `takeLast`, `takeWhile`, `drop`, `dropLast`, `dropWhile`, `chunk`, `pairs`, `zip`, `indexed` | yes | | | |
| `mapNotNull`, `mapOrFail`, `flatten`, `join`, `fold`, `foldOrFail`, `runningFold` | yes | | | |

- **An operation whose result depends on order takes only a list.** Call `toList()` first, and `sortBy()` where the order matters.
- **Some can fail**, and return `Success|Failure`: a set's or a bag's `map()`, and every `groupBy()`, `uniqueBy()`, `fromListGroupedBy()` and `fromListIndexedBy()`, when a member or key they are given has no key; `fromListIndexedBy()` also for two equal keys; `zip()` for lists of different lengths; and `mapOrFail()`, `mapValuesOrFail()` and `foldOrFail()` with their function's first failure.
- **Functions are pure.** Code that performs an effect for each member uses a `foreach` over a list's `toArray()`.
- **Sort keys are integers or strings.** Strings are ordered by their bytes, so `'10'` comes before `'9'`.
- **`mapNotNull()` narrows a type**, which `filter()` can't: a function that gives null for all but one variant of a sealed union gives a list of that variant.
- **`sum()` takes integers**, and returns a `Failure` holding `SumError::OutOfRange` when the total doesn't fit one.

Some of what PHP's array functions do has no operation, since a chain of these says it:

| For | Write |
|---|---|
| `in_array` | `ImmutableSet::has()`, or `some()` for elements with no key |
| `array_search`, `array_find_key` | `find()` over `indexed()`, whose elements have a `position` |
| `array_unique` | `ImmutableSet::fromList()`, or `uniqueBy()` |
| `array_slice` | `drop()`, then `take()` |
| `array_unshift` | `concat()`, with the list of the new elements first |
| `array_column` | `map()`, or `ImmutableMap::fromListIndexedBy()` |
| `array_merge`, `array_replace` of two maps | `ImmutableMap::withAll()` |
| `array_flip`, `array_combine`, `array_fill_keys` | `ImmutableMap::fromEntries()` of a list mapped to entries |
| `array_intersect_key`, `array_diff_key` | `ImmutableMap::filter()` by whether an `ImmutableSet` has the entry's key |
| `array_count_values` | `ImmutableBag::fromList()` |
| `array_intersect`, `array_diff` | `ImmutableSet::intersection()`, `ImmutableSet::difference()` |
| `range`, `array_fill` | `generate()` |
| `array_multisort` | `sortBy()` by the least important key first, since it keeps the order of equals |

`partition()` returns an `ImmutablePartition`, with `passing` and `rest`; `pairs()` and `zip()` give `ImmutableListPair`s, with `left` and `right`; and `indexed()` gives `ImmutableListElement`s, with `position` and `element`.

## Development

The tools, their settings and the tasks come from php-preset-ianf-strict-2, which `composer.json` requires; PHP and Composer come from the project's devbox. Until the preset is published, `composer.json` names its local checkout, `$HOME/projects/php/presets/php-preset-ianf-strict-2`, in a path repository.

Run `devbox run -- task setup` once after cloning: it installs the dependencies and turns on the git pre-commit hook in `.githooks/`. Before each commit the hook runs `task pre-commit`, which applies Rector and Pint, then runs `composer validate` and the rest of `lint`, PHPStan, `composer audit` and the unit tests, and adds the fixers' changes to the commit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked. `devbox run -- task check` is CI's version: it changes nothing, fails where a fixer would change a file, and runs the integration and mutation tests too. `devbox run -- task --list` lists the rest.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.
