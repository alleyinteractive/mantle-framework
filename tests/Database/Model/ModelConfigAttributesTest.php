<?php

declare(strict_types=1);

namespace Mantle\Tests\Database\Model;

use Mantle\Database\Attributes\Alias;
use Mantle\Database\Attributes\Appends;
use Mantle\Database\Attributes\Casts;
use Mantle\Database\Attributes\Guarded;
use Mantle\Database\Attributes\Hidden;
use Mantle\Database\Attributes\ObjectName;
use Mantle\Database\Attributes\Unguarded;
use Mantle\Database\Attributes\Visible;
use Mantle\Database\Attributes\With;
use Mantle\Database\Model\Comment;
use Mantle\Database\Model\Post;
use Mantle\Database\Model\Site;
use Mantle\Database\Model\Term;
use Mantle\Database\Model\User;
use Mantle\Testing\FrameworkTestCase;

class ModelConfigAttributesTest extends FrameworkTestCase {
	public function test_guarded_attribute(): void {
		$model = new Testable_Config_Post();

		$this->assertTrue( $model->is_guarded( 'post_author' ) );
		$this->assertFalse( $model->is_guarded( 'ID' ) );
	}

	public function test_unguarded_attribute(): void {
		$model = new Testable_Config_Unguarded_Post();

		$this->assertFalse( $model->is_model_guarded() );
		$this->assertFalse( $model->is_guarded( 'ID' ) );
	}

	public function test_unguarded_parent_overrides_guarded_child(): void {
		$model = new Testable_Config_Guarded_Child_Post();

		$this->assertFalse( $model->is_model_guarded() );
		$this->assertFalse( $model->is_guarded( 'post_author' ) );
	}

	public function test_hidden_attribute(): void {
		$array = ( new Testable_Config_Post( [ 'post_title' => 'Title', 'post_content' => 'Content' ] ) )->to_array();

		$this->assertArrayHasKey( 'post_title', $array );
		$this->assertArrayNotHasKey( 'post_content', $array );
	}

	public function test_hidden_attribute_adds_to_parent(): void {
		$array = ( new Testable_Config_Post( [ 'post_title' => 'Title', 'post_password' => 'secret' ] ) )->to_array();

		$this->assertArrayNotHasKey( 'post_password', $array );
		$this->assertSame( [ 'post_content', 'post_password' ], ( new Testable_Config_Post() )->get_hidden() );
	}

	public function test_visible_attribute(): void {
		$array = ( new Testable_Config_Visible_Post( [ 'post_title' => 'Title', 'post_content' => 'Content' ] ) )->to_array();

		$this->assertSame( [ 'post_title' => 'Title' ], $array );
	}

	public function test_casts_attribute(): void {
		$model = new Testable_Config_Post( [ 'menu_order' => '5' ] );

		$this->assertSame( 5, $model->menu_order );
	}

	public function test_appends_attribute(): void {
		$array = ( new Testable_Config_Post( [ 'post_title' => 'Title' ] ) )->to_array();

		$this->assertSame( 'appended', $array['config_append'] ?? null );
	}

	public function test_alias_attributes(): void {
		$this->assertTrue( Testable_Config_Post::has_attribute_alias( 'headline' ) );
		$this->assertSame( 'post_title', Testable_Config_Post::get_attribute_alias( 'headline' ) );
		$this->assertSame( 'post_excerpt', Testable_Config_Post::get_attribute_alias( 'summary' ) );
		$this->assertSame( 'post_name', Testable_Config_Post::get_attribute_alias( 'slug' ) );
		$this->assertFalse( Testable_Config_Post::has_attribute_alias( 'missing' ) );

		$model = new Testable_Config_Post( [ 'post_title' => 'Title' ] );

		$this->assertSame( 'Title', $model->get( 'headline' ) );
	}

	public function test_alias_on_child_wins_over_parent(): void {
		$this->assertSame( 'post_excerpt', Testable_Config_Post::get_attribute_alias( 'title' ) );
	}

	public function test_with_attribute(): void {
		$builder = Testable_Config_Post::query();

		$this->assertSame( [ 'related' ], ( fn () => $this->eager_load )->call( $builder ) );
	}

	public function test_core_models_carry_configuration(): void {
		$this->assertSame( 'post_title', Post::get_attribute_alias( 'title' ) );
		$this->assertSame( 'term_id', Term::get_attribute_alias( 'id' ) );
		$this->assertSame( 'display_name', User::get_attribute_alias( 'name' ) );
		$this->assertSame( 'comment_content', Comment::get_attribute_alias( 'description' ) );
		$this->assertSame( 'blog_id', Site::get_attribute_alias( 'id' ) );

		$this->assertTrue( ( new Post() )->is_guarded( 'ID' ) );
		$this->assertTrue( ( new Term() )->is_guarded( 'term_id' ) );
		$this->assertSame( [ 'post_password' ], ( new Post() )->get_hidden() );
	}

	public function test_property_redeclared_below_an_attribute_wins(): void {
		$model = new Testable_Config_Redeclared_Post();

		$this->assertSame( [ 'post_content' ], $model->get_hidden() );
		$this->assertSame( 'post_name', Testable_Config_Redeclared_Post::get_attribute_alias( 'handle' ) );
		$this->assertFalse( Testable_Config_Redeclared_Post::has_attribute_alias( 'title' ) );
	}
}

#[ObjectName( 'post' )]
#[Guarded( [ 'post_author' ] )]
#[Hidden( [ 'post_content' ] )]
#[Casts( [ 'menu_order' => 'int' ] )]
#[Appends( [ 'config_append' ] )]
#[Alias( 'headline', 'post_title' )]
#[Alias( 'summary', 'post_excerpt' )]
#[Alias( 'title', 'post_excerpt' )]
#[With( [ 'related' ] )]
class Testable_Config_Post extends Post {
	public function get_config_append_attribute(): string {
		return 'appended';
	}
}

#[ObjectName( 'post' )]
#[Unguarded]
class Testable_Config_Unguarded_Post extends Post {}

#[Guarded( [ 'post_author' ] )]
class Testable_Config_Guarded_Child_Post extends Testable_Config_Unguarded_Post {}

#[ObjectName( 'post' )]
#[Visible( [ 'post_title' ] )]
class Testable_Config_Visible_Post extends Post {}

#[ObjectName( 'post' )]
class Testable_Config_Redeclared_Post extends Post {
	protected static $aliases = [
		'handle' => 'post_name',
	];

	protected $hidden = [
		'post_content',
	];
}
