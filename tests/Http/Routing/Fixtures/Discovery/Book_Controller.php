<?php
namespace Mantle\Tests\Http\Routing\Fixtures\Discovery;

use Mantle\Http\Attributes\Any;
use Mantle\Http\Attributes\Delete;
use Mantle\Http\Attributes\Get;
use Mantle\Http\Attributes\Middleware;
use Mantle\Http\Attributes\Name_Prefix;
use Mantle\Http\Attributes\Patch;
use Mantle\Http\Attributes\Post;
use Mantle\Http\Attributes\Prefix;
use Mantle\Http\Attributes\Put;
use Mantle\Http\Attributes\Route;
use Mantle\Http\Attributes\Without_Middleware;
use Mantle\Http\Controller;

#[Prefix( '/books' )]
#[Name_Prefix( 'books.' )]
#[Middleware( Header_Middleware::class )]
class Book_Controller extends Controller {
	#[Get( '/', name: 'index' )]
	public function index(): string {
		return 'books.index';
	}

	#[Get( '/{book}', name: 'show', where: [ 'book' => '\d+' ] )]
	public function show( string $book ): string {
		return "books.show:{$book}";
	}

	#[Post( '/' )]
	#[Without_Middleware( Header_Middleware::class )]
	public function store(): string {
		return 'books.store';
	}

	#[Put( '/{book}' )]
	#[Patch( '/{book}' )]
	public function update( string $book ): string {
		return "books.update:{$book}";
	}

	#[Delete( '/{book}', middleware: 'method-middleware' )]
	#[Middleware( [ 'attribute-middleware' ] )]
	public function destroy( string $book ): string {
		return "books.destroy:{$book}";
	}

	#[Any( '/any' )]
	public function any(): string {
		return 'books.any';
	}

	#[Route( methods: [ 'get', 'post' ], uri: '/both', name: 'both' )]
	public function both(): string {
		return 'books.both';
	}

	public function helper(): string {
		return 'not a route';
	}
}
