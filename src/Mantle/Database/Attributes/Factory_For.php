<?php
/**
 * Factory_For class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The model a factory creates.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Factory_For {
	/**
	 * Constructor.
	 *
	 * @param class-string<\Mantle\Database\Model\Model> $model Model class the factory creates.
	 */
	public function __construct( public string $model ) {}
}
