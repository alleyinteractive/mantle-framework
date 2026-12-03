<?php
/**
 * Bootloader class file
 *
 * @package Mantle
 */

namespace Mantle\Framework;

use Closure;
use Mantle\Application\Application;
use Mantle\Console\Command;
use Mantle\Contracts;
use Mantle\Contracts\Framework\Bootloader as Contract;
use Mantle\Framework\Bootstrap\Load_Configuration;
use Mantle\Framework\Bootstrap\Register_Providers;
use Mantle\Http\Request;
use Mantle\Http\Routing\Route_Discovery;
use Mantle\Http\Routing\Router;
use Mantle\Support\Str;
use Mantle\Support\Traits\Conditionable;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;

use function Mantle\Support\Helpers\collect;
use function Mantle\Support\Helpers\mixed;
use function Mantle\Support\Helpers\value;

/**
 * Boot Manager
 *
 * Used to instantiate the application and load the framework given the current
 * context. Removes the need for boilerplate code to be included in projects
 * (ala laravel/laravel) but still allows for the flexibility to do so if they
 * so choose.
 *
 * @todo Add support for console commands.
 */
class Bootloader implements Contract {
	use Conditionable;

	/**
	 * Current instance of the manager.
	 */
	protected static ?Bootloader $instance;

	/**
	 * The application instance.
	 */
	protected string $wp_cli_command_prefix = 'mantle';

	/**
	 * The description of the WP-CLI command.
	 */
	protected string|Closure|null $wp_cli_command_description = '';

	/**
	 * Create a new instance of the application.
	 *
	 * @param Contracts\Application|null $app Application instance.
	 */
	public static function create( ?Contracts\Application $app = null ): static {
		return new static( $app );
	}

	/**
	 * Retrieve the instance of the manager.
	 *
	 * @param Contracts\Application|null $app Application instance.
	 */
	public static function get_instance( ?Contracts\Application $app = null ): Bootloader {
		if ( ! isset( static::$instance ) || ( $app instanceof \Mantle\Contracts\Application && $app !== static::$instance->get_application() ) ) {
			static::$instance = new static( $app );
		}

		return static::$instance;
	}

	/**
	 * Alias to `get_instance()` method.
	 *
	 * @param Contracts\Application|null $app Application instance.
	 */
	public static function instance( ?Contracts\Application $app = null ): Bootloader {
		return static::get_instance( $app );
	}

	/**
	 * Set the instance of the manager.
	 *
	 * @param Bootloader|null $instance Instance of the manager.
	 */
	public static function set_instance( ?Bootloader $instance = null ): void {
		static::$instance = $instance;
	}

	/**
	 * Clear the instance of the manager.
	 */
	public static function clear_instance(): void {
		static::$instance = null;
	}

	/**
	 * Constructor.
	 *
	 * @param Contracts\Application|null $app Application instance.
	 * @param string|null                $base_path Base path for the application.
	 */
	public function __construct( protected ?Contracts\Application $app = null, ?string $base_path = null ) {
		static::set_instance( $this );

		$this
			->with_application( $app ?? new Application( $base_path ) )
			->with_kernels()
			->with_exception_handler()
			->with_wp_cli_options( description: static fn () => __( 'Mantle Framework Command Line Interface', 'mantle' ) );
	}

	/**
	 * Set the application instance to be booted.
	 *
	 * @param Contracts\Application $app Application instance.
	 */
	public function with_application( Contracts\Application $app ): static {
		$this->app = $app;

		return $this;
	}

	/**
	 * Merge additional configuration to the existing configuration.
	 *
	 * Configuration passed will be merged recursively with the existing
	 * configuration after all application configuration has been loaded.
	 *
	 * @param array<string, array<mixed>> $config Configuration to merge.
	 */
	public function with_config( array $config ): static {
		Load_Configuration::merge( $config );

		return $this;
	}

	/**
	 * Bind the application with the default kernels.
	 *
	 * @throws \InvalidArgumentException If the console or HTTP kernel does not implement the correct interface.
	 *
	 * @param class-string<Contracts\Console\Kernel>|null $console Console kernel class.
	 * @param class-string<Contracts\Http\Kernel>|null    $http    HTTP kernel class.
	 */
	public function with_kernels( ?string $console = null, ?string $http = null ): static {
		if ( $console && ! in_array( Contracts\Console\Kernel::class, class_implements( $console ), true ) ) {
			throw new \InvalidArgumentException(
				'Console kernel must implement the Contracts\Console\Kernel interface.',
			);
		}

		if ( $http && ! in_array( Contracts\Http\Kernel::class, class_implements( $http ), true ) ) {
			throw new \InvalidArgumentException(
				'HTTP kernel must implement the Contracts\Http\Kernel interface.',
			);
		}

		assert( $this->app instanceof Contracts\Application, 'Application instance is not set on Bootloader.' );

		$this->app->singleton(
			Contracts\Console\Kernel::class,
			$console ?? \Mantle\Framework\Console\Kernel::class,
		);

		$this->app->singleton(
			Contracts\Http\Kernel::class,
			$http ?? \Mantle\Framework\Http\Kernel::class,
		);

		return $this;
	}

	/**
	 * Bind the application with a exception handler.
	 *
	 * @throws \InvalidArgumentException If the handler does not implement the correct interface.
	 *
	 * @param class-string<Contracts\Exceptions\Handler>|null $handler Exception handler class.
	 */
	public function with_exception_handler( ?string $handler = null ): static {
		if ( $handler && ! in_array( Contracts\Exceptions\Handler::class, class_implements( $handler ), true ) ) {
			throw new \InvalidArgumentException(
				'Exception handler must implement the Contracts\Exceptions\Handler interface.',
			);
		}

		assert( $this->app instanceof Contracts\Application, 'Application instance is not set on Bootloader.' );

		$this->app->singleton(
			Contracts\Exceptions\Handler::class,
			$handler ?? \Mantle\Framework\Exceptions\Handler::class,
		);

		return $this;
	}

	/**
	 * Merge additional service providers to the list of providers.
	 *
	 * @todo Make this method only support class strings with spread with Mantle 2.0.
	 *
	 * @param array<class-string<\Mantle\Support\Service_Provider>>|class-string<\Mantle\Support\Service_Provider> ...$providers List of service providers.
	 */
	public function with_providers( array|string ...$providers ): static {
		Register_Providers::merge( collect( $providers )->flatten()->unique()->all() );

		return $this;
	}

	/**
	 * Setup routing for the application from files and controller attributes.
	 *
	 * Routes from the callback and files are registered before discovered
	 * routes, so they match first when two routes overlap.
	 *
	 * @param Closure(\Mantle\Contracts\Http\Routing\Router):void|null $callback Callback to setup routes.
	 * @param string|null                                              $web Web routes file.
	 * @param string|null                                              $rest_api REST API routes file.
	 * @param bool|callable(\Mantle\Http\Request):bool|null            $pass_through Pass requests through to WordPress (or a callback to determine if it should).
	 * @param bool|string[]                                            $discover Discover routes from controller attributes: true to scan app/http/controller, or the directories to scan.
	 */
	public function with_routing(
		?Closure $callback = null,
		?string $web = null,
		?string $rest_api = null,
		bool|callable|null $pass_through = null,
		bool|array $discover = false,
	): static {
		assert( $this->app instanceof Contracts\Application, 'Application instance is not set on Bootloader.' );

		if ( false !== $discover ) {
			$this->app->singleton(
				Route_Discovery::class,
				static fn ( Contracts\Application $app ) => new Route_Discovery(
					true === $discover ? [ $app->get_app_path( 'http/controller' ) ] : $discover,
					$app->get_cached_routes_path(),
				),
			);
		}

		$this->app->booted(
			static function ( Application $app ) use ( $callback, $web, $rest_api, $pass_through, $discover ): void {
				$router = $app['router'];

				if ( $callback ) {
					$callback( $router );
				}

				if ( $web ) {
					$router->middleware( 'web' )->group( $web );
				}

				if ( $rest_api ) {
					$router->middleware( 'rest-api' )->group( $rest_api );
				}

				if ( false !== $discover ) {
					$discovery = $app->make( Route_Discovery::class );

					$router->middleware( 'web' )->group( static fn ( Router $router ) => $discovery->register( $router, rest: false ) );
					$router->middleware( 'rest-api' )->group( static fn ( Router $router ) => $discovery->register( $router, rest: true ) );
				}

				if ( ! is_null( $pass_through ) ) {
					$router->pass_requests_to_wordpress( $pass_through );
				}
			}
		);

		return $this;
	}

	/**
	 * Setup the WP-CLI command prefix and description.
	 *
	 * @param string|null         $prefix Command prefix.
	 * @param string|Closure|null $description Command description.
	 */
	public function with_wp_cli_options( ?string $prefix = null, string|Closure|null $description = null ): static {
		if ( $prefix ) {
			$this->wp_cli_command_prefix = $prefix;
		}

		if ( $description ) {
			$this->wp_cli_command_description = $description;
		}

		return $this;
	}

	/**
	 * Retrieve the WP-CLI command prefix.
	 */
	public function get_wp_cli_command_prefix(): string {
		return $this->wp_cli_command_prefix;
	}

	/**
	 * Bind to the container before booting.
	 *
	 * @param string              $abstract Abstract to bind.
	 * @param Closure|string|null $concrete Concrete to bind.
	 */
	public function bind( string $abstract, Closure|string|null $concrete ): static {
		assert( $this->app instanceof Contracts\Application, 'Application instance is not set on Bootloader.' );

		$this->app->bind( $abstract, $concrete );

		return $this;
	}

	/**
	 * Boot the application given the current context.
	 */
	public function boot(): static {
		$this->boot_application();

		assert( $this->app instanceof Contracts\Application, 'Application instance is not set on Bootloader.' );

		match ( true ) {
			$this->app->is_running_in_console_isolation() => $this->boot_console(),
			$this->app->is_running_in_console() => $this->boot_console_wp_cli(),
			default => $this->boot_http(),
		};

		return $this;
	}

	/**
	 * Boot the application and attach the relevant container classes.
	 */
	protected function boot_application(): void {
		assert( $this->app instanceof Contracts\Application, 'Application instance is not set on Bootloader.' );

		if ( $this->app->is_booted() ) {
			return;
		}

		if ( function_exists( 'do_action' ) ) {
			/**
			 * Fired before the application is booted.
			 *
			 * @param \Mantle\Contracts\Application $app Application instance.
			 */
			do_action( 'mantle_bootloader_before_boot', $this->app );
		}

		/**
		 * Fired after the application is booted.
		 *
		 * @param \Mantle\Contracts\Application $app Application instance.
		 */
		$this->app['events']->dispatch( 'mantle_bootloader_booted', $this->app );
	}

	/**
	 * Retrieve the application instance.
	 */
	public function get_application(): ?Contracts\Application {
		return $this->app;
	}

	/**
	 * Boot the application in the console context.
	 */
	protected function boot_console(): void {
		assert( $this->app instanceof Contracts\Application, 'Application instance is not set on Bootloader.' );

		$kernel = $this->app->make( Contracts\Console\Kernel::class );

		$kernel->bootstrap();

		$status = $kernel->handle( $input = new ArgvInput(), new ConsoleOutput() );

		$kernel->terminate( $input, $status );

		exit( (int) $status );
	}

	/**
	 * Boot the application in the WP-CLI context.
	 */
	protected function boot_console_wp_cli(): void {
		assert( $this->app instanceof Contracts\Application, 'Application instance is not set on Bootloader.' );

		$kernel = $this->app->make( Contracts\Console\Kernel::class );

		$kernel->bootstrap();

		\WP_CLI::add_command(
			$this->wp_cli_command_prefix,
			function () use ( $kernel ): void {
				$argv = collect( (array) ( $_SERVER['argv'] ?? [] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

				$index = $argv->search( $this->wp_cli_command_prefix );

				// Remove anything before the wp-cli command name.
				if ( false !== $index ) {
					$argv = $argv->slice( (int) $index )->values();
				}

				// Remove the `--url=` option as it shouldn't be passed down to the console command.
				$argv = $argv->filter( static fn ( $value ) => ! Str::starts_with( $value, '--url=' ) );

				$status    = $kernel->handle(
					$input = new ArgvInput( $argv->values()->to_array() ), // @phpstan-ignore-line argument.type
					new ConsoleOutput(),
				);

				$kernel->terminate( $input, $status );

				exit( (int) $status );
			},
			[
				'shortdesc' => mixed( value( $this->wp_cli_command_description ) )->string(),
			]
		);
	}

	/**
	 * Boot the application in the HTTP context.
	 *
	 * @return void
	 */
	protected function boot_http() {
		assert( $this->app instanceof Contracts\Application, 'Application instance is not set on Bootloader.' );

		$kernel = $this->app->make( Contracts\Http\Kernel::class );

		$kernel->handle( Request::capture() );
	}

	/**
	 * Pass through any unknown methods to the application.
	 *
	 * Previously bootstrap/app.php would have return an application instance. To
	 * preserve backwards compatibility, we need to pass through any unknown
	 * methods to the application instance.
	 *
	 * @param string       $method Method to call.
	 * @param array<mixed> $args Arguments to pass to the method.
	 */
	public function __call( string $method, array $args ): mixed {
		return $this->get_application()?->$method( ...$args );
	}
}
