<?php
/**
 * Mantle Framework Helpers
 *
 * Intentionally not Namespaced to allow for root-level access to
 * framework methods.
 *
 * @package Mantle
 *
 * @phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound, Squiz.Commenting.FunctionComment
 */

use Mantle\Contracts\Application;
use Mantle\Contracts\Exceptions\Handler as ExceptionHandlerContract;
use Mantle\Framework\Bootloader;
use Mantle\Framework\Exceptions\Handler as ExceptionHandler;

use function Mantle\Support\Helpers\value;

if ( ! function_exists( 'report' ) ) {
	/**
	 * Report an exception.
	 *
	 * @param \Throwable|string  $exception
	 */
	function report( $exception ): void {
		if ( is_string( $exception ) ) {
			$exception = new Exception( $exception );
		}

		// A project binds its own handler to the contract.
		app( app()->bound( ExceptionHandlerContract::class ) ? ExceptionHandlerContract::class : ExceptionHandler::class )->report( $exception );
	}
}

if ( ! function_exists( 'rescue' ) ) {
	/**
	 * Run a callback and return a default value instead of throwing.
	 *
	 * @template TValue
	 * @template TFallback
	 *
	 * @param callable(): TValue                             $callback Callback to run.
	 * @param (\Closure(\Throwable): TFallback)|TFallback    $rescue Optional. Value to return if the callback
	 *                                                                 throws. A closure receives the exception.
	 * @param bool|(\Closure(\Throwable): bool)              $report Optional. Whether to report the exception.
	 *                                                                 A closure receives it and decides.
	 * @return TValue|TFallback
	 */
	function rescue( callable $callback, mixed $rescue = null, bool|Closure $report = true ): mixed {
		try {
			return $callback();
		} catch ( Throwable $e ) {
			if ( value( $report, $e ) ) {
				report( $e );
			}

			return value( $rescue, $e );
		}
	}
}

if ( ! function_exists( 'bootloader' ) ) {
	/**
	 * Retrieve the Bootloader instance.
	 *
	 * @param Application|Bootloader|null  $app Application instance, optional.
	 */
	function bootloader( Application|Bootloader|null $app = null ): Bootloader {
		// Handle legacy usage of the bootloader() function being passed an instance
		// of the bootloader from bootstrap/app.php. Can be removed in 2.0.
		if ( $app instanceof Bootloader ) {
			return $app;
		}

		return Bootloader::get_instance( $app );
	}
}
