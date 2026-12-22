<?php
/**
 * Pao_Fixture test file
 *
 * @package Mantle
 */

use Mantle\Testing\FrameworkTestCase;
use Mantle\Testing\Utils;

/**
 * The test that PaoOutputTest runs in its own process.
 */
class Pao_Fixture extends FrameworkTestCase {
	public function test_output(): void {
		Utils::internal_info( 'An internal message' );
		Utils::info( 'A consumer message' );
		Utils::success( 'A consumer success message' );
		Utils::error( 'An error message' );

		// Not faked, so Mantle warns about it. The domain never resolves.
		wp_remote_get( 'https://mantle.invalid/' );

		// PaoOutputTest runs this with PAO forced on and with it disabled.
		$this->assertSame( ! empty( $_SERVER['PAO_FORCE'] ), Utils::is_pao_active() );
	}
}
