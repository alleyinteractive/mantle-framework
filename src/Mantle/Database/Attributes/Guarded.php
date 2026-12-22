<?php
/**
 * Guarded class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The attributes of a model that can't be mass assigned.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Guarded {
	/**
	 * Constructor.
	 *
	 * @param string[] $attributes Guarded attribute names.
	 */
	public function __construct( public array $attributes ) {}
}
