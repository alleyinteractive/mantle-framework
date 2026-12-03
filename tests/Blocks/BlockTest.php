<?php
namespace Mantle\Tests\Blocks;

use Mantle\Blocks\Attributes\Block;
use Mantle\Blocks\Attributes\Block_Assets;
use Mantle\Blocks\Block as Base_Block;
use Mantle\Support\Reflector;
use Mantle\Testing\FrameworkTestCase;

class BlockTest extends FrameworkTestCase {
	protected function setUp(): void {
		parent::setUp();

		Reflector::flush_attribute_cache();
	}

	public function test_block_attribute_configures_the_block(): void {
		$block = invade( new Attribute_Block() );

		$this->assertSame( 'acme/hero', $block->get_block_name() );
		$this->assertFalse( $block->is_dynamic() );
		$this->assertSame( [ 'post', 'page' ], $block->get_post_types() );
		$this->assertSame( 'main', $block->get_entry_filename() );
	}

	public function test_block_attribute_defaults(): void {
		app( 'config' )->set( 'app.namespace', 'Example_App' );

		$block = invade( new Minimal_Attribute_Block() );

		$this->assertSame( 'example_app/minimal', $block->get_block_name() );
		$this->assertTrue( $block->is_dynamic() );
		$this->assertSame( [ 'all' ], $block->get_post_types() );
		$this->assertSame( 'index', $block->get_entry_filename() );
		$this->assertSame( 'example_app-minimal-editor-script', $block->get_editor_script_handle() );
		$this->assertSame( 'example_app-minimal-editor-style', $block->get_editor_style_handle() );
		$this->assertSame( 'example_app-minimal-frontend-script', $block->get_frontend_script_handle() );
		$this->assertSame( 'example_app-minimal-frontend-style', $block->get_frontend_style_handle() );
	}

	public function test_block_assets_attribute_configures_assets(): void {
		$block = invade( new Attribute_Block() );

		$this->assertSame( 'https://example.org/editor.js', $block->get_editor_script() );
		$this->assertSame( 'hero-editor', $block->get_editor_script_handle() );
		$this->assertSame( [ 'wp-blocks' ], $block->get_editor_script_dependencies() );
		$this->assertSame( '1.2.3', $block->get_editor_script_version() );
		$this->assertSame( 'https://example.org/editor.css', $block->get_editor_style() );
		$this->assertSame( 'hero-editor-style', $block->get_editor_style_handle() );
		$this->assertSame( 'https://example.org/frontend.js', $block->get_frontend_script() );
		$this->assertSame( 'hero-frontend', $block->get_frontend_script_handle() );
		$this->assertSame( 'https://example.org/frontend.css', $block->get_frontend_style() );
		$this->assertSame( 'hero-frontend-style', $block->get_frontend_style_handle() );
	}

	public function test_block_attribute_holds_the_attribute_schema(): void {
		$block = invade( new Attribute_Block() );

		$this->assertSame( [ 'title' => [ 'type' => 'string' ] ], $block->get_attributes() );
	}

	public function test_get_attributes_can_be_overridden_for_dynamic_values(): void {
		$block = invade( new Dynamic_Attributes_Block() );

		$this->assertSame( [ 'label' => [ 'type' => 'string', 'default' => 'Read more' ] ], $block->get_attributes() );
	}

	public function test_block_without_attribute_throws(): void {
		$this->expectException( \LogicException::class );
		$this->expectExceptionMessage( 'Mantle\Tests\Blocks\Unconfigured_Block is missing the #[Mantle\Blocks\Attributes\Block] attribute.' );

		invade( new Unconfigured_Block() )->get_block_name();
	}

	public function test_editor_assets_register_with_dependencies(): void {
		$block = invade( new Minimal_Attribute_Block() );

		$this->assertNotEmpty( $block->get_editor_script_version() );

		$block->register_editor_assets();
	}
}

#[Block( name: 'hero', namespace: 'acme', dynamic: false, post_types: [ 'post', 'page' ], entry_filename: 'main', attributes: [ 'title' => [ 'type' => 'string' ] ] )]
#[Block_Assets(
	editor_script: 'https://example.org/editor.js',
	editor_script_handle: 'hero-editor',
	editor_script_dependencies: [ 'wp-blocks' ],
	editor_script_version: '1.2.3',
	editor_style: 'https://example.org/editor.css',
	editor_style_handle: 'hero-editor-style',
	frontend_script: 'https://example.org/frontend.js',
	frontend_script_handle: 'hero-frontend',
	frontend_style: 'https://example.org/frontend.css',
	frontend_style_handle: 'hero-frontend-style',
)]
class Attribute_Block extends Base_Block {}

#[Block( name: 'minimal' )]
class Minimal_Attribute_Block extends Base_Block {}

#[Block( name: 'dynamic' )]
class Dynamic_Attributes_Block extends Base_Block {
	protected function get_attributes(): array {
		return [ 'label' => [ 'type' => 'string', 'default' => __( 'Read more', 'mantle' ) ] ];
	}
}

class Unconfigured_Block extends Base_Block {}
