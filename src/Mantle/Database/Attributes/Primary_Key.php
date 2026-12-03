<?php
/**
 * Primary_Key class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The primary key column of a model.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Primary_Key {
	/**
	 * Constructor.
	 *
	 * @param string $name Primary key column.
	 */
	public function __construct( public string $name ) {}
}
