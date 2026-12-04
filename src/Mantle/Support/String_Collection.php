<?php
/**
 * String_Collection class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Support;

/**
 * A collection that only holds string items.
 *
 * @template TKey of array-key = array-key
 *
 * @extends Strict_Collection<TKey, string>
 */
class String_Collection extends Strict_Collection {
	/**
	 * The type every item must be.
	 */
	protected function type(): string {
		return 'string';
	}
}
