<?php
/**
 * Block class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Blocks\Attributes;

use Attribute;

/**
 * Configures a Gutenberg block class.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Block {
	/**
	 * Constructor.
	 *
	 * @param string               $name           Block name, without the namespace.
	 * @param string|null          $namespace      Block namespace. Defaults to the lowercased `app.namespace` config value.
	 * @param bool                 $dynamic        Whether the block renders on the server.
	 * @param string[]             $post_types     Post types that support the block, or `all`.
	 * @param string               $entry_filename The block's built entry file, without the extension.
	 * @param array<string, mixed> $attributes     The block's attribute schema.
	 */
	public function __construct(
		public string $name,
		public ?string $namespace = null,
		public bool $dynamic = true,
		public array $post_types = [ 'all' ],
		public string $entry_filename = 'index',
		public array $attributes = [],
	) {}
}
