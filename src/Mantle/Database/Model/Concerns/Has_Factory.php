<?php
/**
 * Has_Factory trait file
 *
 * @package Mantle
 */

namespace Mantle\Database\Model\Concerns;

use Mantle\Container\Container;
use Mantle\Database\Attributes\UseFactory;
use Mantle\Database\Factory\Factory;
use Mantle\Database\Factory\Post_Factory;
use Mantle\Database\Factory\Term_Factory;
use Mantle\Support\Reflector;
use ReflectionMethod;

/**
 * Trait to add a factory to a model.
 *
 * @template TObject
 */
trait Has_Factory {
	/**
	 * Create a builder for the model.
	 *
	 * @param array<mixed>|callable $state Default state array or callable that will be invoked to set state.
	 * @return \Mantle\Database\Factory\Factory<static, TObject, static>
	 */
	public static function factory( array|callable|null $state = null ): Factory {
		$attributes      = Reflector::class_attributes( static::class, UseFactory::class );
		$declaring_class = ( new ReflectionMethod( static::class, 'new_factory' ) )->getDeclaringClass()->getName();
		$use_attribute   = count( $attributes ) > count( Reflector::class_attributes( $declaring_class, UseFactory::class ) );

		$factory = $use_attribute ? null : static::new_factory();

		if ( ! $factory ) {
			$factory = isset( $attributes[0] ) ? $attributes[0]->factory : Factory::factory_for_model( static::class );
		}

		if ( is_string( $factory ) ) {
			$factory = Container::get_instance()->make( $factory );
		}

		assert( $factory instanceof Factory );

		return $factory // @phpstan-ignore-line should return
			->as_models()
			->with_model( static::class )
			->when(
				$factory instanceof Post_Factory,
				static fn ( Post_Factory $factory ) => $factory->with_post_type( static::get_object_name() ), // @phpstan-ignore-line expects
			)
			->when(
				$factory instanceof Term_Factory,
				static fn ( Term_Factory $factory ) => $factory->with_taxonomy( static::get_object_name() ), // @phpstan-ignore-line expects
			)
			->when( is_array( $state ) || is_callable( $state ), static fn ( Factory $factory ) => $factory->state( $state ) ); // @phpstan-ignore-line argument.type
	}

	/**
	 * Build the model's factory at runtime, for a factory that can't be named in a #[UseFactory] attribute.
	 *
	 * An override is used unless a class below it has #[UseFactory].
	 *
	 * @return Factory<static, TObject, static>|class-string<Factory>|null
	 */
	protected static function new_factory(): Factory|string|null {
		return null;
	}
}
