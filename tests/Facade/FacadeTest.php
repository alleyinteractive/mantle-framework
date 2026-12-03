<?php
namespace Mantle\Tests\Facade;

use Mantle\Facade;
use Mantle\Facade\Attributes\Facade_Accessor;
use Mantle\Testing\FrameworkTestCase;
use RuntimeException;

class FacadeTest extends FrameworkTestCase {
	protected function setUp(): void {
		parent::setUp();

		app()->instance( 'facade-test', new Example_Facade_Root( 'attribute' ) );
	}

	public function test_it_resolves_the_accessor_from_the_attribute(): void {
		$this->assertSame( 'attribute', Example_Attribute_Facade::name() );
	}

	public function test_it_inherits_the_attribute_from_a_parent_facade(): void {
		$this->assertSame( 'attribute', Example_Child_Attribute_Facade::name() );
	}

	public function test_it_swaps_the_instance_behind_an_attribute_facade(): void {
		Example_Attribute_Facade::swap( new Example_Facade_Root( 'swapped' ) );

		$this->assertSame( 'swapped', Example_Attribute_Facade::name() );
		$this->assertSame( 'swapped', app( 'facade-test' )->name() );
	}

	public function test_a_facade_without_an_accessor_throws(): void {
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( Example_Missing_Accessor_Facade::class . ' is missing the #[Mantle\Facade\Attributes\Facade_Accessor] attribute.' );

		Example_Missing_Accessor_Facade::name();
	}

	public function test_framework_facades_declare_the_accessor_attribute(): void {
		$facades = [
			Facade\App::class         => 'app',
			Facade\Asset::class       => 'asset.manager',
			Facade\Blade::class       => 'blade.compiler',
			Facade\Cache::class       => 'cache',
			Facade\Config::class      => 'config',
			Facade\Console::class     => \Mantle\Contracts\Console\Kernel::class,
			Facade\Event::class       => 'events',
			Facade\Http::class        => \Mantle\Http_Client\Factory::class,
			Facade\Log::class         => 'log',
			Facade\Queue::class       => 'queue',
			Facade\Request::class     => 'request',
			Facade\Route::class       => 'router',
			Facade\Schedule::class    => 'scheduler',
			Facade\Storage::class     => 'filesystem',
			Facade\View::class        => 'view',
			Facade\View_Finder::class => 'view.loader',
			Facade\View_Loader::class => 'view.loader',
		];

		foreach ( $facades as $facade => $accessor ) {
			$attribute = ( new \ReflectionClass( $facade ) )->getAttributes( Facade_Accessor::class )[0] ?? null;

			$this->assertNotNull( $attribute, "{$facade} is missing the #[Facade_Accessor] attribute." );
			$this->assertSame( $accessor, $attribute->newInstance()->accessor, $facade );
			$this->assertFalse( method_exists( $facade, 'get_facade_accessor' ), "{$facade} still defines get_facade_accessor()." );
		}
	}
}

class Example_Facade_Root {
	public function __construct( protected string $name ) {}

	public function name(): string {
		return $this->name;
	}
}

/**
 * @method static string name()
 */
#[Facade_Accessor( 'facade-test' )]
class Example_Attribute_Facade extends Facade\Facade {}

/**
 * @method static string name()
 */
class Example_Child_Attribute_Facade extends Example_Attribute_Facade {}

/**
 * @method static string name()
 */
class Example_Missing_Accessor_Facade extends Facade\Facade {}
