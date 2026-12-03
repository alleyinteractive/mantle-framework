<?php
/**
 * Tag class file.
 *
 * @package App\Models
 */

namespace App\Models;

use Mantle\Database\Attributes\Object_Name;
use Mantle\Database\Model\Relations\Has_Many;
use Mantle\Database\Model\Term;

/**
 * Tag Model.
 */
#[Object_Name( 'post_tag' )]
class Tag extends Term {
	/**
	 * Retrieve the tag's posts.
	 */
	public function posts(): Has_Many {
		return $this->has_many( Post::class );
	}
}
