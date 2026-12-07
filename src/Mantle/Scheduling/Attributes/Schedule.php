<?php
/**
 * Schedule class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Scheduling\Attributes;

use Attribute;
use Mantle\Scheduling\Every;

/**
 * Run a console command or job on a schedule.
 *
 * The frequency is an Every case, the name of a frequency method on the
 * scheduled event (such as 'daily' or 'dailyAt'), or a cron expression.
 */
#[Attribute( Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE )]
final readonly class Schedule {
	/**
	 * Constructor.
	 *
	 * @param Every|string      $frequency Frequency case, frequency method name, or cron expression.
	 * @param array<int, mixed> $with      Arguments for the frequency method, such as [ '13:00' ] for 'dailyAt'.
	 */
	public function __construct( public Every|string $frequency, public array $with = [] ) {}
}
