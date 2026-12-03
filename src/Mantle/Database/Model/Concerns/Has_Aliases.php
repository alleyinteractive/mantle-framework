<?php
/**
 * Has_Aliases trait file.
 *
 * @package Mantle
 */

namespace Mantle\Database\Model\Concerns;

use Mantle\Database\Attributes\Alias;

/**
 * Model Aliases
 */
trait Has_Aliases {
	/**
	 * Model aliases.
	 *
	 * @var array<string, string>
	 */
	protected static $aliases = [];

	/**
	 * Check if an alias exists for an attribute.
	 *
	 * @param string $attribute Attribute to check.
	 */
	public static function has_attribute_alias( string $attribute ): bool {
		return '' !== static::get_attribute_alias( $attribute );
	}

	/**
	 * Get an alias for an attribute from the model's Alias attributes.
	 *
	 * @param string $attribute Attribute to get alias for.
	 */
	public static function get_attribute_alias( string $attribute ): string {
		foreach ( static::configuration_attributes( Alias::class, 'aliases' ) as $alias ) {
			if ( $alias->alias === $attribute ) {
				return $alias->attribute;
			}
		}

		return static::$aliases[ $attribute ] ?? ''; // phpcs:ignore WordPressVIPMinimum.Variables.VariableAnalysis.StaticOutsideClass
	}
}
