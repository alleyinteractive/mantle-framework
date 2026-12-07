<?php
namespace Mantle\Tests\Http\Routing\Fixtures\Duplicate_Paths;

use Mantle\Http\Attributes\Get;
use Mantle\Http\Controller;

class Duplicate_Path_Controller extends Controller {
	#[Get( '/same' )]
	public function first(): string {
		return 'first';
	}

	#[Get( '/same' )]
	public function second(): string {
		return 'second';
	}
}
