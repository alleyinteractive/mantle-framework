<?php
/**
 * FloatCollection class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Support;

/**
 * A collection that only holds float items.
 *
 * @template TKey of array-key = array-key
 *
 * @extends StrictCollection<TKey, float>
 */
class FloatCollection extends StrictCollection {
	/**
	 * The type every item must be.
	 */
	protected function type(): string {
		return 'float';
	}
}
