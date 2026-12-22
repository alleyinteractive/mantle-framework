<?php

namespace Mantle\Tests\Database\Factory;

use Mantle\Database\Attributes\FactoryFor;
use Mantle\Database\Attributes\ObjectName;
use Mantle\Database\Attributes\UseFactory;
use Mantle\Database\Factory;
use Mantle\Database\Factory\Post_Factory;
use Mantle\Database\Model;
use Mantle\Database\Model\Post;
use Mantle\Support\Collection;
use Mantle\Support\Reflector;
use Mantle\Testing\FrameworkTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

use function Mantle\Support\Helpers\with;

#[Group( 'factory' )]
class FactoryTest extends FrameworkTestCase {
	public function test_create_basic_model(): void {
		$factory = Post::factory();

		$this->assertInstanceOf( Factory\Post_Factory::class, with( $factory ) );
		$post = $factory->create_and_get();

		$this->assertInstanceOf( Post::class, with( $post ) );
	}

	public function test_definition_runs_once_per_create(): void {
		$factory = new Counting_Post_Factory( app()->make( \Faker\Generator::class ) );

		$post_ids = $factory->create_many( 5 );

		$this->assertCount( 5, $post_ids );
		$this->assertEquals( 5, $factory->definition_calls );
		$this->assertEquals( 0, $factory->middleware->count() );

		$factory->create();

		$this->assertEquals( 6, $factory->definition_calls );
	}

	public function test_create_many(): void {
		$factory = Post::factory();

		$this->assertInstanceOf( Factory\Post_Factory::class, with( $factory ) );
		$post_ids = $factory->create_many( 5 );

		$this->assertCount( 5, $post_ids );

		if ( method_exists( $this, 'assertContainsOnlyInt' ) ) { // @phpstan-ignore function.alreadyNarrowedType (guard keeps lowest PHPUnit working; assertContainsOnlyInt is missing before 11.x and assertContainsOnly is removed in newer versions)
			$this->assertContainsOnlyInt( $post_ids ); // @phpstan-ignore method.alreadyNarrowedType (guard keeps lowest PHPUnit working; assertContainsOnlyInt is missing before 11.x and assertContainsOnly is removed in newer versions)
		} else {
			$this->assertContainsOnly( 'int', $post_ids ); // @phpstan-ignore method.notFound (guard keeps lowest PHPUnit working; assertContainsOnlyInt is missing before 11.x and assertContainsOnly is removed in newer versions)
		}
	}

	public function test_collect_many(): void {
		$factory = Post::factory();

		$this->assertInstanceOf( Factory\Post_Factory::class, with( $factory ) );
		$posts = $factory->collect_many( 5 );

		$this->assertCount( 5, $posts );
	}

	public function test_create_many_and_get(): void {
		$factory = Post::factory();

		$this->assertInstanceOf( Factory\Post_Factory::class, with( $factory ) );
		$posts = $factory->create_many_and_get( 5 );

		$this->assertCount( 5, $posts );
		$this->assertContainsOnlyInstancesOf( Post::class, $posts );
	}

	public function test_collect_many_and_get(): void {
		$factory = Post::factory();

		$this->assertInstanceOf( Factory\Post_Factory::class, with( $factory ) );
		$posts = $factory->collect_many_and_get( 5 );

		$this->assertCount( 5, $posts );
		$this->assertContainsOnlyInstancesOf( Post::class, $posts->all() );
	}

	public function test_create_model_with_custom_factory(): void {
		$factory = Testable_Post_With_Factory::factory();

		$this->assertInstanceOf( Testable_Post_Factory::class, with( $factory ) );
		$post = $factory->create_and_get();

		$this->assertInstanceOf( Testable_Post_With_Factory::class, with( $post ) );
		// Ensure that the post's definition was used.
		$this->assertSame( 'Title from the custom factory', $post->post_title );
	}

	public function test_create_model_with_scope(): void {
		$post = Testable_Post_With_Factory::factory()->custom_state()->create_and_get();

		$this->assertSame( 'Title from the custom state', $post->post_title );
	}

	public function test_first_or_create(): void {
		$post = Testable_Post::factory()->first_or_create(
			[ 'post_title' => 'Unique Title' ],
			[ 'post_content' => 'Content for the unique title' ]
		);

		$this->assertInstanceOf( Testable_Post::class, with( $post ) );
		$this->assertSame( 'Unique Title', $post->post_title );
		$this->assertSame( 'Content for the unique title', $post->post_content );

		$post2 = Testable_Post::factory()->first_or_create(
			[ 'post_title' => 'Unique Title' ],
			[ 'post_content' => 'Content for the unique title' ]
		);

		$this->assertSame( $post->ID, $post2->ID );
	}

	#[DataProvider( 'factory_resolve_custom_names' )]
	public function test_resolve_custom_names( string $model, string $expected ): void {
		$this->assertSame( $expected, Factory\Factory::resolve_custom_factory_name( $model ) );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function factory_resolve_custom_names(): array {
		return [
			'App\\Models\\Post' => [ 'App\\Models\\Post', 'App\\Database\\Factory\\Post_Factory' ],
			'App\\Models\\Term' => [ 'App\\Models\\Term', 'App\\Database\\Factory\\Term_Factory' ],
			'App\\Models\\User' => [ 'App\\Models\\User', 'App\\Database\\Factory\\User_Factory' ],
			'App\\Models\\Example' => [ 'App\\Models\\Example', 'App\\Database\\Factory\\Example_Factory' ],
		];
	}

	/**
	 * @param class-string<Model\Model> $model Model class name.
	 * @param string                    $expected Expected factory name.
	 */
	#[DataProvider( 'factory_resolve_default' )]
	public function test_resolve_default( string $model, string $expected ): void {
		$this->assertSame( $expected, Factory\Factory::default_factory_name( $model ) );
	}

	/**
	 * @return array<string, array{class-string<Model\Model>, string}>
	 */
	public static function factory_resolve_default(): array {
		return [
			Model\Attachment::class => [ Model\Attachment::class, Factory\Attachment_Factory::class ],
			Model\Post::class => [ Model\Post::class, Factory\Post_Factory::class ],
			Model\Term::class => [ Model\Term::class, Factory\Term_Factory::class ],
			Model\User::class => [ Model\User::class, Factory\User_Factory::class ],
			Model\Site::class => [ Model\Site::class, Factory\Blog_Factory::class ],
			Model\Comment::class => [ Model\Comment::class, Factory\Comment_Factory::class ],
			Testable_Post::class => [ Testable_Post::class, Factory\Post_Factory::class ],
			Testable_Category::class => [ Testable_Category::class, Factory\Term_Factory::class ],
		];
	}

	public function test_throws_exception_on_unknown_class(): void {
		$class = new class {};

		$this->expectException( \InvalidArgumentException::class );

		Factory\Factory::default_factory_name( $class::class ); // @phpstan-ignore argument.type (anonymous class passed on purpose; parameter expects a Model class-string)
	}

	public function test_create_multiple_fluently(): void {
		$post_ids = Testable_Post::factory()->count( 3 )->create()->all();

		$this->assertIsArray( $post_ids );
		$this->assertCount( 3, $post_ids );

		if ( method_exists( $this, 'assertContainsOnlyInt' ) ) { // @phpstan-ignore function.alreadyNarrowedType (guard keeps lowest PHPUnit working; assertContainsOnlyInt is missing before 11.x and assertContainsOnly is removed in newer versions)
			$this->assertContainsOnlyInt( $post_ids );
		} else {
			$this->assertContainsOnly( 'int', $post_ids ); // @phpstan-ignore method.notFound (guard keeps lowest PHPUnit working; assertContainsOnlyInt is missing before 11.x and assertContainsOnly is removed in newer versions)
		}

		$posts = Testable_Post::factory()->count( 12 )->create_and_get()->all();

		$this->assertIsArray( $posts );
		$this->assertCount( 12, $posts );
		$this->assertContainsOnlyInstancesOf( Testable_Post::class, $posts );

		$this->assertInstanceOf(
			Testable_Post::class,
			Testable_Post::factory()->count( 1 )->create_and_get(),
		);
	}

	public function test_create_multiple_fluently_with_scopes(): void {
		$posts = Testable_Post_With_Factory::factory()
			->count( 3 )
			->custom_state()
			->as_models()
			->create_and_get()
			->all();

		$this->assertIsArray( with( $posts ) );
		$this->assertCount( 3, $posts );

		$first = $posts[0] ?? null;

		$this->assertInstanceOf( Testable_Post_With_Factory::class, $first );
		$this->assertSame(
			'Title from the custom state',
			$first->title,
		);
	}

	public function test_factory_macro(): void {
		Post_Factory::macro(
			'with_custom_meta',
			fn () => $this->with_meta( [ 'custom_meta_key' => 'custom_meta_value' ] ),
		);

		$post_id = Testable_Post::factory()->with_custom_meta()->create(); // @phpstan-ignore method.notFound (macro with_custom_meta is registered on Post_Factory at the top of this test)

		$this->assertSame( 'custom_meta_value', get_post_meta( $post_id, 'custom_meta_key', true ) );
	}

	public function test_create_custom_post_type_model(): void {
		register_post_type(
			'custom_post_type',
			[
				'public' => true,
			]
		);

		$post = Testable_Custom_Post_Type::factory()->create_and_get();

		$this->assertInstanceOf( Testable_Custom_Post_Type::class, with( $post ) );
		$this->assertSame( 'custom_post_type', $post->post_type );
		$this->assertNotEmpty( $post->title );
		$this->assertNotEmpty( $post->content );
	}

	public function test_create_custom_taxonomy_model(): void {
		register_taxonomy(
			'custom_taxonomy',
			'post',
			[
				'public' => true,
			]
		);

		$post = Testable_Custom_Taxonomy::factory()->create_and_get();

		$this->assertInstanceOf( Testable_Custom_Taxonomy::class, with( $post ) );
		$this->assertSame( 'custom_taxonomy', $post->taxonomy );
		$this->assertNotEmpty( $post->name );
	}

	/**
	 * @param class-string<Factory\Factory> $factory Factory class name.
	 * @param class-string<Model\Model>     $model   Expected model class name.
	 */
	#[DataProvider( 'core_factory_models' )]
	public function test_core_factories_use_factory_for( string $factory, string $model ): void {
		$this->assertSame( $model, Reflector::class_attribute( $factory, FactoryFor::class )?->model );
	}

	/**
	 * @return array<string, array{class-string<Factory\Factory>, class-string<Model\Model>}>
	 */
	public static function core_factory_models(): array {
		return [
			'attachment'      => [ Factory\Attachment_Factory::class, Model\Attachment::class ],
			'blog'            => [ Factory\Blog_Factory::class, Model\Site::class ],
			'comment'         => [ Factory\Comment_Factory::class, Model\Comment::class ],
			'post'            => [ Factory\Post_Factory::class, Model\Post::class ],
			'term'            => [ Factory\Term_Factory::class, Model\Term::class ],
			'user'            => [ Factory\User_Factory::class, Model\User::class ],
			'byline manager'  => [ Factory\Plugins\Byline_Manager_Factory::class, Model\Post::class ],
			'co-authors plus' => [ Factory\Plugins\Co_Authors_Plus_Factory::class, Model\Post::class ],
		];
	}

	public function test_factory_for_sets_the_model(): void {
		$factory = app()->make( Testable_Factory_For_Post_Factory::class );

		$this->assertSame( Testable_Post::class, $factory->get_model() );
		$this->assertInstanceOf( Testable_Post::class, $factory->as_models()->create_and_get() );
	}

	public function test_with_model_overrides_factory_for(): void {
		$factory = app()->make( Testable_Factory_For_Post_Factory::class )->with_model( Testable_Custom_Post_Type::class );

		$this->assertSame( Testable_Custom_Post_Type::class, $factory->get_model() );
	}

	public function test_model_property_default_sets_the_model(): void {
		$factory = app()->make( Testable_Model_Property_Factory::class );

		$this->assertSame( Testable_Post::class, $factory->get_model() );
		$this->assertInstanceOf( Testable_Post::class, $factory->as_models()->create_and_get() );
	}

	public function test_factory_for_overrides_a_parent_model_property(): void {
		$this->assertSame( Testable_Custom_Post_Type::class, app()->make( Testable_Child_Factory_For_Factory::class )->get_model() );
	}

	/**
	 * @param class-string<Model\Post> $model Model class name.
	 */
	#[DataProvider( 'new_factory_models' )]
	public function test_new_factory_method_sets_the_factory( string $model ): void {
		$factory = $model::factory();

		$this->assertInstanceOf( Testable_Post_Factory::class, $factory );

		$post = $factory->create_and_get();

		$this->assertInstanceOf( $model, $post );
		$this->assertSame( 'Title from the custom factory', $post->post_title );
	}

	/**
	 * @return array<string, array{class-string<Model\Post>}>
	 */
	public static function new_factory_models(): array {
		return [
			'instance'                       => [ Testable_Post_With_New_Factory::class ],
			'class name'                     => [ Testable_Post_With_New_Factory_String::class ],
			'overriding a parent attribute' => [ Testable_Post_With_New_Factory_Over_Attribute::class ],
		];
	}

	public function test_use_factory_overrides_a_parent_new_factory(): void {
		$this->assertInstanceOf( Counting_Post_Factory::class, Testable_Post_With_Attribute_Over_New_Factory::factory() );
	}

	public function test_callable_as_attribute(): void {
		$post = Testable_Post::factory()->create_and_get( [
			'post_title' => static fn () => 'Title from callable',
		] );

		$this->assertSame( 'Title from callable', $post->post_title );
	}

	public function test_string_matching_global_function_name_as_attribute(): void {
		$post = Testable_Post::factory()->create_and_get( [
			'post_title' => 'Count',
		] );

		$this->assertSame( 'Count', $post->post_title );
	}
}

#[ObjectName( 'post' )]
class Testable_Post extends Model\Post {}

/**
 * @method static Testable_Post_Factory<static> factory()
 */
#[ObjectName( 'post' )]
#[UseFactory( Testable_Post_Factory::class )]
class Testable_Post_With_Factory extends Model\Post {}

#[ObjectName( 'category' )]
class Testable_Category extends Model\Term {}

/**
 * @template TModel of Model\Post
 *
 * @extends Factory\Post_Factory<TModel, \WP_Post, TModel>
 */
class Testable_Post_Factory extends Factory\Post_Factory {
	public function definition(): array {
		return [
			'title' => 'Title from the custom factory',
		];
	}

	public function custom_state(): static {
		return $this->state(
			static fn ( array $attributes ) => [
				'title' => 'Title from the custom state',
			]
		);
	}
}

#[ObjectName( 'custom_post_type' )]
class Testable_Custom_Post_Type extends Model\Post {}

#[ObjectName( 'custom_taxonomy' )]
class Testable_Custom_Taxonomy extends Model\Term {}

/**
 * @extends Post_Factory<Post, \WP_Post, Post>
 */
class Counting_Post_Factory extends Post_Factory {
	public int $definition_calls = 0;

	public function definition(): array {
		$this->definition_calls++;

		return parent::definition();
	}
}

/**
 * @extends Post_Factory<Testable_Post, \WP_Post, Testable_Post>
 */
#[FactoryFor( Testable_Post::class )]
class Testable_Factory_For_Post_Factory extends Post_Factory {}

/**
 * @extends Post_Factory<Testable_Post, \WP_Post, Testable_Post>
 */
class Testable_Model_Property_Factory extends Post_Factory {
	protected string $model = Testable_Post::class;
}

#[FactoryFor( Testable_Custom_Post_Type::class )]
class Testable_Child_Factory_For_Factory extends Testable_Model_Property_Factory {}

#[ObjectName( 'post' )]
class Testable_Post_With_New_Factory extends Model\Post {
	protected static function new_factory(): Factory\Factory|string|null {
		return app()->make( Testable_Post_Factory::class );
	}
}

#[ObjectName( 'post' )]
class Testable_Post_With_New_Factory_String extends Model\Post {
	protected static function new_factory(): Factory\Factory|string|null {
		return Testable_Post_Factory::class;
	}
}

#[ObjectName( 'post' )]
#[UseFactory( Counting_Post_Factory::class )]
class Testable_Post_With_Use_Factory extends Model\Post {}

class Testable_Post_With_New_Factory_Over_Attribute extends Testable_Post_With_Use_Factory {
	protected static function new_factory(): Factory\Factory|string|null {
		return Testable_Post_Factory::class;
	}
}

#[UseFactory( Counting_Post_Factory::class )]
class Testable_Post_With_Attribute_Over_New_Factory extends Testable_Post_With_New_Factory {}
