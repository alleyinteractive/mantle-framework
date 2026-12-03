<?php
namespace Mantle\Tests\Http\Routing\Fixtures\Discovery;

use Closure;
use Mantle\Http\Request;

class Header_Middleware {
	public function handle( Request $request, Closure $next ): mixed {
		$response = $next( $request );

		$response->headers->set( 'X-Discovered', 'yes' );

		return $response;
	}
}
