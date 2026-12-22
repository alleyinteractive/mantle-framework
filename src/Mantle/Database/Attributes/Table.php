<?php
/**
 * Table class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The database table a table model reads and writes, without the site's table prefix.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Table {
	/**
	 * Constructor.
	 *
	 * @param string $name Table name, without the table prefix.
	 */
	public function __construct( public string $name ) {}
}
