<?php
namespace Mantle\Tests\Http\Routing\Fixtures\Duplicate_Names;

use Mantle\Http\Attributes\Get;
use Mantle\Http\Controller;

class Duplicate_Name_Controller extends Controller {
	#[Get( '/first', name: 'duplicate' )]
	public function first(): string {
		return 'first';
	}

	#[Get( '/second', name: 'duplicate' )]
	public function second(): string {
		return 'second';
	}
}
