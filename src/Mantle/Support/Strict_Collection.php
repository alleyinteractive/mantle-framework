<?php
/**
 * Strict_Collection class file
 *
 * phpcs:disable Squiz.Commenting.FunctionComment.MissingParamComment, Squiz.Commenting.FunctionComment.MissingParamTag
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Support;

use InvalidArgumentException;

use function Mantle\Support\Helpers\class_basename;

/**
 * A collection that only holds items of one type, checked at runtime.
 *
 * Methods that can change the item type return a base collection when the
 * result no longer matches, and the strict collection when it still does.
 *
 * @template TKey of array-key = array-key
 * @template TValue of mixed = mixed
 *
 * @extends Collection<TKey, TValue>
 */
abstract class Strict_Collection extends Collection {
	/**
	 * The type every item must be: `string`, `int`, `float`, `bool`, `array`,
	 * or a class or interface name.
	 */
	abstract protected function type(): string;

	/**
	 * Create a new collection.
	 *
	 * @param iterable<TKey, TValue>|\Mantle\Contracts\Support\Arrayable<TKey, TValue>|\Mantle\Contracts\Support\Jsonable|\JsonSerializable|scalar|object|null $items
	 *
	 * @throws InvalidArgumentException If an item does not match the type.
	 */
	public function __construct( mixed $items = [] ) {
		parent::__construct( $items );

		$this->assert_accepts_all( $this->items );
	}

	/**
	 * Determine if a value matches the collection's type.
	 */
	public function accepts( mixed $value ): bool {
		return static::is_type( $value, $this->type() );
	}

	/**
	 * Create a new collection by invoking the callback a given amount of times.
	 *
	 * @param int                          $number
	 * @param (callable(int): TValue)|null $callback
	 * @return static
	 */
	public static function times( $number, ?callable $callback = null ) {
		return new static( Collection::times( $number, $callback ) );
	}

	/**
	 * Add an item to the collection.
	 *
	 * @param TValue $item
	 * @return static
	 */
	public function add( $item ) {
		$this->assert_accepts( $item );

		return parent::add( $item );
	}

	/**
	 * Push one or more items onto the end of the collection.
	 *
	 * @param TValue ...$values
	 */
	public function push( ...$values ): static {
		$this->assert_accepts_all( $values );

		return parent::push( ...$values );
	}

	/**
	 * Push an item onto the beginning of the collection.
	 *
	 * @param TValue $value
	 * @param TKey   $key
	 */
	public function prepend( mixed $value, int|string|null $key = null ): static {
		$this->assert_accepts( $value, $key );

		return parent::prepend( $value, $key );
	}

	/**
	 * Push multiple items onto the beginning of the collection.
	 *
	 * @param TValue ...$values
	 */
	public function prepend_many( ...$values ): static {
		$this->assert_accepts_all( $values );

		return parent::prepend_many( ...$values );
	}

	/**
	 * Set the item at a given offset.
	 *
	 * @param mixed $key
	 * @param mixed $value
	 */
	public function offsetSet( mixed $key, mixed $value ): void {
		$this->assert_accepts( $value, $key );

		parent::offsetSet( $key, $value );
	}

	/**
	 * Splice a portion of the underlying collection array.
	 *
	 * @param int                             $offset
	 * @param int|null                        $length
	 * @param array<array-key, TValue>|TValue $replacement
	 * @return static
	 */
	public function splice( $offset, $length = null, $replacement = [] ) {
		if ( func_num_args() === 1 ) {
			return parent::splice( $offset );
		}

		$this->assert_accepts_all( (array) $replacement );

		return parent::splice( $offset, $length, $replacement );
	}

	/**
	 * Transform each item in the collection using a callback.
	 *
	 * @param callable(TValue, TKey): TValue $callback
	 * @return static
	 */
	public function transform( callable $callback ) {
		$items = $this->to_base()->map( $callback )->all();

		$this->assert_accepts_all( $items );

		$this->items = $items;

		return $this;
	}

	/**
	 * Run a map over each of the items.
	 *
	 * @template TMapValue
	 *
	 * @param callable(TValue, TKey): TMapValue $callback
	 * @return Collection<TKey, TMapValue>
	 */
	public function map( callable $callback ) {
		return $this->strict_or_base( $this->to_base()->map( $callback ) );
	}

	/**
	 * Run an associative map over each of the items.
	 *
	 * @template TMapWithKeysKey of array-key
	 * @template TMapWithKeysValue
	 *
	 * @param callable(TValue, TKey): array<TMapWithKeysKey, TMapWithKeysValue> $callback
	 * @return Collection<TMapWithKeysKey, TMapWithKeysValue>
	 */
	public function map_with_keys( callable $callback ) {
		return $this->strict_or_base( $this->to_base()->map_with_keys( $callback ) );
	}

	/**
	 * Run a dictionary map over the items.
	 *
	 * @template TMapToDictionaryKey of array-key
	 * @template TMapToDictionaryValue
	 *
	 * @param callable(TValue, TKey): array<TMapToDictionaryKey, TMapToDictionaryValue> $callback
	 * @return Collection<TMapToDictionaryKey, array<int, TMapToDictionaryValue>>
	 */
	public function map_to_dictionary( callable $callback ) {
		return $this->strict_or_base( $this->to_base()->map_to_dictionary( $callback ) );
	}

	/**
	 * Get the keys of the collection items.
	 *
	 * @return Collection<int, TKey>
	 */
	public function keys() {
		return $this->strict_or_base( $this->to_base()->keys() );
	}

	/**
	 * Flip the items in the collection.
	 *
	 * @return Collection<array-key, TKey>
	 */
	public function flip() {
		return $this->strict_or_base( $this->to_base()->flip() );
	}

	/**
	 * Get the values of a given key.
	 *
	 * @param string|int|array<array-key, string> $value
	 * @param string|null                         $key
	 * @return Collection<array-key, mixed>
	 */
	public function pluck( $value, $key = null ) {
		return $this->strict_or_base( $this->to_base()->pluck( $value, $key ) );
	}

	/**
	 * Create a collection by using this collection for keys and another for its values.
	 *
	 * @template TCombineValue
	 *
	 * @param \Mantle\Contracts\Support\Arrayable<array-key, TCombineValue>|iterable<array-key, TCombineValue> $values
	 * @return Collection<array-key, TCombineValue>
	 */
	public function combine( $values ) {
		return $this->strict_or_base( $this->to_base()->combine( $values ) );
	}

	/**
	 * Collapse the collection of items into a single array.
	 *
	 * @return Collection<int, mixed>
	 */
	public function collapse() {
		return $this->strict_or_base( $this->to_base()->collapse() );
	}

	/**
	 * Get a flattened array of the items in the collection.
	 *
	 * @param int|float $depth
	 * @return Collection<int, mixed>
	 */
	public function flatten( int|float $depth = INF ) {
		return $this->strict_or_base( $this->to_base()->flatten( $depth ) );
	}

	/**
	 * Zip the collection together with one or more arrays.
	 *
	 * @template TZipValue
	 *
	 * @param \Mantle\Contracts\Support\Arrayable<array-key, TZipValue>|iterable<array-key, TZipValue> ...$items
	 * @return Collection<int, Collection<int, TValue|TZipValue>>
	 */
	public function zip( ...$items ) {
		return $this->strict_or_base( $this->to_base()->zip( ...$items ) );
	}

	/**
	 * Count the number of items in the collection by a field or using a callback.
	 *
	 * @param callable|null $callback
	 * @return Collection<array-key, int>
	 */
	public function count_by( $callback = null ) {
		return $this->strict_or_base( $this->to_base()->count_by( $callback ) );
	}

	/**
	 * Cross join with the given lists, returning all possible permutations.
	 *
	 * @template TCrossJoinKey of array-key
	 * @template TCrossJoinValue
	 *
	 * @param \Mantle\Contracts\Support\Arrayable<TCrossJoinKey, TCrossJoinValue>|iterable<TCrossJoinKey, TCrossJoinValue> ...$lists
	 * @return Collection<int, array<int, TValue|TCrossJoinValue>>
	 */
	public function cross_join( ...$lists ) {
		return $this->strict_or_base( $this->to_base()->cross_join( ...$lists ) );
	}

	/**
	 * Convert a flatten "dot" notation array into an expanded array.
	 *
	 * @return Collection<array-key, mixed>
	 */
	public function undot() {
		return $this->strict_or_base( $this->to_base()->undot() );
	}

	/**
	 * Recursively merge the collection with the given items.
	 *
	 * @template TMergeRecursiveValue
	 *
	 * @param \Mantle\Contracts\Support\Arrayable<TKey, TMergeRecursiveValue>|iterable<TKey, TMergeRecursiveValue> $items
	 * @return Collection<TKey, TValue|TMergeRecursiveValue>
	 */
	public function merge_recursive( $items ) {
		return $this->strict_or_base( $this->to_base()->merge_recursive( $items ) );
	}

	/**
	 * Recursively replace the collection items with the given items.
	 *
	 * @param \Mantle\Contracts\Support\Arrayable<TKey, TValue>|iterable<TKey, TValue> $items
	 * @return Collection<TKey, mixed>
	 */
	public function replace_recursive( $items ) {
		return $this->strict_or_base( $this->to_base()->replace_recursive( $items ) );
	}

	/**
	 * Trim all values in the collection.
	 *
	 * @param string $char_list
	 * @return Collection<TKey, string>
	 */
	public function trim( string $char_list = "\n\r\t\v\x00" ) {
		return $this->strict_or_base( $this->to_base()->trim( $char_list ) );
	}

	/**
	 * Group an associative array by a field or using a callback.
	 *
	 * @template TGroupKey of array-key = array-key
	 *
	 * @param (callable(TValue, TKey): TGroupKey)|array<mixed>|string $group_by
	 * @param bool                                                    $preserve_keys
	 * @return Collection<($group_by is string ? array-key : ($group_by is array ? array-key : TGroupKey)), Collection<($preserve_keys is true ? TKey : int), ($group_by is array ? mixed : TValue)>>
	 */
	public function group_by( $group_by, $preserve_keys = false ) {
		return $this->to_base()->group_by( $group_by, $preserve_keys );
	}

	/**
	 * Chunk the collection into chunks of the given size.
	 *
	 * @param int $size
	 * @return Collection<int, static>
	 */
	public function chunk( $size ) {
		return $this->strict_groups( $this->to_base()->chunk( $size ) );
	}

	/**
	 * Chunk the collection into chunks with a callback.
	 *
	 * @param callable(TValue, TKey, Collection<int, TValue>): bool $callback
	 * @return Collection<int, static>
	 */
	public function chunk_while( callable $callback ) {
		return $this->strict_groups( $this->to_base()->chunk_while( $callback ) );
	}

	/**
	 * Create chunks representing a "sliding window" view of the items in the collection.
	 *
	 * @return Collection<int, static>
	 */
	public function sliding( int $size = 2, int $step = 1 ) {
		return $this->strict_groups( $this->to_base()->sliding( $size, $step ) );
	}

	/**
	 * Split a collection into a certain number of groups.
	 *
	 * @param int $number_of_groups
	 * @return Collection<int, static>
	 */
	public function split( $number_of_groups ) {
		return $this->strict_groups( $this->to_base()->split( $number_of_groups ) );
	}

	/**
	 * Partition the collection into two arrays using the given callback or key.
	 *
	 * @param (callable(TValue, TKey): bool)|TValue|string $key
	 * @param mixed                                        $operator
	 * @param mixed                                        $value
	 * @return Collection<int, static>
	 */
	public function partition( $key, $operator = null, $value = null ) {
		return $this->strict_groups( $this->to_base()->partition( ...func_get_args() ) );
	}

	/**
	 * Return the strict collection if every item still matches the type, or
	 * the base collection otherwise.
	 *
	 * @template TResultKey of array-key
	 * @template TResultValue
	 *
	 * @param Collection<TResultKey, TResultValue> $result
	 * @return Collection<TResultKey, TResultValue>
	 */
	protected function strict_or_base( Collection $result ): Collection {
		foreach ( $result->all() as $item ) {
			if ( ! $this->accepts( $item ) ) {
				return $result;
			}
		}

		return new static( $result );
	}

	/**
	 * Convert each group in a base collection into a strict collection.
	 *
	 * @template TGroupKey of array-key
	 *
	 * @param Collection<TGroupKey, mixed> $groups
	 * @return Collection<TGroupKey, static>
	 */
	protected function strict_groups( Collection $groups ): Collection {
		return $groups->map( static fn ( $group ): static => new static( $group ) ); // @phpstan-ignore return.type (new static() can't carry TKey/TValue through from a mixed group)
	}

	/**
	 * Throw if a value does not match the type.
	 *
	 * @throws InvalidArgumentException If the value does not match.
	 */
	protected function assert_accepts( mixed $value, mixed $key = null ): void {
		if ( $this->accepts( $value ) ) {
			return;
		}

		throw new InvalidArgumentException(
			sprintf(
				'%s only accepts [%s] items, but [%s] was found%s.',
				class_basename( static::class ),
				$this->type(),
				get_debug_type( $value ),
				null === $key ? '' : " at key [{$key}]",
			)
		);
	}

	/**
	 * Throw if any of the values do not match the type.
	 *
	 * @param array<array-key, mixed> $values
	 *
	 * @throws InvalidArgumentException If a value does not match.
	 */
	protected function assert_accepts_all( array $values ): void {
		foreach ( $values as $key => $value ) {
			$this->assert_accepts( $value, $key );
		}
	}
}
