<?php
/**
 * StringCollection class file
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
 * @extends StrictCollection<TKey, string>
 */
class StringCollection extends StrictCollection {
	/**
	 * The type every item must be.
	 */
	protected function type(): string {
		return 'string';
	}
}
