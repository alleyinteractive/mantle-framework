<?php

declare(strict_types=1);

namespace Mantle\Tests\Database\Model;

use Mantle\Database\Attributes\Object_Name;
use Mantle\Database\Attributes\Primary_Key;
use Mantle\Database\Attributes\Query_Builder;
use Mantle\Database\Attributes\Table;
use Mantle\Database\Model\Attachment;
use Mantle\Database\Model\Database_Table_Model;
use Mantle\Database\Model\Post;
use Mantle\Database\Model\Term;
use Mantle\Database\Model\User;
use Mantle\Database\Query\Database_Query_Builder;
use Mantle\Database\Query\Post_Query_Builder;
use Mantle\Database\Query\Term_Query_Builder;
use Mantle\Testing\FrameworkTestCase;

class ModelIdentityAttributesTest extends FrameworkTestCase {
	public function test_object_name_attribute(): void {
		$this->assertSame( 'identity_book', Testable_Identity_Book::get_object_name() );
		$this->assertSame( 'identity_book', ( new Testable_Identity_Book() )->post_type );
	}

	public function test_object_name_is_inherited(): void {
		$this->assertSame( 'identity_book', Testable_Identity_Child_Book::get_object_name() );
	}

	public function test_object_name_on_child_wins_over_parent(): void {
		$this->assertSame( 'identity_novel', Testable_Identity_Novel::get_object_name() );
	}

	public function test_object_name_property_redeclared_below_the_attribute_wins(): void {
		$this->assertSame( 'identity_legacy_media', Testable_Identity_Legacy_Media::get_object_name() );
		$this->assertSame( 'identity_attribute_media', Testable_Identity_Attribute_Media::get_object_name() );
	}

	public function test_object_name_is_inferred_without_attribute(): void {
		$this->assertSame( 'testable_identity_inferred', Testable_Identity_Inferred::get_object_name() );
	}

	public function test_core_models_carry_object_names(): void {
		$this->assertSame( 'attachment', Attachment::get_object_name() );
		$this->assertSame( 'user', User::get_object_name() );
		$this->assertSame( 'identity_dynamic', Post::for( 'identity_dynamic' )::get_object_name() );
		$this->assertSame( 'identity_dynamic_tax', Term::for( 'identity_dynamic_tax' )::get_object_name() );
	}

	public function test_query_builder_attribute(): void {
		$this->assertSame( Post_Query_Builder::class, Post::get_query_builder_class() );
		$this->assertSame( Term_Query_Builder::class, Term::get_query_builder_class() );
		$this->assertSame( Database_Query_Builder::class, Testable_Identity_Table_Model::get_query_builder_class() );
		$this->assertNull( User::get_query_builder_class() );
		$this->assertSame( Testable_Identity_Query_Builder::class, Testable_Identity_Custom_Builder::get_query_builder_class() );
		$this->assertInstanceOf( Testable_Identity_Query_Builder::class, Testable_Identity_Custom_Builder::query() );
	}

	public function test_table_attribute(): void {
		$this->assertSame( 'identity_records', Testable_Identity_Table_Model::get_table_name() );
	}

	public function test_table_is_inferred_without_attribute(): void {
		$this->assertSame( 'testable_identity_inferred_table', TestableIdentityInferredTable::get_table_name() );
	}

	public function test_primary_key_attribute(): void {
		$this->assertSame( 'record_id', Testable_Identity_Table_Model::get_primary_key() );
		$this->assertSame( 'record_id', ( new Testable_Identity_Table_Model() )->get_key_name() );
		$this->assertSame( 'id', TestableIdentityInferredTable::get_primary_key() );
	}
}

#[Object_Name( 'identity_book' )]
class Testable_Identity_Book extends Post {}

class Testable_Identity_Child_Book extends Testable_Identity_Book {}

#[Object_Name( 'identity_novel' )]
class Testable_Identity_Novel extends Testable_Identity_Book {}

class Testable_Identity_Inferred extends Post {}

class Testable_Identity_Legacy_Media extends Attachment {
	public static $object_name = 'identity_legacy_media';
}

#[Object_Name( 'identity_attribute_media' )]
class Testable_Identity_Attribute_Media extends Testable_Identity_Legacy_Media {}

/**
 * @extends Post_Query_Builder<Testable_Identity_Custom_Builder>
 */
class Testable_Identity_Query_Builder extends Post_Query_Builder {}

#[Object_Name( 'post' )]
#[Query_Builder( Testable_Identity_Query_Builder::class )]
class Testable_Identity_Custom_Builder extends Post {}

#[Table( 'identity_records' )]
#[Primary_Key( 'record_id' )]
class Testable_Identity_Table_Model extends Database_Table_Model {}

class TestableIdentityInferredTable extends Database_Table_Model {}
