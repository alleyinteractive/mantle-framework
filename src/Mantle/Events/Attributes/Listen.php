<?php
/**
 * Listen class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Events\Attributes;

use Attribute;

/**
 * Register an event listener from an event service provider.
 */
#[Attribute( Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE )]
final readonly class Listen {
	/**
	 * Constructor.
	 *
	 * @param string                                   $event    Event class or WordPress hook name.
	 * @param string|array{0: class-string, 1: string} $listener Listener class, `Class@method` string, or `[ Class::class, 'method' ]` pair.
	 * @param int                                      $priority Hook priority.
	 */
	public function __construct(
		public string $event,
		public string|array $listener,
		public int $priority = 10,
	) {}
}
