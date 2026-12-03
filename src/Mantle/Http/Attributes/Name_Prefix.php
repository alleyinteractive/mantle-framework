<?php
/**
 * Name_Prefix class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Http\Attributes;

use Attribute;

/**
 * Prefix the name of every named route in a controller.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Name_Prefix {
	/**
	 * Constructor.
	 *
	 * @param string $prefix Name prefix, such as "books.".
	 */
	public function __construct( public string $prefix ) {}
}
