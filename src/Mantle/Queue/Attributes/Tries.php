<?php
/**
 * Tries class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Queue\Attributes;

use Attribute;

/**
 * The maximum number of times the job may be attempted.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Tries {
	/**
	 * Constructor.
	 *
	 * @param int $tries Maximum number of attempts.
	 */
	public function __construct( public int $tries ) {}
}
