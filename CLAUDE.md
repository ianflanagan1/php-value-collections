# php-value-collections

The collection types `ImmutableList`, `ImmutableSet`, `ImmutableMap` and `ImmutableBag`, and the operations on them, such as `map`, `filter` and `groupBy`. A set, a map and a bag find a member or a key by [php-value-equality](https://github.com/ianflanagan1/php-value-equality)'s `Equality::equal()`, and keep each under its `Key::of()`.

## Checks

Every linter, analyzer and unit test runs from the git pre-commit hook,
`.githooks/pre-commit`, which `task setup` turns on. It runs `task
pre-commit`, the fast local gate, which adds what the fixers changed to the
commit. That task refuses to run while the working tree has unstaged changes
or untracked files, so commit with `git add -A && git commit -m "…"`, and
stage everything before running it by hand. No Claude
Code hook checks this project.

Run each as `devbox run -- task <name>`:

| Task | Runs |
|---|---|
| `fix` | Every fixer, fixes applied: `composer install`, Rector (the PHP-version set and make-arguments-all-named-or-all-positional-in-parameter-order) and Pint. Fails only when a tool errors, never on a finding it can't fix |
| `fix:check` | The same without fixing: Rector `--dry-run` and Pint `--test`; fails if either would change a file |
| `lint` | The project's own rules: `composer validate`, the pinned PHP, `/cache/` in `.gitignore`, no comment that turns a check off, no tool settings of the project's own, and `coupled` |
| `analyze` | PHPStan (level 10, with the preset's rules) and `composer audit` |
| `test:unit` | PHPUnit, every test not in the `integration` group |
| `test:all` (alias `test`) | PHPUnit, every test |
| `test:mutation` | Infection over `src/`, at 100% MSI and 100% covered MSI |
| `pre-commit` | Refuses unless everything is staged, then `fix`, `lint`, `analyze`, `test:unit`, in that order, then `git add -A`; the hook and `task agent:land` run it |
| `check` | `fix:check`, `lint`, `analyze`, `test:all`, `test:mutation`; for CI, and changes nothing |

## Tools

The tools, tasks and settings come from php-preset-ianf-strict-2
(`~/projects/php/presets/php-preset-ianf-strict-2`): `composer.json` requires it in
`require-dev`, `devbox.json` includes its `plugin.json`, and each task in
`Taskfile.yml` runs the preset's task of the same name from its
`Taskfile.project.yml`. Its README sets out the
checks. Change one there, not here: the project has no
`phpstan.neon`, `pint.json` or `phpunit.xml`, and `lint` refuses
them. The tools keep their caches in `cache/`, which `.gitignore` ignores;
`lint` fails without the line.

The preset isn't published yet, so `composer.json` names its checkout through
`$HOME` in a path repository, which Composer expands, and Composer links it
into `vendor/`: a change to the preset takes effect here at once.
`composer.lock` records the expanded path.

The libraries it requires aren't published yet either, so `composer.json` names
each one's checkout under `$HOME/projects/php/` in a path repository too, the
libraries they require among them, since Composer reads path repositories only
from the root package.

## Layout

- `src/`: `ImmutableList`; `SumError`; `ImmutablePartition`, `ImmutableListPair`, `ImmutableListElement` and `ImmutableListError`, what operations give; and `ImmutableSet`, `ImmutableMap`, `ImmutableBag`, `ImmutableMapEntry`, `ImmutableBagTally` and `ImmutableMapError`, value code
- `tests/`: one test file for each of `ImmutableList`, `ImmutablePartition`, `ImmutableListPair`, `ImmutableListElement`, `ImmutableSet`, `ImmutableMap`, `ImmutableBag`, `ImmutableMapEntry` and `ImmutableBagTally`, and in `tests/Fixtures/` the value objects and enums they hold

## Decisions made

- `ImmutableMap::fromEntries()` fails with `KeyError|ImmutableMapError`, two enums rather than one family, so that `KeyError` stays the one error every collection's `fromList()` and `with()` share.
- Each type's name starts with `Immutable`, though no mutable version exists, so that a reader needn't open the class to know. A type that only makes sense as part of one collection starts with that collection's name (`ImmutableMapEntry`, `ImmutableMapError`, `ImmutableBagTally`), since the namespace holds them side by side and doesn't say it.
- A list is an `ImmutableList`, not a PHP array typed `list<T>` (decided 2026-12-27): an array is a list, a map and a variable that can be changed in one type, and only PHPStan tells them apart. Every method that takes or gives a list takes or gives an `ImmutableList`; `fromArray()` and the public property `items` are where one meets an array, with no `toArray()`, which would only return `items`: a getter, which the preset bans. A list finds nothing by equality, so its elements are of any type and `fromArray()` can't fail.
- `ImmutableMap` names `ImmutableList` and never the other way round, which would be a cycle. So what makes a map from a list is a factory method of the map, `fromListGroupedBy()` and `fromListIndexedBy()`, not a `groupBy()` of the list.
- The collection types that find by equality are `ImmutableSet`, `ImmutableMap` and `ImmutableBag`, each a value object with one public property keyed by `Key::of()` (`membersByKey`, `entriesByKey`, `talliesByKey`), so `Equality` compares two with no change to it. A map's entry is `ImmutableMapEntry` and a bag's member with its count is `ImmutableBagTally`, since a pair told apart by position is banned. None implements `Traversable`, `ArrayAccess` or `Countable`.
- Their method names are the same for all three, and are to be the same in TypeScript and Go: `empty`, `fromList` (`fromEntries` for a map), `size`, `has`, `toList` (`entries` for a map), `with`, `without`; `union`, `intersection` and `difference` for a set; `get`, `keys` and `values` for a map; `count` and `plus` for a bag.
- A collection's operations (`filter`, `map` and the rest) are methods of its own class, not of a separate `Sets` or `Maps`: only the class can build a set, a map or a bag from members already keyed, and any other would go through `fromList()` and its failure, which couldn't happen.
- `ImmutableMap::fromListGroupedBy()` is what a set's and a bag's `groupBy()` is built on, since only the map can be built from keys known to differ. A set and a bag group the keys their members are held under, and build each group from those.
- The operation that counts what passes a test is `countWhere`, since `ImmutableBag::count()` says how many times a bag holds a member.
- `minBy`, `maxBy` and `sortBy` take keys that are integers or strings, not floats, since NAN has no place in an order; and `sum` takes integers. `sum` returns a failure for a total that doesn't fit an integer, and adds the high and low halves apart, since `array_sum()` turns a total that passes the range on the way into a float: two equal sets that list their members differently would differ in whether they have a total.
- The operations are what code over immutable collections commonly needs, not PHP's array functions one by one (decided 2026-12-27). A chain of two that reads as clearly gets no operation of its own; README.md lists those chains. Left out so far for want of a use: sliding windows longer than a pair, runs of adjacent equals, a product, and random order, which isn't pure.
- `takeWhile` and `dropWhile` are how a list is split by a test on where it is, and `take` and `drop` by a count; a count is `non-negative-int`, so that none means "from the other end", as a negative offset does to `array_slice()`. `takeLast` and `dropLast` do that.
- `runningFold` starts with the seed, so its result is never empty and its last element is what `fold` gives.
- `ImmutableMap` has no method that takes a set of keys to keep or leave out: `ImmutableSet::fromKeys()` names the map, so the map naming the set would be a cycle. `filter()` with `ImmutableSet::has()` does it.
- A static method makes a collection from something else, and everything done with a collection is an instance method of it, private helpers among them, as `$set->with($member)` (decided 2026-12-27; until then, only what took nothing and returned another type was). The preset's phpstan-no-static-methods-taking-their-own-class reports the rest. `sum`, `join` and `flatten` are static, since PHPStan holds only a parameter to a collection of integers, of what a string is made from or of lists, and the rule allows them for that.
- Only the methods that put a member or a key in return a result, failing with a `KeyError`: `fromList()`, `fromEntries()` and `with()`. A read or `without()` given a value with no key answers as for a value the collection doesn't hold, which is true: such a value equals no member.
- Each collection type calls its constructor in one private static method, `holding()` (`ImmutableBagTally`'s is `counting()`), which takes what is already keyed. Its factory methods and changed copies call it. A changed copy can't go through `fromList()`, which returns a failure that can't happen for members a collection already holds. `one-factory-function-calls-each-constructor` makes the shared collection types this exception, where every other core type calls its constructor inside a public static factory method.
- A map's keys as a set are `ImmutableSet::fromKeys($map)`, for the same reason as `fromBag()` below.
- A bag's distinct members are `ImmutableSet::fromBag($bag)`, not a method of `ImmutableBag`: only `ImmutableSet` can build a set without keying each member again, and `ImmutableBag` referencing `ImmutableSet` as well would be a cycle.
- The type parameters are covariant, so that a set of one variant is a set of its sealed union and the empty set is a set of anything. So `has`, `get`, `count` and `without` take any value a member could be, and `with` and `union` widen the result's type.
- `empty()` exists beside `fromList()` because it can't fail, and because PHPStan reads no type from an empty array.
- Each lookup builds its argument's key by walking the whole value, and nothing caches one, since a cache is held state. Measured 2026-12-27 on PHP 8.5.12 with no opcache, in a map of 10,000: 0.46 µs for a string key and 1.5 µs for an ID object, against 0.02 µs for a native array.
- `ImmutableBagTally` has no factory method that takes a count, so none can count nothing: `once()`, `plus()` and `oneFewer()`, which returns null for a member held once.
- This project's tests compare with `EqualityAssertion::assertEqual()`, never `assertEquals()`, or `assertSame()` on an object or an array that holds one.
- Every function that can fail, private helpers among them, returns php-result-type's `Success<T>|Failure<E>`, `Success::of($value)` or `Failure::of($error)`; none returns `T|SomeError`. A caller tells the two apart with `instanceof Success`, which keeps the type arguments of a union, and passes a `Failure` on as it is. An error type implements `ResultErrorInterface`, which extends `Value`: an enum implements it, and a sealed union's interface extends it. Tests assert a failure with `EqualityAssertion::assertEqual(Failure::of(...), ...)`, and unwrap a success by failing the test when it isn't `instanceof Success`.

Parallel agent sessions each work in a slot of the agent worktree pool
(`task agent:start`; see `~/projects/go/agent-worktrees/README.md`), configured by
`.config/agent-worktrees.toml`. A slot is at `~/agent-worktrees/php/php-value-collections/slot-NN`,
so a path to anything outside the repository must not be relative:
`devbox.json` and `composer.json` both name the preset through `$HOME`, as `composer.json` does the libraries it requires, and each slot installs its own `vendor/` from `composer.lock`.

@~/projects/go/agent-worktrees/AGENT.md
