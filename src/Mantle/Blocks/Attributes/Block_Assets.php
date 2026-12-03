<?php
/**
 * Block_Assets class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Blocks\Attributes;

use Attribute;

/**
 * Overrides the scripts and styles a block registers.
 *
 * Any value left null falls back to the block's built assets and generated handles.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Block_Assets {
	/**
	 * Constructor.
	 *
	 * @param string|null   $editor_script              Editor script URL.
	 * @param string|null   $editor_script_handle       Editor script handle.
	 * @param string[]|null $editor_script_dependencies Editor script dependencies. Read from the asset file when null.
	 * @param string|null   $editor_script_version      Editor script version. Read from the asset file when null.
	 * @param string|null   $editor_style               Editor style URL.
	 * @param string|null   $editor_style_handle        Editor style handle.
	 * @param string|null   $frontend_script            Frontend script URL.
	 * @param string|null   $frontend_script_handle     Frontend script handle.
	 * @param string|null   $frontend_style             Frontend style URL.
	 * @param string|null   $frontend_style_handle      Frontend style handle.
	 */
	public function __construct(
		public ?string $editor_script = null,
		public ?string $editor_script_handle = null,
		public ?array $editor_script_dependencies = null,
		public ?string $editor_script_version = null,
		public ?string $editor_style = null,
		public ?string $editor_style_handle = null,
		public ?string $frontend_script = null,
		public ?string $frontend_script_handle = null,
		public ?string $frontend_style = null,
		public ?string $frontend_style_handle = null,
	) {}
}
