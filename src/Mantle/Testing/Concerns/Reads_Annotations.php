<?php
/**
 * Reads_Annotations trait file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Testing\Concerns;

use Mantle\Support\Reflector;
use ReflectionClass;

/**
 * Read the attributes of the current test case and method.
 *
 * @mixin \PHPUnit\Framework\TestCase
 */
trait Reads_Annotations {
	/**
	 * Read the attributes for the current test case and method.
	 *
	 * @template T of object
	 *
	 * @param class-string|null $name Filter the results to include only ReflectionAttribute instances for attributes matching this class name.
	 * @param int               $flags Flags to pass to getAttributes().
	 * @param bool              $inherit Whether to include attributes from parent classes.
	 * @return array<\ReflectionAttribute>
	 *
	 * @phpstan-param class-string<T>|null $name
	 * @phpstan-return ($name is null ? array<\ReflectionAttribute> : array<\ReflectionAttribute<T>>)
	 */
	public function get_attributes_for_method( ?string $name = null, int $flags = 0, bool $inherit = true ): array {
		$class = new ReflectionClass( $this );

		$method = $class->getMethod( $this->name() );

		return [
			...Reflector::get_attributes_for_class( $this, $name, $flags, $inherit ),
			...$method->getAttributes( $name, $flags ),
		];
	}

	/**
	 * Check if the method has an attribute of a given name.
	 *
	 * @template T of object
	 *
	 * @param class-string<T> $name The name of the method to check.
	 */
	public function method_has_attribute( string $name ): bool {
		return ! empty( $this->get_attributes_for_method( $name ) );
	}
}
