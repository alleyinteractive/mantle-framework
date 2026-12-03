<?php
namespace Mantle\Tests\Framework\Fixtures\Discovered_Routes;

use Mantle\Http\Attributes\Get;
use Mantle\Http\Attributes\Without_Middleware;
use Mantle\Http\Controller;
use Mantle\Http\Routing\Middleware\Setup_WordPress;
use Mantle\Http\Routing\Middleware\Substitute_Bindings;
use Mantle\Http\Routing\Middleware\Wrap_Template;

#[Without_Middleware( [ Setup_WordPress::class, Substitute_Bindings::class, Wrap_Template::class ] )]
class Discovered_Controller extends Controller {
	#[Get( '/example-discovered', name: 'discovered' )]
	public function index(): string {
		return 'Hello Discovered';
	}

	#[Get( '/example-shared' )]
	public function shared(): string {
		return 'from discovery';
	}
}
