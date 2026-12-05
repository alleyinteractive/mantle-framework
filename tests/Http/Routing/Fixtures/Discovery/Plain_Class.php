<?php
namespace Mantle\Tests\Http\Routing\Fixtures\Discovery;

class Plain_Class {
	public function index(): string {
		return 'not routed';
	}
}
