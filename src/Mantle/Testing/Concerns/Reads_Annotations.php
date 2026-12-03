<?php
/**
 * Reads_Annotations trait file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Testing\Concerns;

use Mantle\Support\Reflector;

/**
 * Read the attributes set on the current test case and method.
 *
 * @mixin \PHPUnit\Framework\TestCase
 */
trait Reads_Annotations {
	/**
	 * Get the attributes of a type on the current test class, its parents, and the test method.
	 *
	 * Returned in order from the most distant parent class to the test method.
	 *
	 * @template T of object
	 *
	 * @param class-string<T> $name The attribute class. Subclasses of it match.
	 * @return list<T>
	 */
	public function get_attributes_for_method( string $name ): array {
		return [
			...array_reverse( Reflector::class_attributes( static::class, $name ) ),
			...Reflector::method_attributes( static::class, $this->name(), $name ),
		];
	}

	/**
	 * Check if the current test class or method has an attribute of a given type.
	 *
	 * @param class-string $name The attribute class.
	 */
	public function method_has_attribute( string $name ): bool {
		return ! empty( $this->get_attributes_for_method( $name ) );
	}
}
