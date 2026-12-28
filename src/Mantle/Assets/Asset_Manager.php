<?php
/**
 * Asset_Manager class file.
 *
 * phpcs:disable Squiz.Commenting.FunctionComment
 *
 * @package Mantle
 */

namespace Mantle\Assets;

use Alley\WP\Asset_Manager\Preload as Asset_Manager_Preload;
use Alley\WP\Asset_Manager\Scripts as Asset_Manager_Scripts;
use Mantle\Contracts\Assets\Asset_Manager as Asset_Manager_Contract;
use Mantle\Contracts\Assets\Load_Hook;
use Mantle\Contracts\Assets\Load_Method;

use function Mantle\Support\Helpers\hook_callable;

/**
 * Asset Manager
 */
class Asset_Manager implements Asset_Manager_Contract {
	/**
	 * Load a external script.
	 *
	 * @param string          $handle Script handle.
	 * @param string          $src Script URL, optional.
	 * @param string[]|string $deps Script dependencies, optional.
	 * @param array|string    $condition Condition to load, defaults to global.
	 * @param Load_Method      $load_method Load method.
	 * @param Load_Hook|string $load_hook Load hook.
	 * @param string|null     $version Script version.
	 */
	public function script( mixed ...$params ): \Mantle\Assets\Asset {
		return new Asset( 'script', ...$params );
	}

	/**
	 * Load an external stylesheet file.
	 *
	 * @param string          $handle Stylesheet handle.
	 * @param string          $src Stylesheet URL, optional.
	 * @param string[]|string $deps Stylesheet dependencies.
	 * @param array|string    $condition Condition to load.
	 * @param Load_Method      $load_method Load method.
	 * @param Load_Hook|string $load_hook Load hook.
	 * @param string|null     $version Script version.
	 */
	public function style( mixed ...$params ): Asset {
		return new Asset( 'style', ...$params );
	}

	/**
	 * Preload content by URL.
	 *
	 * @link https://developer.mozilla.org/en-US/docs/Web/HTML/Link_types/preload
	 *
	 * @param string      $handle Preload handle.
	 * @param string      $src URL to preload.
	 * @param string      $condition Condition to preload.
	 * @param string|null $as Preload as, defaults to detect "as" by file URL.
	 * @param string|null $mime_type Mime type to load as, defaults to detect by file URL.
	 * @param string      $media Media to preload, defaults to 'all'.
	 * @param bool        $crossorigin Flag to load as cross origin, defaults to false.
	 * @param string|null $version Handle version, optional.
	 */
	public function preload(
		string $handle,
		string $src,
		$condition = 'global',
		?string $as = null,
		?string $mime_type = null,
		string $media = 'all',
		bool $crossorigin = false,
		?string $version = null
	): void {
		hook_callable(
			'wp_enqueue_scripts',
			static fn () => Asset_Manager_Preload::instance()->add_asset(
				[
					'handle'      => $handle,
					'src'         => $src,
					'condition'   => $condition,
					'version'     => $version,
					'media'       => $media,
					'as'          => $as,
					'crossorigin' => $crossorigin,
					'mime_type'   => $mime_type,
				]
			),
		);
	}

	/**
	 * Asynchronously load a script file.
	 *
	 * @param string $handle Handle to change.
	 */
	public function async( string $handle ): void {
		hook_callable(
			'wp_enqueue_scripts',
			static fn () => Asset_Manager_Scripts::instance()->modify_load_method( $handle, Load_Method::ASYNC->value ),
			20, // Ensures the asset is registered.
		);
	}

	/**
	 * Defer a script file
	 *
	 * @param string $handle Handle to change.
	 */
	public function defer( string $handle ): void {
		hook_callable(
			'wp_enqueue_scripts',
			static fn () => Asset_Manager_Scripts::instance()->modify_load_method( $handle, Load_Method::DEFER->value ),
			20, // Ensures the asset is registered.
		);
	}

	/**
	 * Change the load method of an asset.
	 *
	 * @param string      $handle Handle to change.
	 * @param Load_Method $load_method Load method to change to.
	 */
	public function load_method( string $handle, Load_Method $load_method = Load_Method::SYNC ): void {
		hook_callable(
			'wp_enqueue_scripts',
			static fn () => Asset_Manager_Scripts::instance()->modify_load_method( $handle, static::resolve_load_method( $load_method ) ),
			20, // Ensures the asset is registered.
		);
	}

	/**
	 * Resolve a load method to one the installed wp-asset-manager supports.
	 *
	 * The deprecated async-defer load method is passed through when supported
	 * (wp-asset-manager 1.x) and falls back to async otherwise (2.x).
	 *
	 * @param Load_Method $load_method Load method to resolve.
	 */
	public static function resolve_load_method( Load_Method $load_method ): string {
		if (
			Load_Method::ASYNC_DEFER === $load_method
			&& ! in_array( Load_Method::ASYNC_DEFER->value, Asset_Manager_Scripts::instance()->load_methods, true )
		) {
			return Load_Method::ASYNC->value;
		}

		return $load_method->value;
	}
}
