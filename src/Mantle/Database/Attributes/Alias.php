<?php
/**
 * Alias class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * An alias for a model attribute, such as `title` for `post_title`.
 */
#[Attribute( Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE )]
final readonly class Alias {
	/**
	 * Constructor.
	 *
	 * @param string $alias     Alias name.
	 * @param string $attribute Attribute the alias reads and writes.
	 */
	public function __construct( public string $alias, public string $attribute ) {}
}
