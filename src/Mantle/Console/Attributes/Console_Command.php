<?php
/**
 * Console_Command class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Console\Attributes;

use Attribute;

/**
 * Configure a console command's name, description, and help text.
 *
 * Add its arguments and options with #[Argument] and #[Option]. Fields left
 * unset are inherited from a #[Console_Command] on a parent class.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Console_Command {
	/**
	 * Constructor.
	 *
	 * @param string|null $name        The command name, such as `cache:clear`.
	 * @param string|null $description The description shown in the command list.
	 * @param string|null $help        The help text shown by `help <command>`.
	 * @param string|null $signature   The command signature.
	 */
	public function __construct(
		public ?string $name = null,
		public ?string $description = null,
		public ?string $help = null,
		public ?string $signature = null,
	) {}
}
