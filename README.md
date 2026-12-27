# php-value-collections

The collection types `ImmutableSet`, `ImmutableMap` and `ImmutableBag`, which find a member or a key by [php-value-equality](https://github.com/ianflanagan1/php-value-equality)'s `Equality::equal()`, and keep each under its `Key::of()`.

## Sets, maps and bags

An array is only ever a list (`list<T>`). There is no `ImmutableList`: PHP copies an array on assignment, so changing one never changes it for another holder, unless a reference (`&`) links the two. The three other collections are `ImmutableSet`, `ImmutableMap` and `ImmutableBag`, each generic in what it holds:

```php
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableBag;
use IanFlanagan\PhpValueCollections\ImmutableMap;
use IanFlanagan\PhpValueCollections\ImmutableMapEntry;
use IanFlanagan\PhpValueCollections\ImmutableSet;

$result = ImmutableSet::fromList([$orderIdA, $orderIdB]);                    // Success<ImmutableSet<OrderId>>|Failure<KeyError>
if (! $result instanceof Success) {
    // a member has no key: $result->error is a KeyError
}
$paid = $result->value;
ImmutableSet::has($paid, $orderIdB);                                         // true for an equal ID, whichever instance
$all = ImmutableSet::with($paid, $orderIdC);                                 // Success<ImmutableSet<OrderId>>|Failure<KeyError>

$prices = ImmutableMap::fromEntries([ImmutableMapEntry::of($skuA, $price)]); // Success<ImmutableMap<Sku, Money>>|Failure<KeyError|ImmutableMapError>

$sold = ImmutableBag::fromList([$skuA, $skuB, $skuA]);                       // Success<ImmutableBag<Sku>>|Failure<KeyError>
```

- **Found by equality.** A set or a bag finds a member, and a map a key, that `Equality::equal()` finds equal to the one asked for, never by which instance it is. A map keeps its keys' types: `'42'` and `42` are two keys.
- **Views are instance methods, the rest static.** A read that takes nothing but the collection is called on it, as `$paid->toList()`. A lookup or a changed copy is a static method that takes the collection first, as `ImmutableSet::has($paid, $orderId)` and `ImmutableSet::union($paid, $shipped)`.
- **Never changed.** `with()`, `without()` and the rest return another collection. Each is a `final readonly class`.
- **Equal by what they hold.** Each implements `Value` and has one public property, a PHP array from each member's or key's `Key::of()` string, so `Equality::equal()` and `EqualityAssertion::assertEqual()` compare two of them with no code of their own: two sets with the same members are equal in whatever order each was filled. Don't read that property; call the methods.
- **Listed in the order added.** `toList()` and `entries()` give a list in the order members or keys were first added, and a changed copy keeps the place of what it already held. That order is no part of the value, so code that needs one order sorts.
- **No iteration, no array access.** None implements `Traversable`, `ArrayAccess` or `Countable`: a loop visits what `toList()` or `entries()` returns.
- **Covariant.** An `ImmutableSet<Circle>` is an `ImmutableSet<Shape>`, and `ImmutableSet::empty()` is a set of anything.

A member of a set or a bag, and a key of a map, is a value object, an enum case, a string or an integer, so PHPStan refuses an `ImmutableSet<DateTimeImmutable>` or a float member. A map's values are of any type. PHPStan doesn't see inside a value object, so a member may still hold something that has no key. The methods that put a member or a key in return a `Failure` holding the `KeyError` then, each marked `#[\NoDiscard]`: `fromList()`, `fromEntries()` and `with()`. The reads and `without()` can't fail: a value with no key equals no member, so `has()` is false, `count()` is 0, `get()` is null and `without()` returns the collection as it is.

| | Built by | Views, on the instance | Lookups, static | Changed copies, static |
|---|---|---|---|---|
| `ImmutableSet<T>` | `empty()`; `fromList($list)`, which keeps the first of equal elements; `fromBag($bag)`, each of a bag's members once | `size()`, `toList()` | `has($set, $member)` | `with($set, $member)`, `without($set, $member)`, `union($set, $other)`, `intersection($set, $other)`, `difference($set, $other)` |
| `ImmutableMap<K, V>` | `empty()`; `fromEntries($entries)`, which returns a `Failure` holding `ImmutableMapError::DuplicateKey` for two entries with equal keys | `size()`, `keys()`, `values()`, `entries()` | `has($map, $key)`, `get($map, $key)` | `with($map, $key, $value)`, which replaces the value under a key it holds; `without($map, $key)` |
| `ImmutableBag<T>` | `empty()`; `fromList($list)` | `size()`, which counts a member as many times as it is held; `toList()` | `count($bag, $member)` | `with($bag, $member)`, one more; `without($bag, $member)`, one fewer; `plus($bag, $other)` |

Start from `empty()` where there is nothing yet: it returns the collection and no result, and PHPStan can't read an entry type from `ImmutableMap::fromEntries([])`.

Each type's name says that it can't be changed, and `ImmutableMapEntry`, `ImmutableMapError` and `ImmutableBagTally` start with the collection they belong to.

An `ImmutableMapEntry` is a map's key and its value, built by `ImmutableMapEntry::of($key, $value)` and read as `$entry->key` and `$entry->value`. An `ImmutableBagTally` is a bag's member and how many times the bag holds it, once or more; only the bag's own property holds one.

A changed copy copies the whole collection, so adding members one at a time in a loop is quadratic: build the list first and call `fromList()` once.

## Development

The tools, their settings and the tasks come from php-preset-ianf-strict-2, which `composer.json` requires; PHP and Composer come from the project's devbox. Until the preset is published, `composer.json` names its local checkout, `$HOME/projects/php/presets/php-preset-ianf-strict-2`, in a path repository.

Run `devbox run -- task setup` once after cloning: it installs the dependencies and turns on the git pre-commit hook in `.githooks/`. Before each commit the hook runs `task pre-commit`, which applies Rector and Pint, then runs `composer validate`, `php-ianf-strict-baseline verify`, PHPStan, `composer audit` and the unit tests, and adds the fixers' changes to the commit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked. `devbox run -- task check` is CI's version: it changes nothing, fails where a fixer would change a file, and runs the integration and mutation tests too. `devbox run -- task --list` lists the rest.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.
