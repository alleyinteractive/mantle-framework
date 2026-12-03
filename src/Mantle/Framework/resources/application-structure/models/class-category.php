<?php
/**
 * Category class file.
 *
 * @package App\Models
 */

namespace App\Models;

use Mantle\Database\Attributes\Object_Name;
use Mantle\Database\Model\Relations\Has_Many;
use Mantle\Database\Model\Term;

/**
 * Category Model.
 */
#[Object_Name( 'category' )]
class Category extends Term {
	/**
	 * Retrieve the category's posts.
	 */
	public function posts(): Has_Many {
		return $this->has_many( Post::class );
	}
}
