<?php
namespace Mantle\Tests\Database\Builder;

use Carbon\Carbon;
use Mantle\Database\Model\Post;
use Mantle\Database\Model\Term;
use Mantle\Database\Query\Post_Query_Builder as Builder;
use Mantle\Database\Query\Post_Query_Builder;
use Mantle\Support\Collection;
use Mantle\Testing\Concerns\Refresh_Database;
use Mantle\Testing\FrameworkTestCase;
use Mantle\Testing\Utils;
use PHPUnit\Framework\Attributes\DataProvider;

use function Mantle\Support\Helpers\collect;

class PostQueryBuilderTest extends FrameworkTestCase {
	use Refresh_Database;

	protected function setUp(): void {
		parent::setUp();

		Utils::delete_all_data();

		$name = Another_Testable_Post::get_object_name();

		$this->assertNotEmpty( $name );

		register_post_type( strtolower( $name ) );
	}

	protected function tearDown(): void {
		parent::tearDown();
		$name = Another_Testable_Post::get_object_name();

		$this->assertNotNull( $name );

		unregister_post_type( $name );
	}

	public function test_post_by_name(): void {
		$post = static::factory()->post->create( [ 'post_name' => 'post-to-find' ] );

		$first = Testable_Post::whereSlug( 'post-to-find' )->first();

		$this->assertInstanceOf( Testable_Post::class, $first );
		$this->assertSame( 'post-to-find', $first->slug() );
		$this->assertSame( $post, $first->id() );
	}

	public function test_post_by_name_not_found(): void {
		static::factory()->post->create( [ 'post_name' => 'post-to-not-find' ] );

		$first = Testable_Post::whereSlug( 'post-name-we-are-looking-for' )->first();

		$this->assertNull( $first );
	}

	public function test_post_by_name_override(): void {
		static::factory()->post->create( [ 'post_name' => 'post-to-find' ] );

		$b = Testable_Post::whereSlug( 'post-name-we-are-looking-for' )
			->whereSlug( 'post-to-find' );

		$first = Testable_Post::whereSlug( 'post-name-we-are-looking-for' )
			->whereSlug( 'post-to-find' )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( 'post-to-find', $first->slug() );
	}

	public function test_post__in(): void {
		$post_ids = static::factory()->post->create_ordered_set( 10 );

		// Shuffle to get a random order
		$post_ids = collect( $post_ids )->shuffle()->values()->all();

		$results = Builder::create( Testable_Post::class )
			->whereIn( 'id', $post_ids )
			->orderByPostIn( 'asc' )
			->get();

		$this->assertNotEmpty( $results );

		// Ensure the order matches.
		foreach ( $post_ids as $i => $post_id ) {
			$this->assertSame( $post_id, $results->all()[ $i ]->id() );
		}
	}

	public function test_where_array(): void {
		$post = static::factory()->post->create_and_get( [ 'post_name' => 'another-post-to-find' ] );
		$result = Builder::create( Testable_Post::class )
			->where(
				[
					'name' => $post->post_name,
				]
			)
			->first();

		$this->assertInstanceOf( Testable_Post::class, $result );

		$this->assertSame( $post->ID, $result->id() );
	}

	public function test_post_meta(): void {
		$post_id = $this->get_random_post_id();
		update_post_meta( $post_id, 'meta-key', 'the-meta-value' );

		$first = Builder::create( Testable_Post::class )
			->whereMeta( 'meta-key', 'the-meta-value' )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( $post_id, $first->id() );
	}

	public function test_post_meta_or(): void {
		$post_id = $this->get_random_post_id();
		update_post_meta( $post_id, 'meta-key', 'the-meta-value' );

		$first = Builder::create( Testable_Post::class )
			->whereMeta( 'something', 'different' )
			->orWhereMeta( 'meta-key', 'the-meta-value' )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( $post_id, $first->id() );
	}

	public function test_post_meta_and(): void {
		$post_id = $this->get_random_post_id();
		update_post_meta( $post_id, 'meta-key', 'the-meta-value' );
		update_post_meta( $post_id, 'another-meta-key', 'another-meta-value' );

		$first = Builder::create( Testable_Post::class )
			->whereMeta( 'meta-key', 'the-meta-value' )
			->andWhereMeta( 'another-meta-key', 'another-meta-value' )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( $post_id, $first->id() );

		// Test against a post with only one meta value.
		$post_id_2 = $this->get_random_post_id();
		update_post_meta( $post_id_2, 'meta-key', 'the-meta-value' );

		$first = Builder::create( Testable_Post::class )
			->whereMeta( 'meta-key', 'the-meta-value' )
			->andWhereMeta( 'another-meta-key', 'another-meta-value' )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( $post_id, $first->id() );
	}

	public function test_term_query(): void {
		$post_id = $this->get_random_post_id();
		$term = static::factory()->term->create_and_get();
		wp_set_object_terms( $post_id, $term->term_id, $term->taxonomy, true );

		$first = Builder::create( Testable_Post::class )
			->whereTerm( $term )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( $post_id, $first->id() );
	}

	public function test_term_or_query(): void {
		$post_id = $this->get_random_post_id();
		$term_other = static::factory()->term->create();

		$this->assertIsInt( $term_other );
		$term = static::factory()->term->create_and_get();
		wp_set_object_terms( $post_id, $term->term_id, $term->taxonomy, true );

		$first = Builder::create( Testable_Post::class )
			->whereTerm( $term_other )
			->orWhereTerm( $term )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( $post_id, $first->id() );
	}

	public function test_term_and_query(): void {
		$post_id = $this->get_random_post_id();
		$term_other = static::factory()->term->create();

		$this->assertIsInt( $term_other );
		$term = static::factory()->term->create();

		$this->assertIsInt( $term );
		wp_set_object_terms( $post_id, [ $term_other, $term ], 'post_tag', true );

		$first = Builder::create( Testable_Post::class )
			->whereTerm( $term_other )
			->andWhereTerm( $term )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( $post_id, $first->id() );

		// Test against a post with only one term.
		$post_id_2 = $this->get_random_post_id();
		wp_set_object_terms( $post_id_2, [ $term_other ], 'post_tag', true );

		$first = Builder::create( Testable_Post::class )
			->whereTerm( $term_other )
			->andWhereTerm( $term )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( $post_id, $first->id() );
	}

	public function test_term_query_from_term_model(): void {
		$post_id = $this->get_random_post_id();
		$term_other = static::factory()->term->create();

		$this->assertIsInt( $term_other );
		$term = Testable_Post_Tag::find_or_fail( static::factory()->term->create_and_get() );

		wp_set_object_terms( $post_id, $term->id(), $term->taxonomy(), true );

		$first = Builder::create( Testable_Post::class )
			->whereTerm( $term_other )
			->orWhereTerm( $term )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( $post_id, $first->id() );
	}

	public function test_query_by_author(): void {
		$user_id = static::factory()->user->create();

		$this->assertIsInt( $user_id );

		$post_id = $this->get_random_post_id();
		wp_update_post(
			[
				'ID'          => $post_id,
				'post_author' => $user_id,
			]
		);

		$first = Builder::create( Testable_Post::class )
			->whereAuthor( $user_id )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );
		$this->assertSame( $post_id, $first->id() );

		$first = Builder::create( Testable_Post::class )
			->whereIn( 'author', [ $user_id ] )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );

		$this->assertSame( $post_id, $first->id() );
	}

	public function test_query_by_author_name(): void {
		$user = static::factory()->user->create_and_get();
		$post_id = $this->get_random_post_id();
		wp_update_post(
			[
				'ID'          => $post_id,
				'post_author' => $user->ID,
			]
		);

		$first = Builder::create( Testable_Post::class )
			->whereAuthorName( $user->user_nicename )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );
		$this->assertSame( $post_id, $first->id() );
	}

	public function test_query_with_multiple(): void {
		Utils::delete_all_data();

		$post_a = static::factory()->post->create( [ 'post_date' => Carbon::now()->subWeek()->subHour()->toDateTimeString() ] );

		$this->assertIsInt( $post_a );
		$post_b = static::factory()->post->create( [
			'post_date' => Carbon::now()->subWeek()->toDateTimeString(),
			'post_type' => Another_Testable_Post::get_object_name(),
		] );

		$this->assertIsInt( $post_b );

		// Create some posts after for some randomness.
		static::factory()->post->create_many( 10 );
		static::factory()->post->create_many( 10, [ 'post_type' => Another_Testable_Post::get_object_name() ] );

		update_post_meta( $post_a, 'shared-meta', 'meta-value' );
		update_post_meta( $post_b, 'shared-meta', 'meta-value' );

		update_post_meta( $post_a, 'meta-a', 'meta-value-a' );
		update_post_meta( $post_b, 'meta-b', 'meta-value-b' );

		$get = Post_Query_Builder::create( [ Testable_Post::class, Another_Testable_Post::class ] )
			->whereMeta( 'shared-meta', 'meta-value' )
			->orderBy( 'post_date', 'ASC' )
			->get();

		$this->assertCount( 2, $get );
		$this->assertSame( $post_a, $get->all()[0]->id() );
		$this->assertSame( $post_b, $get->all()[1]->id() );

		// Check querying one.
		$get = Post_Query_Builder::create( [ Testable_Post::class, Another_Testable_Post::class ] )
			->whereMeta( 'meta-b', 'meta-value-b' )
			->get();

		$this->assertCount( 1, $get );
		$this->assertSame( $post_b, $get->all()[0]->id() );
	}

	public function test_delete_posts(): void {
		Utils::delete_all_data();

		static::factory()->post->create_many( 10 );

		$post_ids = static::factory()->post->create_many(
			10,
			[
				'meta' => [
					'meta-key' => 'meta-value',
				]
			]
		);

		static::factory()->post->create_many( 10 );

		// Attempt to delete the posts.
		Testable_Post::whereMeta( 'meta-key', 'meta-value' )->delete( true );

		// Ensure the posts are deleted.
		foreach ( $post_ids as $post_id ) {
			$this->assertEmpty( get_post( $post_id ) );
		}
	}

	public function test_query_clauses(): void {
		$applied_count = 0;
		$post_id       = $this->get_random_post_id();

		$first = Testable_Post::query()
			->add_clause(
				static function ( array $clauses ) use ( &$applied_count, $post_id ) {
					$applied_count++;

					$clauses['where'] .= ' AND ID = ' . $post_id;

					return $clauses;
				}
			)
			->first();

		$this->assertInstanceOf( Testable_Post::class, $first );
		$this->assertSame( $post_id, $first->id() );

		$next = Testable_Post::first();

		$this->assertNotSame( $post_id, $next->id() );
		$this->assertSame( 1, $applied_count ); // The clauses should only be applied once.
	}

	public function test_chunk(): void {
		static::factory()->post->create_many( 101 );

		$last_page = null;
		$count     = 0;
		$ids       = new Collection();

		$result = Testable_Post::chunk( 10, function ( Collection $results, int $page ) use ( &$count, &$last_page, &$ids ) {
			if ( ! isset( $last_page ) ) {
				$last_page = $page;
			} else {
				$this->assertGreaterThan( $last_page, $page );
			}

			$count += count( $results );

			if ( $page <= 10 ) {
				$this->assertCount( 10, $results );
			} else {
				$this->assertCount( 1, $results );
			}

			// Ensure that all the posts are unique from the previous ones.
			$new_ids = $results->pluck( 'id' );

			$this->assertEmpty(
				$new_ids->intersect( $ids )
			);

			$ids = $ids->merge( $new_ids );
		} );

		$this->assertTrue( $result );
		$this->assertSame( 101, $count );
	}

	public function test_chunk_short_circuit(): void {
		static::factory()->post->create_many( 101 );

		$count = 0;

		$result = Testable_Post::chunk( 10, static function ( Collection $results, int $page ) use ( &$count ) {
			$count += count( $results );

			return false;
		} );

		$this->assertFalse( $result );
		$this->assertSame( 10, $count );
	}

	public function test_chunk_by_id(): void {
		$post_ids = static::factory()->post->create_many( 105 );

		$last_page = null;
		$count     = 0;
		$ids       = new Collection();

		$result = Testable_Post::chunk_by_id( 10, function ( Collection $results, int $page ) use ( &$count, &$last_page, &$ids ) {
			if ( isset( $last_page ) ) {
				$this->assertGreaterThan( $last_page, $page );
			}

			$count += $results->count();

			if ( $page <= 10 ) {
				$this->assertCount( 10, $results );
			} else {
				$this->assertCount( 5, $results );
			}

			// Ensure that all the posts are unique from the previous ones.
			$new_ids = $results->pluck( 'id' );

			$this->assertEmpty( $new_ids->intersect( $ids ) );

			$ids = $ids->merge( $new_ids );

			// Delete all the posts that were returned for true chunk by ID.
			$results->each( static fn ( Testable_Post $post ) => $post->delete( true ) );

			$last_page = $page;
		} );

		$this->assertTrue( $result );
		$this->assertSame( 105, $count );

		$this->assertNull( get_post( collect( $post_ids )->last() ) );
	}

	public function test_each(): void {
		$post_ids = static::factory()->post->create_many( 100 );

		$ids = new Collection();

		Testable_Post::each( static function ( Testable_Post $post ) use ( &$ids ) {
			$ids->push( $post->id() );
		} );

		$this->assertEquals( collect( $post_ids )->sort()->values(), $ids->sort()->values() );
	}

	public function test_each_by_id(): void {
		$post_ids = static::factory()->post->create_many( 100 );

		$ids = new Collection();

		Testable_Post::each_by_id( static function ( Testable_Post $post ) use ( &$ids ) {
			$ids->push( $post->id() );

			$post->delete( true );
		} );

		$this->assertEquals( collect( $post_ids )->sort()->values(), $ids->sort()->values() );

		$this->assertNull( get_post( collect( $post_ids )->last() ) );
	}

	public function test_map(): void {
		$post_ids = static::factory()->post->create_many( 100 );

		$ids = Testable_Post::query()->map( static function ( Testable_Post $post ) {
			return [ 'id' => $post->id() ];
		} );

		$this->assertEquals(
			collect( $post_ids )->map( static function ( $id ) {
				return [ 'id' => $id ];
			} )->sort()->values(),
			$ids->sort()->values()
		);
	}

	public function test_where_raw(): void {
		$post_id = static::get_random_post_id();

		$result = Testable_Post::query()
			->where_raw( 'ID', $post_id ) // @phpstan-ignore argument.type (int passed on purpose; where_raw $operator parameter is ?string)
			->first();

		$this->assertInstanceOf( Testable_Post::class, $result );

		$this->assertSame( $result->id(), $post_id );
	}

	public function test_where_raw_empty_list(): void {
		global $wpdb;

		$post_id = static::get_random_post_id();

		$this->assertCount( 0, Testable_Post::query()->where( 'id', $post_id )->where_raw( 'ID', 'IN', [] )->get() );
		$this->assertSame( '', $wpdb->last_error );

		$this->assertCount( 1, Testable_Post::query()->where( 'id', $post_id )->where_raw( 'ID', 'NOT IN', [] )->get() );
		$this->assertSame( '', $wpdb->last_error );

		$this->assertCount( 0, Testable_Post::query()->where( 'id', $post_id )->where_raw( 'ID', '=', [] )->get() );
		$this->assertSame( '', $wpdb->last_error );
	}

	public function test_where_raw_like(): void {
		$post_id = static::get_random_post_id();

		$result = Testable_Post::query()
			->where_raw( 'post_title', 'LIKE', get_the_title( $post_id ) )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $result );

		$this->assertSame( $result->id(), $post_id );

		$post_id = Testable_Post::factory()->create( [
			'post_title' => 'This is a post title',
		] );

		$result = Testable_Post::query()
			->order_by( 'id', 'asc' )
			->where_raw( 'post_title', 'LIKE', 'This is a%' )
			->first();

		$this->assertInstanceOf( Testable_Post::class, $result );

		$this->assertSame( $result->id(), $post_id );
	}

	public function test_where_in_raw(): void {
		$post_ids = static::factory()->post->create_many( 10 );

		// Shuffle to get a random order
		$post_ids = collect( $post_ids )->shuffle()->values();

		$expected = $post_ids->random( 3 )->values();

		$results = Builder::create( Testable_Post::class )
			->whereRaw( 'ID', 'IN', $expected->all() )
			->orderBy( 'id', 'asc' )
			->get();

		$this->assertNotEmpty( $results );

		$this->assertCount( 3, $results );
		$this->assertSame(
			$expected->sort()->values()->all(),
			$results->pluck( 'id' )->all()
		);
	}

	public function test_where_in_raw_escapes_array_values(): void {
		$post_id = static::factory()->post->create();
		static::factory()->post->create_many( 3 );

		$results = Builder::create( Testable_Post::class )
			->whereRaw( 'ID', 'IN', [ $post_id, '0) OR 1=1 -- ' ] )
			->get();

		$this->assertSame( [ $post_id ], $results->pluck( 'id' )->all() );
	}

	public function test_where_in_raw_with_strings(): void {
		$post_id = static::factory()->post->create( [ 'post_title' => "It's a title" ] );
		static::factory()->post->create( [ 'post_title' => 'Another title' ] );

		$results = Builder::create( Testable_Post::class )
			->whereRaw( 'post_title', 'IN', [ "It's a title", 'Missing title' ] )
			->get();

		$this->assertSame( [ $post_id ], $results->pluck( 'id' )->all() );
	}

	public function test_where_raw_or(): void {
		$post_id = static::get_random_post_id();

		$result = Testable_Post::whereRaw( 'ID', 'unknown' )
			->orWhereRaw( 'ID', $post_id ) // @phpstan-ignore argument.type (int passed on purpose; where_raw $operator parameter is ?string)
			->first();

		$this->assertInstanceOf( Testable_Post::class, $result );

		$this->assertSame( $result->id(), $post_id );
	}

	public function test_multiple_order_by_query_args(): void {
		$args = Testable_Post::query()
			->orderBy( 'post_title', 'asc' )
			->orderBy( 'post_date', 'desc' )
			->get_query_args();

		$this->assertEquals( [ 'post_title' => 'ASC', 'post_date' => 'DESC' ], $args['orderby'] );
	}

	public function test_multiple_order_by(): void {
		$b     = static::factory()->post->create( [ 'post_title' => 'B', 'post_date' => '2020-01-05 00:00:00' ] );
		$a_old = static::factory()->post->create( [ 'post_title' => 'A', 'post_date' => '2020-01-01 00:00:00' ] );
		$a_new = static::factory()->post->create( [ 'post_title' => 'A', 'post_date' => '2020-01-03 00:00:00' ] );

		$ids = Testable_Post::query()
			->orderBy( 'post_title', 'asc' )
			->orderBy( 'post_date', 'desc' )
			->get()
			->pluck( 'id' )
			->all();

		$this->assertEquals( [ $a_new, $a_old, $b ], $ids );
	}

	public function test_count_does_not_modify_query(): void {
		static::factory()->post->create_many( 3 );

		$query = Testable_Post::query()->take( 2 );

		$this->assertEquals( 3, $query->count() );
		$this->assertCount( 2, $query->get() );
		$this->assertTrue( $query->exists() );
		$this->assertCount( 2, $query->get() );
	}

	public function test_count(): void {
		static::factory()->post->create_many( 14, [ 'post_status' => 'draft' ] );
		static::factory()->post->create_many( 17, [ 'post_status' => 'publish' ] );

		$this->assertSame( 14, Testable_Post::whereStatus( 'draft' )->count() );
		$this->assertSame( 17, Testable_Post::whereStatus( 'publish' )->count() );
		$this->assertSame( 31, Testable_Post::anyStatus()->count() );

		$post_id = static::get_random_post_id();

		$this->assertSame( 1, Testable_Post::whereIn( 'id', [ $post_id ] )->count() );
	}

	public function test_found_rows(): void {
		static::factory()->post->create_many( 25 );

		$query = Testable_Post::query()
			->take( 10 )
			->get();

		$this->assertCount( 10, $query );
		$this->assertSame( 25, $query->found_rows() );

		$models = $query->models();

		$this->assertNotInstanceOf( \Mantle\Database\Query\Collection::class, $models );
		$this->assertCount( 1, $models );
	}

	public function test_no_found_rows_true(): void {
		static::factory()->post->create_many( 10 );

		$query = Testable_Post::query()
			->withNoFoundRows()
			->take( 10 )
			->get();

		$this->assertCount( 10, $query );
		$this->assertNull( $query->found_rows() );
	}

	public function test_post_by_date(): void {
		$old_date = Carbon::now( wp_timezone() )->subMonth();
		$now      = Carbon::now( wp_timezone() );

		$old_post_id = Testable_Post::factory()->create( [
			'post_date' => $old_date->toDateTimeString(),
		] );

		$now_post_id = Testable_Post::factory()->create( [
			'post_date' => $now->toDateTimeString(),
		] );

		$this->assertSame(
			$old_post_id,
			Testable_Post::whereDate( $old_date )->first()?->id(),
		);

		$this->assertSame(
			$now_post_id,
			Testable_Post::query()->whereDate( $now )->first()?->id(),
		);

		$this->assertSame(
			$old_post_id,
			Testable_Post::query()->where( 'date', $old_date )->first()?->id(),
		);

		$this->assertSame(
			$now_post_id,
			Testable_Post::query()->whereDate( $old_date, '!=' )->first()?->id(),
		);

		$this->assertSame(
			$old_post_id,
			Testable_Post::query()->whereDate( $now, '!=' )->first()?->id(),
		);
	}

	public function test_post_by_modified_date(): void {
		$old_date = Carbon::now( wp_timezone() )->subMonth();
		$now      = Carbon::now( wp_timezone() );

		$old_post_id = Testable_Post::factory()->create();

		$this->assertIsInt( $old_post_id );
		$now_post_id = Testable_Post::factory()->create();

		$this->assertIsInt( $now_post_id );

		$this->update_post_modified( $old_post_id, $old_date );
		$this->update_post_modified( $now_post_id, $now );

		$this->assertSame(
			$old_post_id,
			Testable_Post::query()->whereModifiedDate( $old_date )->first()?->id(),
		);

		$this->assertSame(
			$now_post_id,
			Testable_Post::query()->whereModifiedDate( $now )->first()?->id(),
		);

		$this->assertSame(
			$now_post_id,
			Testable_Post::query()->whereModifiedDate( $old_date, '!=' )->first()?->id(),
		);

		$this->assertSame(
			$old_post_id,
			Testable_Post::query()->whereModifiedDate( $now, '!=' )->first()?->id(),
		);
	}

	/**
	 * @dataProvider date_comparison_provider
	 *
	 * @param array<int, mixed> $args
	 */
	#[DataProvider( 'date_comparison_provider' )]
	public function test_date_comparisons( int $expected, string $method, array $args ): void {
		$start = static::date_comparison_start();

		static::factory()->post->create_ordered_set( 20, [], $start->clone() );

		$this->assertSame(
			$expected,
			Testable_Post::query()->{$method}( ...$args )->count(),
		);
	}

	/**
	 * A fixed starting date for the ordered set of posts used by the date
	 * comparison tests.
	 *
	 * Using a fixed, absolute date (rather than one relative to `now()`) ensures
	 * the data provider and the test body resolve to the exact same start. When
	 * the start was computed with `Carbon::now()->subMonth()->startOfDay()` in
	 * both places, a CI run that crossed midnight would evaluate the provider on
	 * one day and the test body on the next, shifting the post dates relative to
	 * the query boundaries and producing intermittent failures.
	 */
	protected static function date_comparison_start(): Carbon {
		return Carbon::parse( '2020-01-01 00:00:00', wp_timezone() );
	}

	/**
	 * @return array<string, array{int, string, array<int, Carbon>}>
	 */
	public static function date_comparison_provider(): array {
		$start = static::date_comparison_start();

		return [
			// Older than now should return all posts.
			'older_than_now' => [ 20, 'olderThan', [ Carbon::now( wp_timezone() ) ] ],
			// Older than the start date should return no posts.
			'older_than_start' => [ 0, 'olderThan', [ $start ] ],
			// Older than or equal to the start date should return the first post.
			'older_than_or_equal_to_start' => [ 1, 'olderThanOrEqualTo', [ $start ] ],
			// Older than 5 hrs from start should return 5 posts.
			'older_than_5_hrs' => [ 5, 'olderThan', [ $start->clone()->addHours( 5 ) ] ],
			// Newer than 5 hrs from start should return 14 posts.
			'newer_than_5_hrs' => [ 14, 'newerThan', [ $start->clone()->addHours( 5 ) ] ],
			// Newer than or equal to 5 hrs from start should return 15 posts.
			'newer_than_or_equal_to_5_hrs' => [ 15, 'newerThanOrEqualTo', [ $start->clone()->addHours( 5 ) ] ],
			// Older than the middle post should return 10 posts.
			'older_than_middle' => [ 10, 'olderThan', [ $start->clone()->addHours( 10 ) ] ],
			// Newer than the middle post should return 10 posts.
			'newer_than_middle' => [ 10, 'newerThanOrEqualTo', [ $start->clone()->addHours( 10 ) ] ],
		];
	}

	/**
	 * Get a random post ID, ensures the post ID is not the last in the set.
	 *
	 * @param array<string, mixed> $args Arguments for the posts.
	 * @return integer
	 */
	protected static function get_random_post_id( $args = [] ): int {
		$post_ids = static::factory()->post->create_many( 11, $args );
		array_pop( $post_ids );
		return $post_ids[ array_rand( $post_ids ) ];
	}

	public function test_query_by_enum(): void {
		$post = static::factory()->post
			->with_meta( [
				'example-meta' => Testable_Meta_Values::Meta_Value_A,
				Testable_Meta_Values::Meta_Key_A->value => Testable_Meta_Values::Meta_Value_A,
				Testable_Meta_Values::Meta_Key_B->value => Testable_Meta_Values::Meta_Value_B,
			] )
			->as_models()
			->create_and_get();

		$this->assertSame(
			Testable_Meta_Values::Meta_Value_A->value,
			$post->get_meta( 'example-meta' ),
		);

		$this->assertSame(
			Testable_Meta_Values::Meta_Value_B->value,
			$post->get_meta( Testable_Meta_Values::Meta_Key_B->value ),
		);

		$this->assertEmpty(
			Testable_Post::whereMeta( Testable_Meta_Values::Meta_Key_A->value, 'unknown' )->first(),
		);

		$this->assertSame(
			$post->id(),
			Testable_Post::whereMeta( 'example-meta', Testable_Meta_Values::Meta_Value_A )->first()?->id(),
		);

		$this->assertSame(
			$post->id(),
			Testable_Post::whereMeta( Testable_Meta_Values::Meta_Key_A, Testable_Meta_Values::Meta_Value_A )->first()?->id(),
		);
	}
}

class Testable_Post extends Post {
	public static $object_name = 'post';
}

class Another_Testable_Post extends Post {
	public static $object_name = 'example-post-type';
}

class Testable_Post_Tag extends Term {
	public static $object_name = 'post_tag';
}

enum Testable_Meta_Values: string {
	case Meta_Key_A = 'meta-key-a';
	case Meta_Key_B = 'meta-key-b';
	case Meta_Value_A = 'meta-value-a';
	case Meta_Value_B = 'meta-value-b';
}
