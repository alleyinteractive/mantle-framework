<?php
/**
 * Facade_Accessor class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Facade\Attributes;

use Attribute;

/**
 * The container binding a facade resolves its instance from.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Facade_Accessor {
	/**
	 * Constructor.
	 *
	 * @param string $accessor Container binding name or class.
	 */
	public function __construct( public string $accessor ) {}
}
