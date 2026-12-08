<?php
namespace Mantle\Tests\Blocks;

use Mantle\Blocks\Attributes\Block;
use Mantle\Blocks\Block as Base_Block;
use Mantle\Framework\Console\Generators\Block_Make_Command;
use Mantle\Support\Reflector;
use Mantle\Support\String_Replacements;
use Mantle\Testing\FrameworkTestCase;

class BlockMakeCommandTest extends FrameworkTestCase {
	public function test_generated_block_class_uses_the_block_attribute(): void {
		$replacements = new String_Replacements();
		$replacements->add( '{{ class }}', 'Generated_Hero_Block' );
		$replacements->add( '{{ namespace }}', 'Mantle\Tests\Blocks\Generated' );
		$replacements->add( '{{ block_name }}', 'hero' );
		$replacements->add( '{{ block_namespace }}', 'acme' );

		$command = new Block_Make_Command();

		invade( $command )->replacements = $replacements;

		$contents = $command->get_generated_class( 'Generated_Hero_Block' );

		$this->assertStringContainsString( "#[Block( name: 'hero', namespace: 'acme' )]", $contents );
		$this->assertStringNotContainsString( 'protected string $name', $contents );

		$file = tempnam( sys_get_temp_dir(), 'mantle-block-' );
		file_put_contents( $file, $contents );
		$declared = get_declared_classes();
		require_once $file;
		unlink( $file );

		$class = array_values( array_diff( get_declared_classes(), $declared ) )[0];

		$this->assertStringEndsWith( '\Generated\Generated_Hero_Block', $class );

		if ( ! is_subclass_of( $class, Base_Block::class ) ) {
			$this->fail( 'The generated class does not extend the base block.' );
		}

		$block = new $class();

		$this->assertSame( 'hero', Reflector::class_attribute( $block, Block::class )?->name );
		$this->assertSame( 'acme/hero', invade( $block )->get_block_name() );
	}
}
