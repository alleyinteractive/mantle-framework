<?php
namespace Mantle\Tests\Database\Model;

use Mantle\Database\Attributes\Object_Name;
use Mantle\Database\Model\Post;
use Mantle\Database\Model\Registration\Register_Rest_Fields;
use Mantle\Testing\FrameworkTestCase;
use Mantle\Testing\Utils;

class RestFieldTest extends FrameworkTestCase {
	public function test_rest_field(): void {
		Testable_Model_With_Rest_Field::boot_if_not_booted();

		$post_id = static::factory()->post->create();

		$this->get( rest_url( "/wp/v2/posts/{$post_id}" ) )
			->assertOk()
			->assertJsonPath( 'id', $post_id )
			->assertJsonPath( 'field-to-register', 'value to return' );
	}
}

#[Object_Name( 'post' )]
class Testable_Model_With_Rest_Field extends Post {
	use Register_Rest_Fields;

	protected static function boot(): void {
		static::register_field(
			'field-to-register',
			static function() {
				return 'value to return';
			}
		);
	}
}
