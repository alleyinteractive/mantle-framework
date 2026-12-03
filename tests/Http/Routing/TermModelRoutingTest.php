<?php
namespace Mantle\Tests\Http\Routing;

use Mantle\Contracts\Database\Registrable;
use Mantle\Database\Attributes\Object_Name;
use Mantle\Database\Model\Concerns\Custom_Term_Link;
use Mantle\Database\Model\Post;
use Mantle\Database\Model\Registration\Custom_Post_Permalink;
use Mantle\Database\Model\Registration\Register_Post_Type;
use Mantle\Database\Model\Registration\Register_Taxonomy;
use Mantle\Database\Model\Term;
use Mantle\Facade\Route;
use Mantle\Http\Controller;
use Mantle\Http\Routing\Middleware\Substitute_Bindings;
use Mantle\Http\Routing\Middleware\Wrap_Template;
use Mantle\Testing\Attributes\PermalinkStructure;
use Mantle\Testing\FrameworkTestCase;

class TermModelRoutingTest extends FrameworkTestCase {
	public function test_category_term(): void {
		Testable_Category_Model::boot_if_not_booted();

		Route::middleware( [ Substitute_Bindings::class ] )->group( static function () {
			Route::model( Testable_Category_Model::class, Testable_Term_Model_Controller::class );
		} );

		$category = Testable_Category_Model::create( [ 'name' => 'Example Category' ] );
		$post_id  = static::factory()->post->create();

		$this->assertIsInt( $post_id );

		wp_set_post_categories( $post_id, [ $category->id() ], true );

		$term_link = get_term_link( $category->id(), 'category' );

		$this->assertSame( home_url( '/custom-category-rewrite/' . $category->slug() ), $term_link );

		$term = get_term( $category->id() );

		$this->assertInstanceOf( \WP_Term::class, $term );

		$this
			->get( $term_link )
			->assertOk()
			->assertSee( $category->slug() )
			->assertQueriedObject( $term )
			->assertQueriedObjectId( $category->id() )
			->assertQueryTrue( 'is_archive', 'is_category', 'is_tax' );
	}

	public function test_tag_url(): void {
		$this->assertTrue( taxonomy_exists( 'post_tag' ) );

		// Account for an edge case where this was accidentally cleared during development of
		// another testing framework feature.
		$this->assertNotEmpty( $GLOBALS['wp_rewrite']->extra_permastructs['post_tag'] ?? [], 'The post_tag permastruct should be set up by default.' );

		$tag = static::factory()->tag->create( [ 'name' => 'Example Tag' ] );

		$this->assertIsInt( $tag );

		$this->assertSame( home_url( '/tag/example-tag/' ), get_term_link( $tag ) );
	}

	public function test_custom_taxonomy(): void {
		Testable_Custom_Taxonomy_Model::register_object();

		Route::middleware( [ Substitute_Bindings::class ] )->group( static function () {
			Route::model( Testable_Custom_Taxonomy_Model::class, Testable_Custom_Term_Model_Controller::class );
		} );

		$taxonomy = Testable_Custom_Taxonomy_Model::get_object_name();

		$this->assertIsString( $taxonomy );
		$this->assertTrue( taxonomy_exists( $taxonomy ) );

		$term = Testable_Custom_Taxonomy_Model::create(
			[
				'name' => 'Example Title',
			]
		);

		$post_id = static::factory()->post->create();

		$this->assertIsInt( $post_id );

		wp_set_object_terms( $post_id, [ $term->id() ], 'test_tax_test', true );

		$term_link = $term->permalink();

		$this->assertSame( home_url( '/test_tax_test/' . $term->slug() . '/' ), $term_link );

		$core_term = get_term( $term->id() );

		$this->assertInstanceOf( \WP_Term::class, $core_term );

		$this
			->get( $term_link )
			->assertOk()
			->assertContent( $term->slug() )
			->assertQueriedObject( $core_term )
			->assertQueriedObjectId( $term->id() )
			->assertQueryTrue( 'is_archive', 'is_tax' );
	}
}

#[Object_Name( 'category' )]
class Testable_Category_Model extends Term {
	use Custom_Term_Link;

	public static function get_route(): ?string {
		return '/custom-category-rewrite/{category}';
	}
}

class Testable_Term_Model_Controller extends Controller {
	public function show( Testable_Category_Model $category ): string {
		return $category->slug();
	}
}

#[Object_Name( 'test_tax_test' )]
class Testable_Custom_Taxonomy_Model extends Term implements Registrable {
	use Register_Taxonomy;

	public static function get_registration_args(): array {
		return [
			'public'      => true,
			'object_type' => [ 'post' ],
		];
	}
}

class Testable_Custom_Term_Model_Controller extends Controller {
	public function show( Testable_Custom_Taxonomy_Model $test_tax_test ): string {
		return $test_tax_test->slug();
	}
}
