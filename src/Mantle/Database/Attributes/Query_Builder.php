<?php
/**
 * Query_Builder class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;
use Mantle\Database\Query\Builder;

/**
 * The query builder a model's queries are built with.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Query_Builder {
	/**
	 * Constructor.
	 *
	 * @param class-string<Builder> $builder Query builder class.
	 */
	public function __construct( public string $builder ) {}
}
