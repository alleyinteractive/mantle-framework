<?php
/**
 * Category class file.
 *
 * @package App\Models
 */

namespace App\Models;

use Mantle\Database\Attributes\ObjectName;
use Mantle\Database\Model\Relations\Has_Many;
use Mantle\Database\Model\Term;

/**
 * Category Model.
 */
#[ObjectName( 'category' )]
class Category extends Term {
	/**
	 * Retrieve the category's posts.
	 */
	public function posts(): Has_Many {
		return $this->has_many( Post::class );
	}
}
