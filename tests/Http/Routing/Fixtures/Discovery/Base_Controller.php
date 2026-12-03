<?php
namespace Mantle\Tests\Http\Routing\Fixtures\Discovery;

use Mantle\Http\Attributes\Get;
use Mantle\Http\Attributes\Middleware;
use Mantle\Http\Controller;

#[Middleware( 'base-middleware' )]
abstract class Base_Controller extends Controller {
	#[Get( '/ping' )]
	public function ping(): string {
		return 'pong';
	}
}
