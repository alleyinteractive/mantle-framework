<?php
/**
 * RetryBackoff class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Queue\Attributes;

use Attribute;

/**
 * The number of seconds to wait before retrying a failed job.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class RetryBackoff {
	/**
	 * Constructor.
	 *
	 * @param int $seconds Seconds to wait before each retry.
	 */
	public function __construct( public int $seconds ) {}
}
