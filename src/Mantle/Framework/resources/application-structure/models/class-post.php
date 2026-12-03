<?php
/**
 * Post class file.
 *
 * @package App\Models
 */

namespace App\Models;

use Mantle\Database\Attributes\Object_Name;
use Mantle\Database\Model\Post as Base_Post;
use Mantle\Database\Model\Relations\Has_Many;

/**
 * Post Model.
 */
#[Object_Name( 'post' )]
class Post extends Base_Post {
	/**
	 * Retrieve categories on the post.
	 */
	public function category(): Has_Many {
		return $this->has_many( Category::class );
	}

	/**
	 * Retrieve tags on the post.
	 */
	public function tags(): Has_Many {
		return $this->has_many( Tag::class );
	}
}
