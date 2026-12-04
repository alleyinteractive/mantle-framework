<?php
/**
 * Bool_Collection class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Support;

/**
 * A collection that only holds bool items.
 *
 * @template TKey of array-key = array-key
 *
 * @extends Strict_Collection<TKey, bool>
 */
class Bool_Collection extends Strict_Collection {
	/**
	 * The type every item must be.
	 */
	protected function type(): string {
		return 'bool';
	}
}
