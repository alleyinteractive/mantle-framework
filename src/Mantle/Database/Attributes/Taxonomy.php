<?php
/**
 * Taxonomy class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The object types and arguments a registrable term model registers its taxonomy with.
 *
 * Pass `register_taxonomy()` arguments as named arguments. Arguments that
 * can't be constants, such as translated labels, belong in the model's
 * `get_registration_args()` method, which is merged over these.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Taxonomy {
	/**
	 * Taxonomy arguments, keyed by argument name.
	 *
	 * @var array<mixed>
	 */
	public array $args;

	/**
	 * Constructor.
	 *
	 * @param string[] $object_types Object types the taxonomy is registered for: post type names or registrable model classes.
	 * @param mixed    ...$args      Taxonomy arguments, passed as named arguments.
	 */
	public function __construct( public array $object_types = [], mixed ...$args ) {
		$this->args = $args;
	}
}
