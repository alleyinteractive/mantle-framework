<?php
/**
 * Timeout class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Queue\Attributes;

use Attribute;

/**
 * The number of seconds a job is locked for while it runs before another worker may pick it up.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Timeout {
	/**
	 * Constructor.
	 *
	 * @param int $seconds Seconds the job may run.
	 */
	public function __construct( public int $seconds ) {}
}
