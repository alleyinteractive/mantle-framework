<?php
namespace Mantle\Tests\Support;

use ArrayObject;
use Countable;
use InvalidArgumentException;
use Mantle\Support\Bool_Collection;
use Mantle\Support\Collection;
use Mantle\Support\Float_Collection;
use Mantle\Support\Int_Collection;
use Mantle\Support\Strict_Collection;
use Mantle\Support\String_Collection;
use Mantle\Support\Stringable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use UnexpectedValueException;

class StrictCollectionTest extends TestCase {
	public function test_it_accepts_matching_items(): void {
		$this->assertSame( [ 'a', 'b' ], ( new String_Collection( [ 'a', 'b' ] ) )->all() );
		$this->assertSame( [ 1, 2 ], Int_Collection::make( [ 1, 2 ] )->all() );
		$this->assertSame( [ 1.5 ], Float_Collection::make( [ 1.5 ] )->all() );
		$this->assertSame( [ true, false ], Bool_Collection::make( [ true, false ] )->all() );
		$this->assertSame( [], String_Collection::empty()->all() );
	}

	/**
	 * @return array<string, array{class-string<Strict_Collection>, array<mixed>}>
	 */
	public static function invalid_items(): array {
		return [
			'int in string'    => [ String_Collection::class, [ 'a', 1 ] ],
			'numeric string'   => [ Int_Collection::class, [ '1' ] ],
			'int in float'     => [ Float_Collection::class, [ 1 ] ],
			'int in bool'      => [ Bool_Collection::class, [ 1 ] ],
			'null'             => [ String_Collection::class, [ null ] ],
			'object in string' => [ String_Collection::class, [ new stdClass() ] ],
		];
	}

	/**
	 * @param class-string<Strict_Collection> $class
	 * @param array<mixed>                    $items
	 */
	#[DataProvider( 'invalid_items' )]
	public function test_it_rejects_invalid_items_on_create( string $class, array $items ): void {
		$this->expectException( InvalidArgumentException::class );

		new $class( $items );
	}

	public function test_exception_message_names_types_and_key(): void {
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'String_Collection only accepts [string] items, but [int] was found at key [foo].' );

		new String_Collection( [ 'foo' => 1 ] ); // @phpstan-ignore argument.type (an int item is the point of the test)
	}

	public function test_it_supports_class_types(): void {
		$collection = new class( [ new ArrayObject() ] ) extends Strict_Collection {
			protected function type(): string {
				return Countable::class;
			}
		};

		$collection->push( new ArrayObject( [ 1 ] ) );

		$this->assertCount( 2, $collection );

		$this->expectException( InvalidArgumentException::class );

		$collection->push( new stdClass() );
	}

	/**
	 * @return array<string, array{callable}>
	 */
	public static function mutations(): array {
		return [
			'push'         => [ fn ( Collection $c ) => $c->push( 'ok', 1 ) ],
			'add'          => [ fn ( Collection $c ) => $c->add( 1 ) ],
			'put'          => [ fn ( Collection $c ) => $c->put( 'key', 1 ) ],
			'prepend'      => [ fn ( Collection $c ) => $c->prepend( 1 ) ],
			'prepend_many' => [ fn ( Collection $c ) => $c->prepend_many( 'ok', 1 ) ],
			'offsetSet'    => [ function ( Collection $c ) { $c[] = 1; } ],
			'offsetSet key' => [ function ( Collection $c ) { $c['key'] = 1; } ],
			'transform'    => [ fn ( Collection $c ) => $c->transform( fn ( $v ) => strlen( $v ) ) ],
			'splice'       => [ fn ( Collection $c ) => $c->splice( 0, 1, [ 1 ] ) ],
			'splice scalar' => [ fn ( Collection $c ) => $c->splice( 0, 1, 1 ) ],
			'pad'          => [ fn ( Collection $c ) => $c->pad( 5, 1 ) ],
			'merge'        => [ fn ( Collection $c ) => $c->merge( [ 1 ] ) ],
			'concat'       => [ fn ( Collection $c ) => $c->concat( [ 1 ] ) ],
			'union'        => [ fn ( Collection $c ) => $c->union( [ 5 => 1 ] ) ],
			'replace'      => [ fn ( Collection $c ) => $c->replace( [ 1 ] ) ],
		];
	}

	#[DataProvider( 'mutations' )]
	public function test_it_rejects_invalid_items_on_mutation( callable $mutation ): void {
		$collection = new String_Collection( [ 'a', 'b' ] );

		try {
			$mutation( $collection );
			$this->fail( 'Expected an InvalidArgumentException.' );
		} catch ( InvalidArgumentException ) {
			// The collection is left untouched when the write is rejected.
			$this->assertSame( [ 'a', 'b' ], $collection->all() );
		}
	}

	public function test_valid_mutations_are_applied(): void {
		$collection = new String_Collection( [ 'a' ] );

		$collection->push( 'b' )->add( 'c' )->put( 'key', 'd' )->prepend( 'z' );
		$collection[] = 'e';
		$collection->transform( fn ( $v ) => strtoupper( $v ) );

		$this->assertSame( [ 0 => 'Z', 1 => 'A', 2 => 'B', 3 => 'C', 'key' => 'D', 4 => 'E' ], $collection->all() );
	}

	public function test_type_preserving_methods_keep_the_strict_class(): void {
		$collection = new Int_Collection( [ 3, 1, 2, 2 ] );

		$this->assertSame( Int_Collection::class, ( $collection->filter( fn ( $i ) => $i > 1 ) )::class );
		$this->assertSame( Int_Collection::class, ( $collection->sort() )::class );
		$this->assertSame( Int_Collection::class, ( $collection->unique() )::class );
		$this->assertSame( Int_Collection::class, ( $collection->values() )::class );
		$this->assertSame( Int_Collection::class, ( $collection->reverse() )::class );
		$this->assertSame( Int_Collection::class, ( $collection->slice( 1 ) )::class );
		$this->assertSame( Int_Collection::class, ( $collection->merge( [ 4 ] ) )::class );
		$this->assertSame( Int_Collection::class, ( $collection->duplicates() )::class );
		$this->assertSame( Int_Collection::class, ( $collection->key_by( fn ( $i ) => "k{$i}" ) )::class );
	}

	public function test_map_keeps_the_strict_class_when_results_match(): void {
		$result = String_Collection::make( [ 'a', 'b' ] )->map( fn ( $v ) => strtoupper( $v ) );

		$this->assertInstanceOf( String_Collection::class, $result );
		$this->assertSame( [ 'A', 'B' ], $result->all() );
	}

	public function test_map_falls_back_to_a_base_collection(): void {
		$result = String_Collection::make( [ 'a', 'bb' ] )->map( fn ( $v ) => strlen( $v ) );

		$this->assertSame( Collection::class, $result::class );
		$this->assertSame( [ 1, 2 ], $result->all() );
	}

	/**
	 * @return array<string, array{callable, array<mixed>}>
	 */
	public static function type_changing_methods(): array {
		return [
			'map_with_keys'     => [ fn ( Collection $c ) => $c->map_with_keys( fn ( $v ) => [ $v => strlen( $v ) ] ), [ 'a' => 1, 'bb' => 2 ] ],
			'map_to_dictionary' => [ fn ( Collection $c ) => $c->map_to_dictionary( fn ( $v ) => [ $v => $v ] ), [ 'a' => [ 'a' ], 'bb' => [ 'bb' ] ] ],
			'map_to_groups'     => [ fn ( Collection $c ) => $c->map_to_groups( fn ( $v ) => [ strlen( $v ) => $v ] )->map->all(), [ 1 => [ 'a' ], 2 => [ 'bb' ] ] ],
			'flat_map'          => [ fn ( Collection $c ) => $c->flat_map( fn ( $v ) => [ strlen( $v ) ] ), [ 1, 2 ] ],
			'map_into'          => [ fn ( Collection $c ) => $c->map_into( Stringable::class )->map( fn ( $s ) => (string) $s ), [ 'a', 'bb' ] ],
			'map_to_integers'   => [ fn ( Collection $c ) => $c->map_to_integers(), [ 0, 0 ] ],
			'keys'              => [ fn ( Collection $c ) => $c->keys(), [ 0, 1 ] ],
			'flip'              => [ fn ( Collection $c ) => $c->flip(), [ 'a' => 0, 'bb' => 1 ] ],
			'count_by'          => [ fn ( Collection $c ) => $c->count_by(), [ 'a' => 1, 'bb' => 1 ] ],
			'combine'           => [ fn ( Collection $c ) => $c->combine( [ 1, 2 ] ), [ 'a' => 1, 'bb' => 2 ] ],
			'zip'               => [ fn ( Collection $c ) => $c->zip( [ 1, 2 ] )->map->all(), [ [ 'a', 1 ], [ 'bb', 2 ] ] ],
			'cross_join'        => [ fn ( Collection $c ) => $c->cross_join( [ 1 ] ), [ [ 'a', 1 ], [ 'bb', 1 ] ] ],
			'group_by'          => [ fn ( Collection $c ) => $c->group_by( fn ( $v ) => strlen( $v ) )->map->all(), [ 1 => [ 'a' ], 2 => [ 'bb' ] ] ],
			'only_children'     => [ fn ( Collection $c ) => $c->only_children( [ 0 ] ), [ [ 'a' ], [ 'bb' ] ] ],
			'merge_recursive'   => [ fn ( Collection $c ) => $c->merge_recursive( [ 'x' => 'y' ] )->merge_recursive( [ 'x' => 'z' ] ), [ 'a', 'bb', 'x' => [ 'y', 'z' ] ] ],
		];
	}

	/**
	 * @param array<mixed> $expected
	 */
	#[DataProvider( 'type_changing_methods' )]
	public function test_type_changing_methods_fall_back_to_a_base_collection( callable $method, array $expected ): void {
		$result = $method( new String_Collection( [ 'a', 'bb' ] ) );

		$this->assertInstanceOf( Collection::class, $result );
		$this->assertEquals( $expected, $result->all() );
	}

	public function test_type_changing_methods_on_nested_values(): void {
		$collection = new class( [ [ 'a', [ 'b' ] ], [ 'c' ] ] ) extends Strict_Collection {
			protected function type(): string {
				return 'array';
			}
		};

		$this->assertSame( Collection::class, $collection->collapse()::class );
		$this->assertSame( [ 'a', [ 'b' ], 'c' ], $collection->collapse()->all() );
		$this->assertSame( [ 'a', 'b', 'c' ], $collection->flatten()->all() );
		$this->assertSame( [ 'a', 'c' ], $collection->pluck( 0 )->all() );
		$this->assertSame( [ 3, 2 ], $collection->map_spread( fn ( ...$args ) => count( $args ) )->all() );
	}

	public function test_int_collection_keeps_its_class_for_int_results(): void {
		$collection = new Int_Collection( [ 1, 2 ] );

		$this->assertSame( Int_Collection::class, ( $collection->keys() )::class );
		$this->assertSame( Int_Collection::class, ( $collection->map( fn ( $i ) => $i * 2 ) )::class );
		$this->assertSame( Int_Collection::class, ( $collection->map_to_integers() )::class );
	}

	public function test_trim_on_a_non_string_collection(): void {
		$result = Int_Collection::make( [ 1, 2 ] )->trim();

		$this->assertSame( Collection::class, $result::class );
		$this->assertSame( [ '1', '2' ], $result->all() );
		$this->assertInstanceOf( String_Collection::class, String_Collection::make( [ ' a ' ] )->trim() );
	}

	public function test_grouping_methods_return_strict_groups(): void {
		$collection = new Int_Collection( [ 1, 2, 3, 4 ] );

		foreach ( [
			$collection->chunk( 2 ),
			$collection->split( 2 ),
			$collection->split_in( 2 ),
			$collection->sliding( 2 ),
			$collection->chunk_while( fn ( $value, $key, $chunk ) => $value === $chunk->last() + 1 ),
			$collection->partition( fn ( $i ) => $i > 2 ),
		] as $groups ) {
			$this->assertSame( Collection::class, $groups::class );
			$this->assertNotEmpty( $groups );
			$this->assertContainsOnlyInstancesOf( Int_Collection::class, $groups );
		}

		$this->assertSame( [ [ 1, 2 ], [ 3, 4 ] ], $collection->chunk( 2 )->map->values()->map->all()->all() );
		$this->assertSame( [ [ 3, 4 ], [ 1, 2 ] ], $collection->partition( fn ( $i ) => $i > 2 )->map->values()->map->all()->all() );
	}

	public function test_static_constructors(): void {
		$this->assertSame( [ 1, 2, 3 ], Int_Collection::range( 1, 3 )->all() );
		$this->assertSame( [ 1, 2 ], Int_Collection::times( 2 )->all() );
		$this->assertSame( [ 'a1', 'a2' ], String_Collection::times( 2, fn ( $i ) => "a{$i}" )->all() );
		$this->assertSame( String_Collection::class, ( String_Collection::wrap( 'a' ) )::class );

		$this->expectException( InvalidArgumentException::class );

		String_Collection::times( 2 );
	}

	public function test_aggregates(): void {
		$collection = new Int_Collection( [ 1, 2, 2, 3 ] );

		$this->assertSame( 2, $collection->median() );
		$this->assertSame( [ 2 ], $collection->mode() );
		$this->assertSame( 8, $collection->sum() );
	}

	public function test_to_base(): void {
		$base = String_Collection::make( [ 'a' ] )->to_base()->push( 1 );

		$this->assertSame( Collection::class, $base::class );
		$this->assertSame( [ 'a', 1 ], $base->all() );
	}

	public function test_accepts(): void {
		$this->assertTrue( String_Collection::make()->accepts( 'a' ) );
		$this->assertFalse( String_Collection::make()->accepts( 1 ) );
	}

	public function test_ensure_passes_for_matching_items(): void {
		$collection = new Collection( [ 'a', 1, new ArrayObject() ] );

		$this->assertSame( $collection, $collection->ensure( [ 'string', 'int', Countable::class ] ) );
	}

	public function test_ensure_throws_for_mismatched_items(): void {
		$this->expectException( UnexpectedValueException::class );
		$this->expectExceptionMessage( "Collection should only include [string, int] items, but [float] was found at key [foo]." );

		( new Collection( [ 'a', 'foo' => 1.5 ] ) )->ensure( [ 'string', 'int' ] );
	}
}
