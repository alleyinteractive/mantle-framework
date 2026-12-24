<?php
namespace Mantle\Tests\Testing;

use Mantle\Testing\FrameworkTestCase;
use Mantle\Testing\Utils;

class UtilsTest extends FrameworkTestCase {
	public function test_delete_all_posts(): void {
		$post     = static::factory()->post->create_and_get();
		$category = static::factory()->category->create_and_get();
		$user     = static::factory()->user->create_and_get();

		$this->assertPostExists( [ 'post_title' => $post->post_title ] );
		$this->assertTermExists( [ 'name' => $category->name ] );
		$this->assertUserExists( [ 'user_login' => $user->user_login ] );

		Utils::delete_all_posts();

		$this->assertPostDoesNotExists( [ 'post_title' => $post->post_title ] );
		$this->assertTermExists( [ 'name' => $category->name ] );
		$this->assertUserExists( [ 'user_login' => $user->user_login ] );
	}

	public function test_delete_all_data(): void {
		$post     = static::factory()->post->create_and_get();
		$category = static::factory()->category->create_and_get();
		$user     = static::factory()->user->create_and_get();

		$this->assertPostExists( [ 'post_title' => $post->post_title ] );
		$this->assertTermExists( [ 'name' => $category->name ] );
		$this->assertUserExists( [ 'login' => $user->user_login ] );

		Utils::delete_all_data();

		$this->assertPostDoesNotExists( [ 'post_title' => $post->post_title ] );
		$this->assertTermDoesNotExists( [ 'name' => $category->name ] );
		$this->assertUserDoesNotExists( [ 'login' => $user->user_login ] );
	}

	public function test_delete_all_blogs(): void {
		$this->skipWithoutMultisite();

		$blog = static::factory()->blog->create_and_get();

		$this->assertBlogExists( [ 'ID' => $blog->blog_id ] );
		$this->assertDatabaseHas( 'blogs', [ 'blog_id' => $blog->blog_id ] );

		Utils::delete_all_blogs();

		$this->assertDatabaseMissing( 'blogs', [ 'blog_id' => $blog->blog_id ] );
		$this->assertBlogDoesNotExist( [ 'ID' => $blog->blog_id ] );
	}

	public function test_is_within_wordpress_install(): void {
		$root = get_temp_dir() . 'mantle-wp-root-' . wp_rand();

		mkdir( "{$root}/wp-content/plugins/example", 0777, true );

		$this->assertFalse( Utils::is_within_wordpress_install( "{$root}/wp-content/plugins/example" ) );
		$this->assertFalse( Utils::is_within_wordpress_install( '/some/random/path' ) );

		touch( "{$root}/wp-load.php" );

		$this->assertTrue( Utils::is_within_wordpress_install( "{$root}/wp-content/plugins/example" ) );

		// A Bedrock-style root keeps core in a subdirectory but still has a config file at the root.
		$bedrock = get_temp_dir() . 'mantle-bedrock-root-' . wp_rand();

		mkdir( "{$bedrock}/wp-content/themes/example", 0777, true );
		touch( "{$bedrock}/wp-tests-config.php" );

		$this->assertTrue( Utils::is_within_wordpress_install( "{$bedrock}/wp-content/themes/example" ) );
	}

	public function test_content_directory_name_defaults_to_wp_content(): void {
		$this->assertSame( 'wp-content', Utils::content_directory_name() );
	}

	public function test_content_directory_name_honors_environment_variable(): void {
		putenv( 'WP_CONTENT_DIR_NAME=app' );

		try {
			$this->assertSame( 'app', Utils::content_directory_name() );
		} finally {
			putenv( 'WP_CONTENT_DIR_NAME' );
		}
	}

	public function test_content_directory_name_is_normalized(): void {
		putenv( 'WP_CONTENT_DIR_NAME=/app/' );

		try {
			$this->assertSame( 'app', Utils::content_directory_name() );
		} finally {
			putenv( 'WP_CONTENT_DIR_NAME' );
		}
	}

	public function test_install_script_progress_is_filtered_but_warnings_are_not(): void {
		$yellow = static fn ( string $line ): string => "\e[33m{$line}\e[m";
		$red    = static fn ( string $line ): string => "\e[31m{$line}\e[m";

		$warnings = [
			$red( 'mu-plugins already exists and is not a Git clone, aborting' ),
			$yellow( 'Could not find the latest release of WordPress 9.9, installing 9.9' ),
			'mysqladmin: [Warning] Using a password on the command line interface can be insecure.',
			'cp: db.copy: No such file or directory',
		];

		$utils = new class() extends Utils {
			/**
			 * @param string[] $lines Lines the script printed to stderr.
			 * @return string[]
			 */
			public function filter( array $lines ): array {
				return static::without_script_progress( $lines );
			}
		};

		$this->assertSame(
			$warnings,
			$utils->filter(
				[
					$yellow( 'The plugin logger is already installed.' ),
					$yellow( 'Downloading logger plugin from https://example.org/logger.zip' ),
					...$warnings,
				]
			),
		);
	}
}
