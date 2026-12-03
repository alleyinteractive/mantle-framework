<?php
/**
 * Post_Type class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The arguments a registrable post model registers its post type with.
 *
 * Pass `register_post_type()` arguments as named arguments. Arguments that
 * can't be constants, such as translated labels, belong in the model's
 * `get_registration_args()` method, which is merged over these.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Post_Type {
	/**
	 * Post type arguments, keyed by argument name.
	 *
	 * @var array<mixed>
	 */
	public array $args;

	/**
	 * Constructor.
	 *
	 * @param mixed ...$args Post type arguments, passed as named arguments.
	 */
	public function __construct( mixed ...$args ) {
		$this->args = $args;
	}
}
