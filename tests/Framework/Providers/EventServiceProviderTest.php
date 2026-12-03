<?php
namespace Mantle\Tests\Framework\Providers;

use Mantle\Events\Attributes\Listen;
use Mantle\Framework\Providers\Event_Service_Provider;
use Mantle\Support\Reflector;
use Mantle\Testing\FrameworkTestCase;

class EventServiceProviderTest extends FrameworkTestCase {
	protected function setUp(): void {
		parent::setUp();

		Reflector::flush_attribute_cache();
	}

	public function test_listen_attributes_register_listeners(): void {
		$provider = new Testable_Attribute_Event_Service_Provider( app() );

		$this->assertSame(
			[
				Testable_Event::class => [
					[ Testable_Listener::class, 10 ],
					[ Testable_Other_Listener::class, 20 ],
				],
				'init'                => [
					[ [ Testable_Listener::class, 'on_init' ], 10 ],
				],
			],
			$provider->get_events(),
		);
	}

	public function test_listen_attributes_are_inherited_from_parent_providers(): void {
		$provider = new Testable_Child_Event_Service_Provider( app() );

		$this->assertSame(
			[
				'wp_loaded'           => [
					[ Testable_Listener::class, 10 ],
				],
				Testable_Event::class => [
					[ Testable_Listener::class, 10 ],
					[ Testable_Other_Listener::class, 20 ],
				],
				'init'                => [
					[ [ Testable_Listener::class, 'on_init' ], 10 ],
				],
			],
			$provider->get_events(),
		);
	}

	public function test_provider_without_listeners_has_no_events(): void {
		$provider = new Testable_Empty_Event_Service_Provider( app() );

		$this->assertSame( [], $provider->get_events() );
	}
}

class Testable_Event {}

class Testable_Listener {
	public function handle( Testable_Event $event ): void {}

	public function on_init(): void {}
}

class Testable_Other_Listener {
	public function handle( Testable_Event $event ): void {}
}

#[Listen( Testable_Event::class, Testable_Listener::class )]
#[Listen( Testable_Event::class, Testable_Other_Listener::class, priority: 20 )]
#[Listen( 'init', [ Testable_Listener::class, 'on_init' ] )]
class Testable_Attribute_Event_Service_Provider extends Event_Service_Provider {}

#[Listen( 'wp_loaded', Testable_Listener::class )]
class Testable_Child_Event_Service_Provider extends Testable_Attribute_Event_Service_Provider {}

class Testable_Empty_Event_Service_Provider extends Event_Service_Provider {}
