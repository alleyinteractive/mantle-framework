<?php
namespace Mantle\Tests\Http\Routing\Fixtures\Discovery\Nested;

use Mantle\Http\Attributes\Middleware;
use Mantle\Http\Attributes\Prefix;
use Mantle\Tests\Http\Routing\Fixtures\Discovery\Base_Controller;

#[Prefix( 'child' )]
#[Middleware( 'child-middleware' )]
class Child_Controller extends Base_Controller {}
