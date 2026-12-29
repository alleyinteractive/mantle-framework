<?php
namespace Mantle\Tests\Database\Model;

use Faker\Factory;
use ftp;
use Mantle\Database\Model\User;
use Mantle\Testing\FrameworkTestCase;

class UserObjectTest extends FrameworkTestCase {
	protected static \Faker\Generator $faker;

	public static function setUpBeforeClass(): void {
		parent::setUpBeforeClass();

		static::$faker = Factory::create();
	}

	protected function setUp(): void {
		parent::setUp();

		global $coauthors_plus;

		// Fix a notice being thrown in CAP.
		if ( isset( $coauthors_plus ) && $coauthors_plus instanceof \CoAuthors_Plus ) {
			remove_action( 'delete_user', [ $coauthors_plus, 'delete_user_action' ] );
		}
	}

	public function test_sensitive_attributes_are_hidden(): void {
		$user = User::find( static::factory()->user->create_and_get() );

		$this->assertInstanceOf( User::class, $user );

		$array = $user->to_array();

		$this->assertArrayNotHasKey( 'user_pass', $array );
		$this->assertArrayNotHasKey( 'user_activation_key', $array );
		$this->assertArrayNotHasKey( 'user_email', $array );
		$this->assertArrayHasKey( 'display_name', $array );
		$this->assertNotEmpty( $user->get( 'user_pass' ) );
	}

	public function test_find_user(): void {
		$user_id = $this->get_random_user_id();
		$object = User::find_or_fail( $user_id );
		$user = get_user_by( 'ID', $user_id );

		$this->assertInstanceOf( \WP_User::class, $user );

		$this->assertSame( $user_id, $object->id() );
		$this->assertSame( $user->user_login, $object->slug() );
		$this->assertSame( $user->display_name, $object->name() );
		$this->assertSame( $user->user_email, $object->get( 'email' ) );
		$this->assertSame( $user->user_email, $object->get( 'user_email' ) );

		// Test that you can get the WordPress object.
		$core_object = $object->core_object();
		$this->assertInstanceOf( \WP_User::class, $core_object );
		$this->assertSame( $object->id(), $user_id );
	}

	public function test_create_user(): void {
		$email = static::$faker->email();

		$user = new User(
			[
				'email' => $email,
				'slug'  => static::$faker->userName(),
				'password' => static::$faker->password(),
			]
		);

		$user->save();
		$this->assertNotEmpty( $user->id() );

		// Get the created user by email.
		$user_by_email = get_user_by( 'email', $email );
		$this->assertInstanceOf( \WP_User::class, $user_by_email );
		$this->assertSame( $user->id(), $user_by_email->ID );
	}

	public function test_updating_user(): void {
		$user_id = $this->get_random_user_id();
		$user    = User::find_or_fail( $user_id );

		$email = static::$faker->email();
		$user->set( 'email', $email );
		$user->save();

		// Get the created user by the updated email.
		$user_by_email = get_user_by( 'email', $email );
		$this->assertInstanceOf( \WP_User::class, $user_by_email );
		$this->assertSame( $user_id, $user_by_email->ID );
	}

	public function test_deleting_user(): void {
		$user_id = $this->get_random_user_id();
		$user    = User::find_or_fail( $user_id );

		$this->assertTrue( $user->delete() );
	}

	/**
	 * Get a random user ID, ensures the ID is not the last in the set.
	 *
	 * @param array<string, mixed> $args Arguments for the users.
	 * @return integer
	 */
	protected function get_random_user_id( $args = [] ): int {
		$post_ids = static::factory()->user->create_many( 11, $args );
		array_pop( $post_ids );
		return $post_ids[ array_rand( $post_ids ) ];
	}
}
