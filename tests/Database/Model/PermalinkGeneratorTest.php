<?php
namespace Mantle\Tests\Database\Model;

use Mantle\Database\Attributes\Alias;
use Mantle\Database\Attributes\ObjectName;
use Mantle\Database\Model\Permalink_Generator;
use Mantle\Database\Model\Post;
use Mantle\Testing\FrameworkTestCase;

class PermalinkGeneratorTest extends FrameworkTestCase {
	public function test_generate_permalink(): void {
		$post  = static::factory()->post->create_and_get();
		$model = Testable_Post_Generator::find_or_fail( $post->ID );

		$this->assertSame(
			home_url( '/base/' . $post->post_name ),
			(string) Permalink_Generator::create( '/base/{slug}', $model ),
		);
	}

	public function test_generate_permalink_alias(): void {
		$post  = static::factory()->post->create_and_get();
		$model = Testable_Post_Alias::find_or_fail( $post->ID );

		$this->assertSame(
			home_url( '/url-base/' . $post->post_name ),
			(string) Permalink_Generator::create( '/url-base/{slug_alias}', $model ),
		);
	}
}

#[ObjectName( 'post' )]
class Testable_Post_Generator extends Post {}

#[ObjectName( 'post' )]
#[Alias( 'slug_alias', 'post_name' )]
class Testable_Post_Alias extends Post {}
