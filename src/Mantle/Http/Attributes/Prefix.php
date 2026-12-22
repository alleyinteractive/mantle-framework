<?php
/**
 * Prefix class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Http\Attributes;

use Attribute;

/**
 * Prefix the URI of every route in a controller.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Prefix {
	/**
	 * Constructor.
	 *
	 * @param string $prefix URI prefix.
	 */
	public function __construct( public string $prefix ) {}
}
