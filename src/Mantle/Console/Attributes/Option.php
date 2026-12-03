<?php
/**
 * Option class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Console\Attributes;

use Attribute;
use Symfony\Component\Console\Input\InputOption;

/**
 * Add an option to a console command.
 *
 * An option is a flag unless it takes a value, collects an array, or has a
 * default. Options declared on a parent class come first, and a child can
 * redeclare one by name.
 */
#[Attribute( Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE )]
final readonly class Option {
	/**
	 * Constructor.
	 *
	 * @param string                                  $name        The option name, without the leading dashes.
	 * @param string                                  $description The description shown in the command's help.
	 * @param string|null                             $shortcut    A one-letter shortcut, such as `f` for `-f`.
	 * @param bool                                    $value       Whether the option takes a value.
	 * @param bool                                    $array       Whether the option can be passed more than once to collect values.
	 * @param string|bool|int|float|array<mixed>|null $default     The value used when the option is left out.
	 */
	public function __construct(
		public string $name,
		public string $description = '',
		public ?string $shortcut = null,
		public bool $value = false,
		public bool $array = false,
		public string|bool|int|float|array|null $default = null,
	) {}

	/**
	 * Build the Symfony input option.
	 */
	public function to_input(): InputOption {
		$mode = match ( true ) {
			$this->array => InputOption::VALUE_OPTIONAL | InputOption::VALUE_IS_ARRAY,
			$this->value || null !== $this->default => InputOption::VALUE_OPTIONAL,
			default => InputOption::VALUE_NONE,
		};

		return new InputOption( $this->name, $this->shortcut, $mode, $this->description, $this->default );
	}
}
