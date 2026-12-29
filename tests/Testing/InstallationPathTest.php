<?php
namespace Mantle\Tests\Testing;

use Mantle\Testing\Installation_Manager;
use Mantle\Testing\Utils;
use PHPUnit\Framework\TestCase;

class InstallationPathTest extends TestCase {
	private const array ENV = [ 'WP_CORE_DIR', 'XDG_CACHE_HOME', 'HOME', 'MANTLE_USE_SQLITE' ];

	private const array CI = [ 'CI', 'GITHUB_ENV', 'GITHUB_REPOSITORY_OWNER', 'GITHUB_WORKFLOW', 'GITHUB_EVENT_NAME' ];

	/** @var array<string, string|false> */
	private array $env_backup = [];

	/** @var array<string, mixed> */
	private array $server_backup = [];

	private string $directory;

	protected function setUp(): void {
		parent::setUp();

		$this->server_backup = $_SERVER;

		foreach ( self::ENV as $name ) {
			$this->env_backup[ $name ] = getenv( $name );
		}

		foreach ( self::CI as $name ) {
			unset( $_SERVER[ $name ] );
		}

		putenv( 'WP_CORE_DIR' );
		putenv( 'XDG_CACHE_HOME=/cache' );
		putenv( 'MANTLE_USE_SQLITE=0' );

		$this->directory = sys_get_temp_dir() . '/mantle-installation-path-' . uniqid();

		mkdir( "{$this->directory}/wp-content", 0777, true );
	}

	protected function tearDown(): void {
		$_SERVER = $this->server_backup;

		foreach ( $this->env_backup as $name => $value ) {
			putenv( false === $value ? $name : "{$name}={$value}" );
		}

		exec( 'rm -rf ' . escapeshellarg( $this->directory ) );

		parent::tearDown();
	}

	public function test_defaults_to_the_temporary_directory(): void {
		$this->assertSame( sys_get_temp_dir() . '/wordpress', $this->manager()->rsync( '/', '/apm/laist' )->get_installation_path() );
	}

	public function test_project_directory_is_named_after_a_content_rooted_repository(): void {
		$this->assertMatchesRegularExpression(
			'#^/cache/mantle/laist-[a-f0-9]{8}$#',
			$this->manager()->with_project_core_dir()->rsync( '/', '/apm/laist/' )->get_installation_path(),
		);
	}

	public function test_project_directory_is_shared_by_everything_in_a_site(): void {
		$content = $this->manager()->with_project_core_dir()->rsync( '/', '/apm/laist/wp-content' )->get_installation_path();
		$plugin  = $this->manager()->with_project_core_dir()->rsync( 'plugins/a', '/apm/laist/wp-content/plugins/a/' )->get_installation_path();

		$this->assertStringStartsWith( '/cache/mantle/laist-', $content );
		$this->assertSame( $content, $plugin );
	}

	public function test_project_directory_differs_between_checkouts_with_the_same_name(): void {
		$this->assertNotSame(
			$this->manager()->with_project_core_dir()->rsync( '/', '/one/laist' )->get_installation_path(),
			$this->manager()->with_project_core_dir()->rsync( '/', '/two/laist' )->get_installation_path(),
		);
	}

	public function test_project_directory_falls_back_to_the_home_cache_directory(): void {
		putenv( 'XDG_CACHE_HOME' );
		putenv( 'HOME=/home/example' );

		$this->assertStringStartsWith(
			'/home/example/.cache/mantle/laist-',
			$this->manager()->with_project_core_dir()->rsync( '/', '/apm/laist' )->get_installation_path(),
		);
	}

	public function test_wp_core_dir_takes_precedence_over_the_project_directory(): void {
		putenv( 'WP_CORE_DIR=/custom/wordpress' );

		$this->assertSame( '/custom/wordpress', $this->manager()->with_project_core_dir()->get_installation_path() );
	}

	public function test_project_directory_is_not_used_in_ci(): void {
		$_SERVER['CI'] = 'true';

		$this->assertSame( sys_get_temp_dir() . '/wordpress', $this->manager()->with_project_core_dir()->get_installation_path() );
	}

	public function test_missing_installation_files(): void {
		$this->assertSame( [ 'wp-load.php', 'wp-settings.php', 'wp-tests-config.php' ], Utils::missing_installation_files( $this->directory ) );

		$this->create_installation();

		$this->assertSame( [], Utils::missing_installation_files( $this->directory ) );
	}

	public function test_sqlite_requires_the_sqlite_drop_in(): void {
		$this->create_installation();

		$this->assertSame( [ 'wp-content/db.php' ], Utils::missing_installation_files( $this->directory, true ) );

		file_put_contents( "{$this->directory}/wp-content/db.php", '<?php // mysqli' );

		$this->assertSame( [ 'wp-content/db.php' ], Utils::missing_installation_files( $this->directory, true ) );

		file_put_contents( "{$this->directory}/wp-content/db.php", "<?php define( 'SQLITE_DB_DROPIN_VERSION', '1' );" );

		$this->assertSame( [], Utils::missing_installation_files( $this->directory, true ) );
	}

	public function test_complete_installation_is_kept(): void {
		$this->create_installation();

		$this->assertTrue( $this->manager()->is_usable( $this->directory ) );
		$this->assertFileExists( "{$this->directory}/wp-load.php" );
	}

	public function test_incomplete_installation_is_removed(): void {
		touch( "{$this->directory}/wp-load.php" );

		$this->assertFalse( $this->manager()->is_usable( $this->directory ) );
		$this->assertDirectoryDoesNotExist( $this->directory );
	}

	public function test_incomplete_custom_core_dir_is_never_removed(): void {
		putenv( "WP_CORE_DIR={$this->directory}" );
		touch( "{$this->directory}/wp-load.php" );

		$this->assertTrue( $this->manager()->is_usable( $this->directory ) );
		$this->assertFileExists( "{$this->directory}/wp-load.php" );
	}

	public function test_custom_core_dir_without_wordpress_is_installed_into_without_being_removed(): void {
		putenv( "WP_CORE_DIR={$this->directory}" );

		$this->assertFalse( $this->manager()->is_usable( $this->directory ) );
		$this->assertDirectoryExists( "{$this->directory}/wp-content" );
	}

	public function test_incomplete_installation_is_not_removed_in_ci(): void {
		$_SERVER['CI'] = 'true';
		touch( "{$this->directory}/wp-load.php" );

		$this->assertTrue( $this->manager()->is_usable( $this->directory ) );
		$this->assertFileExists( "{$this->directory}/wp-load.php" );
	}

	private function create_installation(): void {
		foreach ( [ 'wp-load.php', 'wp-settings.php', 'wp-tests-config.php' ] as $file ) {
			touch( "{$this->directory}/{$file}" );
		}
	}

	private function manager(): Testable_Installation_Manager {
		return new Testable_Installation_Manager();
	}
}

class Testable_Installation_Manager extends Installation_Manager {
	public function __construct() {}

	public function is_usable( string $path ): bool {
		return $this->has_usable_installation( $path );
	}
}
