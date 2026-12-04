# Strict collections (#820)

## Intent

Application code needs collections whose item type is enforced at runtime, not just described to PHPStan. Putting a wrong-typed value into one should throw where it happens instead of failing somewhere downstream.

## Goals

- An abstract `Mantle\Support\Strict_Collection` that validates every item in its constructor and on every mutation.
- Ready-made `String_Collection`, `Int_Collection`, `Float_Collection`, `Bool_Collection`.
- Class-typed collections by subclassing (`type()` returns a class or interface name).
- `ensure( string|array $type )` on all collections for a one-off check, matching Laravel's.

## Non-goals

- Typed keys. Only values are checked.
- Nullable or union types inside one strict collection (`ensure()` accepts several types; a strict collection has one).
- Coercion. `'1'` is not accepted into an `Int_Collection`, and `1` is not accepted into a `Float_Collection`. *(My call: strict means no widening.)*

## Anti-goals

- Chains that work on a plain `Collection` must not start throwing just because the source was strict. `$strings->map( 'strlen' )` must work.

## Approaches considered

- **A. Strict base class with fallback (chosen).** It validates on create and on add. Type-changing methods return the strict class when every result still matches and a plain `Collection` otherwise. This mirrors `Database\Query\Collection`. The cost is a list of overrides that has to be kept in sync with `Collection`.
- **B. Strict with no fallback.** Type-changing methods throw unless the caller calls `to_base()` first. Rejected because ordinary `map()` chains would surprise people.
- **C. `ensure()` only.** A one-time check that doesn't stop later bad writes. Rejected as the whole solution, but included as an extra.

## Design

- `abstract protected function type(): string` names the type. Accepted values are `string`, `int`, `float`, `bool`, `array`, or a class/interface name. Scalars and `array` match on `get_debug_type()`; anything else matches with `instanceof`.
- An item that doesn't match throws `InvalidArgumentException`, and the message names the expected type, the actual type and the key.
- Checked entry points: `__construct` (which covers `make`, `wrap`, `times`, `range` and every internal `new static`), `push`, `put`, `add`, `prepend`, `prepend_many`, `offsetSet`, `pad`, `transform`, and any other method that writes `$this->items` directly. The builder audits `Collection.php` for direct writes.
- Methods that keep the type need no change, because they already return `new static(...)` built from existing items: `filter`, `sort*`, `slice`, `unique`, `reverse`, `values`, `merge` (checked through the constructor) and so on.
- Type-changing methods run on `$this->to_base()` and are re-wrapped with `new static(...)` only if every result matches. Otherwise the plain result is returned. They can't call `parent::` the way Query Collection does, because the parent's `new static` would throw first. Candidates: `map`, `map_with_keys`, `map_to_dictionary`/`map_to_groups`, `map_spread`, `keys`, `flip`, `pluck`, `combine`, `collapse`, `flatten`, `zip`, `count_by`, `group_by`, `chunk*`, `split*`, `partition`, `cross_join`. Methods whose output is never `T` (`keys`, `count_by`, `chunk`, `group_by`, …) can just return the base result. The builder audits every `new static` in `Collection.php` and `Traits/Enumerates_Values.php`.
- `ensure()` lives in `Enumerates_Values`, returns `static`, uses the same matching rule, and throws `UnexpectedValueException` (as Laravel does).
- PHPStan: `Strict_Collection` is `@template TKey of array-key, TValue` and the subclasses bind `TValue` (for example `@extends Strict_Collection<array-key, string>`).
- Files live flat in `src/Mantle/Support/`, matching the package.

## Left to the builder

- The exact override list, found by the audit above, with a test for each method (keeps the strict class / falls back / throws on a bad write).
- A `CHANGELOG.md` entry under Unreleased → Added.
