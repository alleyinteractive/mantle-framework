<?php
namespace Mantle\Tests\Database\Model\Registration;

use Mantle\Contracts\Database\Registrable;
use Mantle\Database\Attributes\ObjectName;
use Mantle\Database\Attributes\Taxonomy;
use Mantle\Database\Model\Model_Exception;
use Mantle\Database\Model\Registration\Register_Taxonomy;
use Mantle\Database\Model\Term;
use Mantle\Testing\FrameworkTestCase;

class RegisterTaxonomyTest extends FrameworkTestCase {
	protected function setUp(): void {
		parent::setUp();
		remove_all_actions( 'init' );
	}

	protected function tearDown(): void {
		parent::tearDown();
		unregister_taxonomy( 'test-taxonomy' );
	}

	public function test_register_taxonomy(): void {
		$taxonomy = 'test-taxonomy';

		$exists_before = taxonomy_exists( $taxonomy );
		$this->assertFalse( $exists_before );

		Testable_Registration_Taxonomy::boot_register_taxonomy();

		// Allow the taxonomy to be registered.
		do_action( 'init' );

		$this->assertTrue( taxonomy_exists( $taxonomy ) );
	}

	public function test_invalid_taxonomy(): void {
		$taxonomy = 'category';

		$this->expectException( Model_Exception::class );
		$this->expectExceptionMessage( 'Unable to register taxonomy (taxonomy already exists): ' . $taxonomy );
		$this->assertTrue( taxonomy_exists( $taxonomy ) );

		Testable_Registration_Existing_Taxonomy::register_object();
	}
}

#[ObjectName( 'test-taxonomy' )]
#[Taxonomy( public: true )]
class Testable_Registration_Taxonomy extends Term implements Registrable {
	use Register_Taxonomy;
}

#[ObjectName( 'category' )]
#[Taxonomy( public: true )]
class Testable_Registration_Existing_Taxonomy extends Term implements Registrable {
	use Register_Taxonomy;
}
