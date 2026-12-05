<?php
namespace Mantle\Tests\Http\Routing\Fixtures\Discovery;

use Mantle\Http\Attributes\Get;
use Mantle\Http\Attributes\Post;
use Mantle\Http\Attributes\RestNamespace;
use Mantle\Http\Controller;

#[RestNamespace( 'discovery/v1' )]
class Rest_Book_Controller extends Controller {
	/**
	 * @return array<string, bool>
	 */
	#[Get( '/books' )]
	public function index(): array {
		return [ 'discovered' => true ];
	}

	#[Post( '/books' )]
	public function store(): string {
		return 'stored';
	}
}
