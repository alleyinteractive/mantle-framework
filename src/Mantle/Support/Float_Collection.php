<?php
/**
 * Float_Collection class file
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
 * @extends Strict_Collection<TKey, float>
 */
class Float_Collection extends Strict_Collection {
	/**
	 * The type every item must be.
	 */
	protected function type(): string {
		return 'float';
	}
}
