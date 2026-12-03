<?php
/**
 * Facade class file.
 *
 * @package Mantle
 */

namespace Mantle\Facade;

use Mantle\Contracts\Application;
use Mantle\Facade\Attributes\Facade_Accessor;
use Mantle\Support\Reflector;
use RuntimeException;

/**
 * Mantle Facade
 *
 * Provides a static interface to classes provided by the application's
 * service container. Provides a simple static interface to core functionality
 * and promotes ease of testability. Each facade declares the container binding
 * it resolves with the #[Facade_Accessor] attribute.
 */
abstract class Facade {
	/**
	 * The application instance being facaded.
	 */
	protected static ?Application $app = null;

	/**
	 * The resolved object instances.
	 *
	 * @var array<mixed>
	 */
	protected static $resolved_instances;

	/**
	 * Get the container binding the facade resolves, from its #[Facade_Accessor] attribute.
	 *
	 * @throws RuntimeException If the facade has no #[Facade_Accessor] attribute.
	 */
	final protected static function facade_accessor(): string {
		$attribute = Reflector::class_attribute( static::class, Facade_Accessor::class );

		if ( ! $attribute ) {
			throw new RuntimeException( sprintf( '%s is missing the #[%s] attribute.', static::class, Facade_Accessor::class ) );
		}

		return $attribute->accessor;
	}

	/**
	 * Clear the resolved instances by the Facade.
	 */
	public static function clear_resolved_instances(): void {
		static::$resolved_instances = [];
	}

	/**
	 * Clear a resolved facade instance.
	 *
	 * @param string $name Instance name.
	 */
	public static function clear_resolved_instance( string $name ): void {
		unset( static::$resolved_instances[ $name ] );
	}

	/**
	 * Get the application instance for the Facade.
	 */
	public static function get_facade_application(): ?Application {
		return static::$app;
	}

	/**
	 * Set the application instance for the Facade.
	 *
	 * @param \Mantle\Contracts\Application $app Application instance.
	 */
	public static function set_facade_application( ?Application $app = null ): void {
		static::$app = $app;
	}

	/**
	 * Hotswap the underlying instance behind the facade.
	 *
	 * @param mixed $instance Object instance.
	 */
	public static function swap( $instance ): void {
		static::$resolved_instances[ self::facade_accessor() ] = $instance;

		if ( isset( static::$app ) ) {
			static::$app->instance( self::facade_accessor(), $instance );
		}
	}

	/**
	 * Get the Facade's Root Instance
	 *
	 * @return mixed
	 */
	protected static function get_facade_root() {
		return static::resolve_facade_instance( self::facade_accessor() );
	}

	/**
	 * Resolve the Facade Instance with the Application's Container
	 *
	 * @param string $name Name of the Facade Accessor.
	 * @return mixed
	 */
	protected static function resolve_facade_instance( $name ) {
		if ( isset( static::$resolved_instances[ $name ] ) ) {
			return static::$resolved_instances[ $name ];
		}

		if ( static::$app instanceof \Mantle\Contracts\Application ) {
			static::$resolved_instances[ $name ] = static::$app[ $name ];
			return static::$resolved_instances[ $name ];
		}

		return null;
	}

	/**
	 * Handle dynamic, static calls to the object.
	 *
	 * @param string $method Method invoked.
	 * @param array  $args Arguments to pass to the method.
	 * @return mixed
	 *
	 * @throws \RuntimeException Throw on missing Facade root.
	 */
	public static function __callStatic( string $method, array $args ) {
		$instance = static::get_facade_root();

		if ( ! $instance ) {
			throw new RuntimeException( 'A facade root has not been set. Have you booted the application? Try using bootloader()->boot()?' );
		}

		return $instance->$method( ...$args );
	}
}
