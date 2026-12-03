<?php
/**
 * Argument class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Console\Attributes;

use Attribute;
use Symfony\Component\Console\Input\InputArgument;

/**
 * Add a positional argument to a console command.
 *
 * Arguments are required unless they are optional or have a default. Arguments
 * declared on a parent class come first, and a child can redeclare one by name.
 */
#[Attribute( Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE )]
final readonly class Argument {
	/**
	 * Constructor.
	 *
	 * @param string                                  $name        The argument name.
	 * @param string                                  $description The description shown in the command's help.
	 * @param bool                                    $optional    Whether the argument can be left out.
	 * @param bool                                    $array       Whether the argument collects every remaining value.
	 * @param string|bool|int|float|array<mixed>|null $default     The value used when the argument is left out.
	 */
	public function __construct(
		public string $name,
		public string $description = '',
		public bool $optional = false,
		public bool $array = false,
		public string|bool|int|float|array|null $default = null,
	) {}

	/**
	 * Build the Symfony input argument.
	 */
	public function to_input(): InputArgument {
		$mode = $this->optional || null !== $this->default ? InputArgument::OPTIONAL : InputArgument::REQUIRED;

		if ( $this->array ) {
			$mode |= InputArgument::IS_ARRAY;
		}

		return new InputArgument( $this->name, $mode, $this->description, $this->default );
	}
}
