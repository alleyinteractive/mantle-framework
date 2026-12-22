<?php
/**
 * With class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * The relationships eager loaded on every query for a model.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class With {
	/**
	 * Constructor.
	 *
	 * @param string[] $relations Relationship names.
	 */
	public function __construct( public array $relations ) {}
}
