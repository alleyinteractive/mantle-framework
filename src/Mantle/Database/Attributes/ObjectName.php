<?php
/**
 * ObjectName class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The object name a model represents: its post type, taxonomy, or other object type.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class ObjectName {
	/**
	 * Constructor.
	 *
	 * @param string $name Object name, such as a post type or taxonomy.
	 */
	public function __construct( public string $name ) {}
}
