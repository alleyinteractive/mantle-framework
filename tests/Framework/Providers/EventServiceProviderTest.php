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
		$provider = new TestableAttributeEventServiceProvider( app() );

		$this->assertSame(
			[
				TestableEvent::class => [
					[ TestableListener::class, 10 ],
					[ TestableOtherListener::class, 20 ],
				],
				'init'                => [
					[ [ TestableListener::class, 'on_init' ], 10 ],
				],
			],
			$provider->get_events(),
		);
	}

	public function test_listen_attributes_are_inherited_from_parent_providers(): void {
		$provider = new TestableChildEventServiceProvider( app() );

		$this->assertSame(
			[
				'wp_loaded'           => [
					[ TestableListener::class, 10 ],
				],
				TestableEvent::class => [
					[ TestableListener::class, 10 ],
					[ TestableOtherListener::class, 20 ],
				],
				'init'                => [
					[ [ TestableListener::class, 'on_init' ], 10 ],
				],
			],
			$provider->get_events(),
		);
	}

	public function test_provider_without_listeners_has_no_events(): void {
		$provider = new TestableEmptyEventServiceProvider( app() );

		$this->assertSame( [], $provider->get_events() );
	}

	public function test_removed_listen_members_are_reported(): void {
		$this->setExpectedIncorrectUsage( TestableLegacyEventServiceProvider::class . '::$listen' );
		$this->setExpectedIncorrectUsage( TestableLegacyEventServiceProvider::class . '::get_listen()' );

		$provider = new TestableLegacyEventServiceProvider( app() );
		$provider->register();

		$this->assertSame( [], $provider->get_events() );
	}
}

class TestableEvent {}

class TestableListener {
	public function handle( TestableEvent $event ): void {}

	public function on_init(): void {}
}

class TestableOtherListener {
	public function handle( TestableEvent $event ): void {}
}

#[Listen( TestableEvent::class, TestableListener::class )]
#[Listen( TestableEvent::class, TestableOtherListener::class, priority: 20 )]
#[Listen( 'init', [ TestableListener::class, 'on_init' ] )]
class TestableAttributeEventServiceProvider extends Event_Service_Provider {}

#[Listen( 'wp_loaded', TestableListener::class )]
class TestableChildEventServiceProvider extends TestableAttributeEventServiceProvider {}

class TestableEmptyEventServiceProvider extends Event_Service_Provider {}

class TestableLegacyEventServiceProvider extends Event_Service_Provider {
	/** @var array<string, list<class-string>> */
	protected $listen = [
		TestableEvent::class => [ TestableListener::class ],
	];

	/** @return array<string, list<class-string>> */
	public function get_listen(): array {
		return $this->listen;
	}
}
