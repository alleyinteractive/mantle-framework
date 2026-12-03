<?php

declare(strict_types=1);

namespace Mantle\Tests\Database\Model\Registration;

use Mantle\Contracts\Database\Registrable;
use Mantle\Database\Attributes\Model_Route;
use Mantle\Database\Attributes\ObjectName;
use Mantle\Database\Attributes\Post_Type;
use Mantle\Database\Attributes\Taxonomy;
use Mantle\Database\Model\Post;
use Mantle\Database\Model\Registration\Register_Post_Type;
use Mantle\Database\Model\Registration\Register_Taxonomy;
use Mantle\Database\Model\Term;
use Mantle\Testing\FrameworkTestCase;

class RegistrationAttributesTest extends FrameworkTestCase {
	public function test_post_type_attribute(): void {
		Testable_Attribute_Book::register_object();

		$object = get_post_type_object( 'attribute_book' );

		$this->assertInstanceOf( \WP_Post_Type::class, $object );
		$this->assertTrue( $object->public );
		$this->assertTrue( $object->show_in_rest );
		$this->assertSame( 'Books', $object->label );
	}

	public function test_registration_args_method_adds_dynamic_arguments(): void {
		Testable_Attribute_Dynamic_Book::register_object();

		$object = get_post_type_object( 'attr_dynamic_book' );

		$this->assertInstanceOf( \WP_Post_Type::class, $object );
		$this->assertTrue( $object->public );
		$this->assertSame( 'Dynamic Books', $object->label );
		$this->assertFalse( $object->show_in_menu );
	}

	public function test_taxonomy_attribute(): void {
		Testable_Attribute_Book::register_object();
		Testable_Attribute_Genre::register_object();

		$taxonomy = get_taxonomy( 'attribute_genre' );

		$this->assertInstanceOf( \WP_Taxonomy::class, $taxonomy );
		$this->assertTrue( $taxonomy->hierarchical );
		$this->assertSame( [ 'post', 'attribute_book' ], $taxonomy->object_type );
	}

	public function test_model_route_attribute(): void {
		$this->assertSame( '/news/{slug}', Testable_Attribute_Book::get_route() );
		$this->assertSame( '/genres/{attribute_genre}', Testable_Attribute_Genre::get_route() );
	}

	public function test_route_without_attribute_is_unchanged(): void {
		$this->assertSame( '/attr_dynamic_book/{slug}', Testable_Attribute_Dynamic_Book::get_route() );
	}
}

#[ObjectName( 'attribute_book' )]
#[Post_Type( public: true, show_in_rest: true, label: 'Books' )]
#[Model_Route( '/news/{slug}' )]
class Testable_Attribute_Book extends Post implements Registrable {
	use Register_Post_Type;
}

#[ObjectName( 'attr_dynamic_book' )]
#[Post_Type( public: true, label: 'Books' )]
class Testable_Attribute_Dynamic_Book extends Post implements Registrable {
	use Register_Post_Type;

	/**
	 * @return array<string, mixed>
	 */
	public static function get_registration_args(): array {
		return [
			'label'        => 'Dynamic Books',
			'show_in_menu' => false,
		];
	}
}

#[ObjectName( 'attribute_genre' )]
#[Taxonomy( object_types: [ 'post', Testable_Attribute_Book::class ], hierarchical: true )]
#[Model_Route( '/genres/{attribute_genre}' )]
class Testable_Attribute_Genre extends Term implements Registrable {
	use Register_Taxonomy;
}
