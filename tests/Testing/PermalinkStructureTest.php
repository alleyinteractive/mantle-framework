<?php
namespace Mantle\Tests\Testing;

use Mantle\Testing\Attributes\PermalinkStructure;
use Mantle\Testing\FrameworkTestCase;
use Mantle\Testing\Utils;
use WP_Post_Type;
use WP_Taxonomy;

class PermalinkStructureTest extends FrameworkTestCase {
	protected function setUp(): void {
		parent::setUp();

		// Set the site's timezone.
		update_option( 'timezone_string', 'America/New_York' );
	}

	public function test_default_permalink_structure(): void {
		$this->assertSame(
			Utils::DEFAULT_PERMALINK_STRUCTURE,
			get_option( 'permalink_structure' ),
		);

		$post = static::factory()->post->create_and_get( [
			'post_date' => '2018-01-01 00:00:00',
			'post_name' => 'test-post',
		] );

		$permalink = get_permalink( $post );

		$this->assertSame( home_url( '/2018/01/01/test-post/' ), $permalink );

		// Ensure the permalink can be reached by the testing framework.
		$this->get( $permalink )
			->assertOk()
			->assertQueriedObject( $post )
			->assertQueryTrue( 'is_single', 'is_singular' );
	}

	public function test_custom_permalink_structure(): void {
		$this->set_permalink_structure( '/blog/%year%/%postname%/' );

		$this->assertSame(
			'/blog/%year%/%postname%/',
			get_option( 'permalink_structure' ),
		);

	$post = static::factory()->post->create_and_get( [
			'post_date' => '2018-01-01 00:00:00',
			'post_name' => 'test-post-custom',
		] );

		$permalink = get_permalink( $post );

		$this->assertSame( home_url( '/blog/2018/test-post-custom/' ), $permalink );

		// Ensure the permalink can be reached by the testing framework.
		$this->get( $permalink )
			->assertOk()
			->assertQueriedObject( $post )
			->assertQueryTrue( 'is_single', 'is_singular' );
	}

	public function test_no_permalinks(): void {
		$this->set_permalink_structure( '' );

		$this->assertEmpty( get_option( 'permalink_structure' ) );

		$post_id = static::factory()->post->create();

		$this->assertIsInt( $post_id );

		$permalink = get_permalink( $post_id );

		$this->assertSame( home_url( '?p=' . $post_id ), $permalink );

		// Ensure the permalink can be reached by the testing framework.
		$this->get( $permalink )
			->assertOk()
			->assertQueriedObjectId( $post_id )
			->assertQueryTrue( 'is_single', 'is_singular' );
	}

	#[PermalinkStructure( '/articles/%postname%/' )]
	public function test_permalink_structure_attribute(): void {
		$this->assertSame(
			'/articles/%postname%/',
			get_option( 'permalink_structure' ),
		);

		$post = static::factory()->post->create_and_get( [
			'post_name' => 'attribute-post',
		] );

		$permalink = get_permalink( $post );

		$this->assertSame( home_url( '/articles/attribute-post/' ), $permalink );

		// Ensure the permalink can be reached by the testing framework.
		$this->get( $permalink )
			->assertOk()
			->assertQueriedObject( $post )
			->assertQueryTrue( 'is_single', 'is_singular' );
	}

	/**
	 * A post type and taxonomy registered on 'init' (see tests/bootstrap.php)
	 * only get their rewrites when the permalink structure is set before 'init'.
	 */
	public function test_types_registered_on_init_have_rewrites(): void {
		$post_type = get_post_type_object( 'mantle_init_type' );

		$this->assertInstanceOf( WP_Post_Type::class, $post_type );
		$this->assertIsArray( $post_type->rewrite );
		$this->assertArrayHasKey( 'with_front', $post_type->rewrite );

		$taxonomy = get_taxonomy( 'mantle_init_tax' );

		$this->assertInstanceOf( WP_Taxonomy::class, $taxonomy );
		$this->assertIsArray( $taxonomy->rewrite );
		$this->assertArrayHasKey( 'with_front', $taxonomy->rewrite );
	}

	public function test_post_type_archive_registered_on_init(): void {
		$this->assertSame(
			home_url( '/mantle-init-type/' ),
			get_post_type_archive_link( 'mantle_init_type' ),
		);

		static::factory()->post->create( [ 'post_type' => 'mantle_init_type' ] );

		$this->get( get_post_type_archive_link( 'mantle_init_type' ) )
			->assertOk()
			->assertQueryTrue( 'is_post_type_archive', 'is_archive' );
	}

	public function test_term_archive_registered_on_init(): void {
		$term_id = static::factory()->term->create( [ 'taxonomy' => 'mantle_init_tax' ] );

		$this->assertIsInt( $term_id );

		$link = get_term_link( $term_id, 'mantle_init_tax' );

		$this->assertIsString( $link );
		$this->assertStringContainsString( '/mantle-init-tax/', $link );

		$this->get( $link )
			->assertOk()
			->assertQueryTrue( 'is_tax', 'is_archive' );
	}
}
