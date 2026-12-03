<?php
/**
 * Use_Factory class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The factory a model uses for `Model::factory()`.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Use_Factory {
	/**
	 * Constructor.
	 *
	 * @param class-string<\Mantle\Database\Factory\Factory> $factory Factory class for the model.
	 */
	public function __construct( public string $factory ) {}
}
