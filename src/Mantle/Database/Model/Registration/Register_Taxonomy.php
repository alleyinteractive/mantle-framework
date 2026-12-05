<?php
/**
 * Register_Taxonomy trait file.
 *
 * @package Mantle
 */

namespace Mantle\Database\Model\Registration;

use Mantle\Contracts\Database\Registrable as Registrable_Contract;
use Mantle\Database\Attributes\Taxonomy;
use Mantle\Database\Model\Concerns\Custom_Term_Link;
use Mantle\Database\Model\Model;
use Mantle\Database\Model\Model_Exception;
use Mantle\Support\Reflector;

/**
 * Model Trait to allow a taxonomy to be registered for a model.
 *
 * The taxonomy is registered with the model's Taxonomy attribute, merged
 * with a `get_registration_args()` method for arguments that can't be constants.
 *
 * @mixin \Mantle\Database\Model\Term
 * @mixin \Mantle\Contracts\Database\Registrable
 */
trait Register_Taxonomy {
	use Custom_Term_Link;

	/**
	 * Register the taxonomy.
	 */
	public static function boot_register_taxonomy(): void {
		\add_action( 'init', [ self::class, 'register_object' ] );
	}

	/**
	 * Register the taxonomy for the model.
	 *
	 * @throws Model_Exception Thrown when registering a taxonomy that is already registered.
	 */
	public static function register_object(): void {
		$taxonomy = static::get_object_name();

		if ( ! $taxonomy ) {
			throw new Model_Exception( 'Unable to register taxonomy (no taxonomy name provided).' );
		}

		if ( \taxonomy_exists( $taxonomy ) ) {
			throw new Model_Exception( 'Unable to register taxonomy (taxonomy already exists): ' . $taxonomy );
		}

		\register_taxonomy( $taxonomy, static::get_taxonomy_object_types(), static::get_taxonomy_registration_args() );
	}

	/**
	 * Get the object types for the model from its Taxonomy attribute.
	 * Supports WordPress object names or the Mantle Model class name.
	 *
	 * @return string[]
	 * @throws Model_Exception Thrown on invalid class name being passed to object types.
	 */
	protected static function get_taxonomy_object_types(): array {
		$attribute    = static::configuration_attributes( Taxonomy::class, 'object_types' )[0] ?? null;
		$object_types = $attribute ? $attribute->object_types : static::$object_types;

		if ( empty( $object_types ) || ! is_array( $object_types ) ) { // @phpstan-ignore-line
			return [];
		}

		foreach ( $object_types as $key => $object_type ) {
			// Detect a class name being used.
			if ( str_contains( (string) $object_type, '\\' ) && class_exists( $object_type ) ) {
				// Ensure the class name uses the Registrable Contract.
				if ( ! in_array( Registrable_Contract::class, class_implements( $object_type ), true ) || ! is_subclass_of( $object_type, Model::class ) ) {
					throw new Model_Exception( 'Unknown object type class provided: ' . $object_type );
				}

				// Convert the object type to the object's registration name.
				$object_types[ $key ] = (string) $object_type::get_object_name();
			}
		}

		return array_values( $object_types );
	}

	/**
	 * Get the arguments to register the taxonomy with.
	 *
	 * @return array<mixed>
	 */
	protected static function get_taxonomy_registration_args(): array {
		$args = Reflector::class_attribute( static::class, Taxonomy::class )->args ?? [];

		if ( method_exists( static::class, 'get_registration_args' ) ) {
			$args = array_merge( $args, static::get_registration_args() );
		}

		return $args;
	}

	/**
	 * Add taxonomy to object type.
	 *
	 * @throws Model_Exception Thrown when unable to add taxonomy to object type.
	 *
	 * @param string $object_type Object type to add.
	 */
	public function add_to_object_type( string $object_type ): void {
		$name = method_exists( $this, 'get_registration_name' )
			? $this->get_registration_name()
			: static::get_object_name();

		if ( empty( $name ) ) {
			throw new Model_Exception( 'Unable to add taxonomy to object type (no taxonomy name provided).' );
		}

		\register_taxonomy_for_object_type( $name, $object_type );
	}
}
