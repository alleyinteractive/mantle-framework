<?php
/**
 * Abstract Block class
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Blocks;

use InvalidArgumentException;
use LogicException;
use Mantle\Blocks\Attributes\Block as Block_Attribute;
use Mantle\Blocks\Attributes\Block_Assets;
use Mantle\Contracts\Block as Block_Contract;
use Mantle\Facade\View_Loader;
use Mantle\Http\View\View;
use Mantle\Http\View\Factory as View_Factory;
use Mantle\Support\Reflector;
use Mantle\Support\Str;
use Throwable;

/**
 * Abstract class that handles the majority of Gutenberg Block
 * registration. Configure a block with the {@see Block_Attribute} and
 * {@see Block_Assets} attributes.
 */
abstract class Block implements Block_Contract {

	/**
	 * Get the block's configuration.
	 *
	 * @throws LogicException If the block is missing the attribute.
	 */
	final protected function get_config(): Block_Attribute {
		return Reflector::class_attribute( $this, Block_Attribute::class )
			?? throw new LogicException( sprintf( '%s is missing the #[%s] attribute.', static::class, Block_Attribute::class ) );
	}

	/**
	 * Get the block's asset overrides, if any.
	 */
	final protected function get_assets_config(): ?Block_Assets {
		return Reflector::class_attribute( $this, Block_Assets::class );
	}

	/**
	 * Executed by the Block Service Provider to handle registering the block
	 * with Mantle and WordPress.
	 */
	public function register(): void {

		if ( ! $this->should_register() ) {
			return;
		}

		add_action(
			'enqueue_block_editor_assets',
			function (): void {
				$this->register_editor_assets();
				$this->register_frontend_assets();
			}
		);

		add_action(
			'init',
			function (): void {
				$args = wp_parse_args(
					[
						'attributes'      => $this->get_attributes(),
						'editor_script'   => $this->get_editor_script_handle(),
						'render_callback' => $this->is_dynamic() ? fn ( array $attributes, string $content ) => $this->render( $attributes, $content ) : null,
						'editor_style'    => $this->get_editor_style_handle(),
					]
				);

				// Register the block.
				register_block_type(
					$this->get_block_name(),
					$args
				);
			}
		);
	}

	/**
	 * Whether or not a view was found for the block.
	 *
	 * @param string $name The name of the view to attempt to locate.
	 */
	protected function block_view_exists( $name ): bool {
		try {
			View_Loader::find( $name );
		} catch ( InvalidArgumentException ) {
			return false;
		}

		return true;
	}

	/**
	 * A helper function for formatting script handles correctly.
	 *
	 * @param string $type The type of handle being formatted.
	 */
	protected function format_handle( string $type ): string {
		$name = Str::replace( '/', '-', $this->get_block_name() );
		return sprintf( '%1$s-%2$s', $name, $type );
	}

	/**
	 * Get the block's attribute schema.
	 *
	 * Override to build a schema with runtime values, such as translated defaults.
	 *
	 * @return array<string, mixed>
	 */
	protected function get_attributes(): array {
		return $this->get_config()->attributes;
	}

	/**
	 * Get the block assets object from the block's generated asset file.
	 *
	 * Supports the PHP asset file emitted by @wordpress/scripts and the older
	 * JSON format.
	 */
	final protected function get_block_assets(): object {
		$base = \trailingslashit( base_path( (string) app( 'config' )->get( 'assets.path', 'build' ) ) ) . "blocks/{$this->get_name()}/{$this->get_entry_filename()}";

		try {
			if ( is_readable( "{$base}.asset.php" ) ) {
				$assets = include "{$base}.asset.php"; // phpcs:ignore

				return is_array( $assets ) ? (object) $assets : new \stdClass();
			}

			if ( is_readable( "{$base}.asset.json" ) ) {
				$assets = \json_decode( (string) file_get_contents( "{$base}.asset.json" ) ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown

				return is_object( $assets ) ? $assets : new \stdClass();
			}
		} catch ( Throwable ) {
			return new \stdClass();
		}

		return new \stdClass();
	}

	/**
	 * Gets the block name with the proper namespace and block name.
	 * e.g. `namespace/name` if a namespace is defined, or simply
	 * `name` if a namespace is not defined.
	 */
	final protected function get_block_name(): string {
		return sprintf( '%1$s/%2$s', $this->get_namespace(), $this->get_name() );
	}

	/**
	 * Get the block name without its namespace.
	 */
	final protected function get_name(): string {
		return $this->get_config()->name;
	}

	/**
	 * Whether the block renders on the server.
	 */
	final protected function is_dynamic(): bool {
		return $this->get_config()->dynamic;
	}

	/**
	 * Get the post types that support the block.
	 *
	 * @return string[]
	 */
	final protected function get_post_types(): array {
		return $this->get_config()->post_types;
	}

	/**
	 * Get the block's built entry file, without the extension.
	 */
	final protected function get_entry_filename(): string {
		return $this->get_config()->entry_filename;
	}

	/**
	 * Get the editor script URL.
	 */
	final protected function get_editor_script(): string {
		return $this->get_assets_config()?->editor_script ?? '';
	}

	/**
	 * Get the editor style URL.
	 */
	final protected function get_editor_style(): string {
		return $this->get_assets_config()?->editor_style ?? '';
	}

	/**
	 * Get the frontend script URL.
	 */
	final protected function get_frontend_script(): string {
		return $this->get_assets_config()?->frontend_script ?? '';
	}

	/**
	 * Get the frontend style URL.
	 */
	final protected function get_frontend_style(): string {
		return $this->get_assets_config()?->frontend_style ?? '';
	}

	/**
	 * Get the editor scripts array of dependencies.
	 */
	final protected function get_editor_script_dependencies(): array {
		$dependencies = $this->get_assets_config()?->editor_script_dependencies;

		if ( ! empty( $dependencies ) ) {
			return $dependencies;
		}

		$assets = $this->get_block_assets();

		if ( empty( $assets->dependencies ) ) {
			return [];
		}

		return $assets->dependencies;
	}

	/**
	 * Resolve the built editor script URL for the block, if the asset exists.
	 */
	final protected function get_default_editor_script_url(): string {
		try {
			return (string) ( asset_loader( "/blocks/{$this->get_name()}/{$this->get_entry_filename()}.js" ) ?? '' );
		} catch ( Throwable ) {
			return '';
		}
	}

	/**
	 * Get the version value from the Editor script's asset file.
	 */
	final protected function get_editor_script_version(): string {
		$version = $this->get_assets_config()?->editor_script_version;

		if ( null !== $version && '' !== $version ) {
			return $version;
		}

		$assets = $this->get_block_assets();

		return (string) ( $assets->version ?? \sha1( (string) \time() ) );
	}

	/**
	 * Get the editor script handle. Use override if provided, otherwise generate
	 * a handle.
	 */
	final protected function get_editor_script_handle(): string {
		return $this->get_assets_config()?->editor_script_handle ?: $this->format_handle( 'editor-script' );
	}

	/**
	 * Get the editor style handle. Use override if provided, otherwise generate
	 * a handle.
	 */
	final protected function get_editor_style_handle(): string {
		return $this->get_assets_config()?->editor_style_handle ?: $this->format_handle( 'editor-style' );
	}

	/**
	 * Get the frontend script handle. Use override if provided, otherwise generate
	 * a handle.
	 */
	final protected function get_frontend_script_handle(): string {
		return $this->get_assets_config()?->frontend_script_handle ?: $this->format_handle( 'frontend-script' );
	}

	/**
	 * Get the frontend style handle. Use override if provided, otherwise generate
	 * a handle.
	 */
	final protected function get_frontend_style_handle(): string {
		return $this->get_assets_config()?->frontend_style_handle ?: $this->format_handle( 'frontend-style' );
	}

	/**
	 * Return the namespace for the block. Generate one if necessary.
	 */
	final protected function get_namespace(): string {
		return $this->get_config()->namespace ?: Str::lower( app( 'config' )->get( 'app.namespace', 'app' ) );
	}

	/**
	 * Handle registering the Block Editor assets.
	 */
	protected function register_editor_assets(): void {
		asset()
			->script(
				$this->get_editor_script_handle(),
				$this->get_editor_script() ?: $this->get_default_editor_script_url()
			)
			->dependencies( $this->get_editor_script_dependencies() )
			->version( $this->get_editor_script_version() )
			->only_block_editor();

		if ( '' !== $this->get_editor_style() ) {
			asset()
				->style( $this->get_editor_style_handle(), $this->get_editor_style() )
				->only_block_editor();
		}
	}

	/**
	 * Handle registering the block's frontend assets.
	 */
	protected function register_frontend_assets(): void {
		if ( '' !== $this->get_frontend_script() ) {
			asset()
				->script( $this->get_frontend_script_handle(), $this->get_frontend_script() )
				->only_frontend();
		}

		if ( '' !== $this->get_frontend_style() ) {
			asset()
				->style( $this->get_frontend_style_handle(), $this->get_frontend_style() )
				->only_frontend();
		}
	}

	/**
	 * Default render function for dynamic blocks.
	 *
	 * @param array  $attributes The attributes for this block.
	 * @param string $content   The inner content for this block. Used when using InnerBlocks.
	 * @return View The content for the block.
	 */
	protected function render( array $attributes, string $content ): View|string {
		$templates = [
			$this->get_block_name(),
			"blocks/{$this->get_block_name()}",
		];

		$found = false;
		foreach ( $templates as $template ) {
			if ( $this->block_view_exists( $template ) ) {
				$found = true;
				break;
			}
		}

		if ( ! $found ) {
			return '';
		}

		/**
		 * Filter the block attributes before passing them to the template part.
		 *
		 * @param array $attributes the block attributes.
		 */
		$attributes = apply_filters( "{$this->get_block_name()}_attributes", $attributes ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound

		/**
		 * Execute an action before a block renders. Has access to the
		 * filtered block attributes.
		 *
		 * @param array $attributes The filtered block attributes.
		 * @param string $contents The contents of the block.
		 */
		do_action( "{$this->get_block_name()}_pre_render", $attributes, $content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound

		return app( View_Factory::class )->make(
			$template,
			[
				'attributes' => $attributes,
				'content'    => $content,
			]
		);
	}

	/**
	 * Helper function to determine if this block should be registered.
	 *
	 * @return boolean True if this block should be registered for the current post type, false otherwise.
	 */
	protected function should_register() {
		$should_register = in_array( 'all', $this->get_post_types(), true ) || in_array( get_post_type(), $this->get_post_types(), true );

		/**
		 * Allow blocks to be disabled programmatically.
		 *
		 * @param bool $should_register Whether or not the block should be registered on this post type.
		 */
		return apply_filters( "{$this->get_block_name()}_should_register", $should_register ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
	}
}
