# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Unreleased

### Added

- `Mantle\Support\Reflector` can now read built attribute instances, cached per class: `class_attribute()` / `class_attributes()` walk parent classes (child first) and `method_attribute()` / `method_attributes()` read a method as the class resolves it. Subclasses of the attribute match, and the return type is generic for PHPStan.
- Models are identified with class attributes from `Mantle\Database\Attributes`: `#[ObjectName( 'book' )]` sets the post type, taxonomy, or other object name, `#[QueryBuilder( My_Builder::class )]` sets the query builder, `#[Table( 'my_table' )]` sets a `Database_Table_Model`'s table, and `#[PrimaryKey( 'my_id' )]` sets the primary key, now readable with `Model::get_primary_key()`. Attributes are inherited, and the framework's models, the application templates, and the `make:model` stubs use them ([#1046](https://github.com/alleyinteractive/mantle-framework/pull/1046)).
- Model attribute behavior is configured with class attributes from `Mantle\Database\Attributes`: `#[Guarded( [ 'ID' ] )]` and `#[Unguarded]` for mass assignment, `#[Hidden( [...] )]` and `#[Visible( [...] )]` for serialization, `#[Casts( [ 'count' => 'int' ] )]`, `#[Appends( [...] )]`, the repeatable `#[Alias( 'title', 'post_title' )]`, and `#[With( [...] )]` for relationships eager loaded on every query. Aliases are inherited and merged with a parent's, the child's winning, and hidden attributes add to a parent's; the other attributes are inherited and replaced by a child's. The framework's models use them ([#1054](https://github.com/alleyinteractive/mantle-framework/pull/1054)).
- Registrable models declare their registration with class attributes from `Mantle\Database\Attributes`: `#[PostType( public: true, ... )]` and `#[Taxonomy( object_types: [ 'post' ], ... )]` take `register_post_type()` / `register_taxonomy()` arguments as named arguments, and `#[ModelRoute( '/news/{slug}' )]` sets a model's permalink route. A `get_registration_args()` method stays available for arguments that can't be constants, such as translated labels, and is merged over the attribute's. The `make:model --registrable` stubs use them ([#1055](https://github.com/alleyinteractive/mantle-framework/pull/1055)).
- Database factories declare their model with the `#[FactoryFor( Post::class )]` attribute, and models name their factory with `#[UseFactory( Book_Factory::class )]`. A subclass's `$model` default and a model's `new_factory()` method still work, and whichever is declared nearest to the class wins. The core factories and the `make:factory` stubs use `#[FactoryFor]` ([#1045](https://github.com/alleyinteractive/mantle-framework/pull/1045)).
- Class-based event listeners that implement `Can_Queue` are now pushed to the queue instead of running inline. The listener's `$queue` and `$delay` properties and its `#[Tries]`, `#[RetryBackoff]`, and `#[Timeout]` attributes are applied to the job, an optional `should_queue()` method can skip queueing per event, and a `failed()` method on the listener is called when the job fails ([#948](https://github.com/alleyinteractive/mantle-framework/pull/948)).
- A repeatable `#[Listen( Event::class, Listener::class, priority: 10 )]` attribute (`Mantle\Events\Attributes\Listen`) registers listeners on the application's `Event_Service_Provider`. Attributes on a parent provider are inherited ([#1049](https://github.com/alleyinteractive/mantle-framework/pull/1049)).
- Testing: `mantle-framework/testing` now requires [`laravel/pao`](https://github.com/laravel/pao), so an AI agent that runs your tests gets a JSON summary instead of the usual PHPUnit output ([#1035](https://github.com/alleyinteractive/mantle-framework/issues/1035)).
- Testing: While Laravel PAO is active, Mantle skips its own informational messages, such as installer progress and snapshot notices; warnings, errors, and messages you print with `Utils::info()` still show ([#1035](https://github.com/alleyinteractive/mantle-framework/issues/1035)).

### Fixed

- Testing: `#[Acting_As_Super_Admin]` tests are skipped on single site with PHPUnit before 12.5.40, instead of erroring ([#737](https://github.com/alleyinteractive/mantle-framework/issues/737)).
- A taxonomy model's object types can name a registrable model class again; it previously called a `get_registration_name()` method that no longer exists ([#1055](https://github.com/alleyinteractive/mantle-framework/pull/1055)).
- A discovered listener method with more than one `#[Action]` attribute is now registered for each of them instead of only the last ([#1049](https://github.com/alleyinteractive/mantle-framework/pull/1049)).
- Testing: tests run through the rsync installation no longer end with "Premature end of PHP process while the bootstrap script was loaded" and exit code 2 on PHPUnit 13.5+ ([#1058](https://github.com/alleyinteractive/mantle-framework/pull/1058)).
- `wp mantle hook-usage` no longer returns `true` from its cache on a second run, handles hooks containing `/`, and skips comments, strings, and method calls such as `$this->add_action()`. It now also finds hooks being removed, checked, or fired, plus Hookable `on_*` / `action__*` / `filter__*` methods and `#[Action]` / `#[Filter]` attributes ([#927](https://github.com/alleyinteractive/mantle-framework/pull/927)).

### Changed

- Testing: The installer prints one summary line, such as `WordPress 7.1.5 · single site · 2 active plugins`. Progress details print only in debug mode or when an install script fails ([#1035](https://github.com/alleyinteractive/mantle-framework/issues/1035)).
- `Mantle\Contracts\Database\Registrable` no longer requires `get_registration_args()`, since a registrable model can be configured entirely with `#[PostType]` or `#[Taxonomy]` ([#1055](https://github.com/alleyinteractive/mantle-framework/pull/1055)).
- **Breaking: requires PHPUnit 12.5.23+ or 13.1.7+.** The framework, `mantle-framework/testkit`, and `mantle-framework/testing-dependencies` now require `phpunit/phpunit: ^12.5.23 || ^13.1.7`. PHPUnit 10 and 11 are no longer supported ([#737](https://github.com/alleyinteractive/mantle-framework/issues/737)).
- `spatie/phpunit-snapshot-assertions` now requires `^5.1` and `nunomaduro/collision` now requires `^8.9.3`, the oldest version that works with `laravel/pao`; the older majors only supported PHPUnit 9 and 10.
- The Mantle test suite now uses PHPUnit attributes exclusively. PHPUnit 12 no longer reads docblock annotations such as `@test`, `@dataProvider`, and `@group`, so convert your own tests to attributes (Rector's `PHPUnitSetList::ANNOTATIONS_TO_ATTRIBUTES` set does this automatically).
- The `Makes_Http_Requests_With_Feeds`, `Makes_Http_Requests_With_Sitemaps`, and `Makes_Http_Requests_With_Templates` set-up methods now run through a `#[Before]` attribute after `setUp()` finishes, rather than from inside `TestCase::setUp()`.
- A trait's `{trait}_set_up()` method that has a `#[Before]` attribute is no longer also called by `TestCase::setUp()`, so it runs once per test instead of twice.
- **The queue system now stores jobs in a dedicated database table instead of the `wp_posts` table (#660).** Jobs are backed by a new `{prefix}mantle_queue` table for better performance and isolation. The post-based WordPress provider (`Mantle\Queue\Providers\WordPress\Provider` and its `Meta_Key`, `Queue_Record`, `Post_Status`, `Scheduler`, and `Queue_Worker_Job` companions) has been removed and replaced by `Mantle\Queue\Database_Queue_Provider`, `Database_Scheduler`, and the `Mantle\Queue\Jobs\*` classes (`Job`, `Database_Job`, `Database_Job_Record`, `Status`). This is a backwards-incompatible change for code that referenced those classes directly. Use `wp mantle queue:cleanup --legacy` to remove jobs left in the old post type ([#708](https://github.com/alleyinteractive/mantle-framework/pull/708)).
- The `Mantle\Contracts\Queue\Provider` contract's `push()` method now accepts an optional `?string $queue` argument, and `pending_count()` was renamed to `pending_size()` with a new `size()` method added ([#708](https://github.com/alleyinteractive/mantle-framework/pull/708)).
- Testing: The `assertInCronQueue()` / `assertNotInCronQueue()` assertions now default to not checking arguments unless `$args` is passed, and gained `assertCronScheduled()` / `assertCronNotScheduled()` aliases. When `$args` is passed, only an event with exactly those arguments is matched: `assertInCronQueue( 'hook' )` now passes for an event scheduled with any arguments, and `assertNotInCronQueue( 'hook', $args )` no longer also fails for an event scheduled with no arguments ([#708](https://github.com/alleyinteractive/mantle-framework/pull/708)).
- Testing: `Interacts_With_Cron::dispatch_cron()` now returns the number of events dispatched, and `run_cron_event()` throws a `RuntimeException` if an event cannot be unscheduled ([#708](https://github.com/alleyinteractive/mantle-framework/pull/708)).
- **Queue jobs are now configured with PHP attributes instead of properties.** Use `#[Tries( 3 )]`, `#[RetryBackoff( 60 )]`, and `#[Timeout( 1800 )]` from `Mantle\Queue\Attributes` on the job class. The `$tries`, `$retry_backoff`, and `$timeout` properties are no longer read, so a job that still sets them falls back to the defaults (one attempt, no backoff, a 600 second timeout) and triggers a `_doing_it_wrong()` notice when it is dispatched. Attributes are inherited from parent job classes ([#1042](https://github.com/alleyinteractive/mantle-framework/pull/1042)).
- Queue job attempts are now counted when a worker starts the job, so a job that crashes its worker is marked failed once it runs out of tries instead of being retried indefinitely. Retrying a failed job from the admin resets its attempts ([#708](https://github.com/alleyinteractive/mantle-framework/pull/708)).
- `queue:cleanup` ages completed and failed jobs from their last attempt rather than their scheduled date, so a job that waited in a backed-up queue is not deleted as soon as it finishes ([#708](https://github.com/alleyinteractive/mantle-framework/pull/708)).
- A queued job whose class no longer exists is marked failed instead of completed without running ([#708](https://github.com/alleyinteractive/mantle-framework/pull/708)).
- On multisite, a job dispatched inside `switch_to_blog()` is stored in and scheduled on that site, creating its queue table if the site has not booted since the table was added ([#708](https://github.com/alleyinteractive/mantle-framework/pull/708)).
- A job's `failed()` handler that throws is logged on the job and reported instead of aborting the rest of the worker's batch ([#708](https://github.com/alleyinteractive/mantle-framework/pull/708)).
- `Database_Query_Builder::where()` with an array value now queries with `IN`, and a where clause that cannot be prepared throws instead of being dropped from the query ([#708](https://github.com/alleyinteractive/mantle-framework/pull/708)).

### Removed

- **The `$listen` property and `get_listen()` method of `Mantle\Framework\Providers\Event_Service_Provider` have been removed.** Register listeners with the `#[Listen]` attribute on the provider instead, or call `Event::listen()` from its `boot()` method for listeners that can't be written in an attribute, such as closures. A provider that still declares either one triggers a `_doing_it_wrong()` notice ([#1049](https://github.com/alleyinteractive/mantle-framework/pull/1049)).
- Testing: removed the `@expectedDeprecated` and `@expectedIncorrectUsage` docblock annotations, which only worked on PHPUnit 11. Use the `#[Expected_Deprecation]` and `#[Expected_Incorrect_Usage]` attributes ([#737](https://github.com/alleyinteractive/mantle-framework/issues/737)).
- Testing: removed `get_annotations_for_method()` and `skip_for_phpunit_12()` from the test case ([#737](https://github.com/alleyinteractive/mantle-framework/issues/737)).
- Removed the deprecated `Mantle\Testing\Concerns\PHPUnit_Upgrade_Warning` trait and `Installation_Manager::silence_phpunit_warning()`. Remove any `silence_phpunit_warning()` calls from your test bootstrap.

## v1.24.0

### Security

- `where_raw()` / `whereRaw()` now pass array values (used with `IN` / `NOT IN`) through `$wpdb->prepare()`. Before, each value was only run through `esc_sql()` and left unquoted, which allowed SQL injection ([#1039](https://github.com/alleyinteractive/mantle-framework/pull/1039)).

### PHP 8.6

Completes PHP 8.6 support, which started in 1.23.0 with the move off `spl_object_hash()` ([#1014](https://github.com/alleyinteractive/mantle-framework/pull/1014)). Tracked in [#1012](https://github.com/alleyinteractive/mantle-framework/issues/1012).

- Mantle now installs on PHP 8.6 without `--ignore-platform-req`. Its Laminas Validator dependencies (through `alleyinteractive/wp-type-extensions` 5.1 and `alleyinteractive/wp-match-blocks` 5.0) now support PHP 8.6.
- Testing: `mantle-framework/testing-dependencies` now requires `alleyinteractive/wp-match-blocks`, which the block assertions (`assertStringHasBlock()`, `assertPostHasBlock()`, and others) call but no package declared. It allows `^4.0 || ^5.0`: PHP 8.3 resolves 4.x, and PHP 8.4+ resolves 5.0 ([#1036](https://github.com/alleyinteractive/mantle-framework/pull/1036)).

### Fixed

- `Collection::where()` accepts a non-string operator, as in Laravel, instead of throwing a `TypeError` ([#1018](https://github.com/alleyinteractive/mantle-framework/pull/1018)).
- Remove redundant return tags and document that `preg_replace_array()` can return `null` on a regex error. Native signatures are unchanged ([#1033](https://github.com/alleyinteractive/mantle-framework/pull/1033)).

### Added

- Testing: `test-image.webp` in the test kit's `data/images` folder, copied from WordPress core's test data, for tests that need a WebP file (`DIR_TESTDATA . '/images/test-image.webp'`) ([#561](https://github.com/alleyinteractive/mantle-framework/issues/561)).
- Testing: `#[Acting_As_Super_Admin]` signs in a super admin for multisite tests and cleans up after the test ([#1028](https://github.com/alleyinteractive/mantle-framework/issues/1028)).
- Testing: Public skip helpers accept custom messages without changing their default messages or skip conditions ([#1027](https://github.com/alleyinteractive/mantle-framework/issues/1027)).
- Testing: `assertHookCallbackCount()` asserts how many callbacks on a hook call a method on an object of a class, at one priority or at any. It does not need the object that added them ([#1025](https://github.com/alleyinteractive/mantle-framework/pull/1025)).
- `Option::save()` accepts an optional `$autoload` argument to set whether the option is autoloaded. The default (`null`) keeps the current behavior. The value is only applied when the option value changes ([#1021](https://github.com/alleyinteractive/mantle-framework/pull/1021)).

### Changed

- Normalize spacing after `@param` in PHPDoc across the repository ([#1029](https://github.com/alleyinteractive/mantle-framework/issues/1029)).

## v1.23.0

### Added

- PHP 8.6 support. `spl_object_hash()`, deprecated in PHP 8.6, is replaced with `spl_object_id()` in the query builders, global scopes, view cache keys, and the testing preload. Closure global scope keys now carry a `closure:` prefix and stay string keys for `with_global_scope()` ([#1014](https://github.com/alleyinteractive/mantle-framework/pull/1014)).
- Chainable HTML assertions `assertHasClass()`, `assertNotHasClass()`, `assertHasAnyClass()`, and `assertNotHasAnyClass()`. They replace `has_class()` mid-chain, which silently returned `false` instead of failing ([#883](https://github.com/alleyinteractive/mantle-framework/pull/883)).
- Factory `with_meta()` (post, term, user, Co-Authors Plus, and Byline Manager factories) accepts
  several meta arrays in one call. A key repeated across the arrays is stored once per array,
  which creates multiple meta entries for the same key ([#925](https://github.com/alleyinteractive/mantle-framework/pull/925)).

### Fixed

- `WordPress_Cache_Repository::get_multiple()` (and `getMultiple()`) unwraps values stored by `flexible()`, matching `get()` ([#971](https://github.com/alleyinteractive/mantle-framework/pull/971)).
- Child views (`view( '_child' )`) resolve when a directory in the parent view's path contains a dot ([#1014](https://github.com/alleyinteractive/mantle-framework/pull/1014)).

#### Database

- Term queries honor the current page: `chunk()`, `each()`, `map()`, `paginate()`, and `for_page()` no longer return the first page forever.
- `Comment::save()` no longer overwrites the comment ID with `1` after an update and no longer throws when nothing changed.
- Multiple `orderBy()` calls produce a valid `orderby` map for post queries; term queries throw a `Query_Exception` instead of fataling.
- Relationship results are no longer silently capped at 100 items for lazy or eager loading.
- `Length_Aware_Paginator`: the last page no longer reports more results, `elements()` includes the last page, and `has_previous()` is correct.
- `Paginator::has_more()` for simple pagination no longer always returns true; one extra row is fetched to detect the next page.
- Factory definitions ran N times on the Nth `create()` because the middleware stack was mutated on every call; `create_many()` is now linear.
- `where( 'post_title', ... )`, including `first_or_create()` and `update_or_create()`, queries the title instead of silently matching the newest post.
- `Post::schedule()` and date-only saves sync `post_date_gmt`, so a scheduled post is no longer flipped back to published by WordPress.
- `count()` and `exists()` no longer mutate the query builder they are called on.
- `isset( $model->meta['key'] )` and `$model->meta->key` report missing meta as absent/null instead of `''`.
- Reading `$term->parent` on an unsaved term no longer recurses infinitely; `Term::save()` hydrates the slug and `term_taxonomy_id` and marks the model as existing.
- `Database_Table_Model::save()` no longer throws on a no-op update, and the table query builder honors `orderBy()`.
- Models insert raw attribute values so accessors and casts are not baked into the stored row on create.
- `Post::find()` and `Comment::find()` return null for an empty value instead of the global post or comment.

#### HTTP

- Route model binding no longer resolves draft, pending, private, future, or trashed posts for users who cannot read them ([#165](https://github.com/alleyinteractive/mantle-framework/pull/165)).
- `Request::file()`, `all_files()`, and `has_file()` no longer throw a `TypeError` on a real upload.
- Fluent route attributes such as `middleware()` and `name()` no longer leak to sibling routes registered inside a `rest_api()` closure.
- REST routes sharing a path across different namespaces no longer overwrite each other.
- `Route::rest_api( $namespace, $uri, 'Controller@method' )` is accepted.
- A request with an unsupported method on a Mantle route returns a 405 with an `Allow` header instead of a 500.
- Routes returning `[]`, `''`, `'0'`, `0`, or `false` send that value instead of an empty `text/html` body.
- Interface-typed route and controller parameters are resolved from the container.
- Nested named route groups combine their name prefixes instead of naming the route "Arrayindex".
- `prefix()`, `name()`, `where()`, and `domain()` apply to a route registered directly (e.g. `Route::prefix( 'api' )->get( ... )`) instead of being silently ignored outside of `group()`. `where()` and `domain()` now apply to grouped routes as well. REST routes pick up `prefix()` and `name()` but not `where()` or `domain()`, since WordPress matches them by their path pattern.
- HTTP client: `json()` no longer fatals on scalar JSON bodies, `with_user_agent()` is sent, a repeated header replaces the previous value instead of sending "Array", `send()` keeps a URL set before it when a base URL is configured, and base URLs join paths with exactly one slash.
- HTTP client: the URL, method, query, and body passed to `get()`, `post()`, `send()`, and the other verb methods apply only to that request instead of leaking into later requests made with the same client; options set with the fluent builder still persist.

#### Core

- Event listeners that return nothing, or declare `void`, no longer replace the payload passed to later listeners, and an object event is never replaced by a listener's return value.
- `Dispatcher::forget( $event, $listener )` removes the given listener instead of being a no-op.
- Listeners with a `mixed` parameter no longer throw a `ValueError` when the event is dispatched.
- `Collection::sole()` throws `Multiple_Items_Found_Exception` instead of a `TypeError`, `duplicates_strict()` compares strictly, `nth()` honors an offset larger than the step, and `where()`/`contains()` treat `!=` and `<>` loosely as Laravel does.
- The console signature parser no longer treats `--` inside an argument description as an option.
- `Console\Kernel::register()` accepts a command instance.
- `Alias_Loader::alias()` registers the alias in the right direction.
- The container builds classes with variadic scalar constructors and spreads variadic class dependencies.
- `Stringable::to_date()` no longer requires WordPress to be loaded.

#### Cache, queue, scheduling, filesystem, views, and blocks

- Scheduled commands registered with `Schedule::command()`, including the framework's nightly `queue:cleanup`, run instead of failing on an uninitialized command container.
- `queue:run` processes `queue.batch_size` jobs by default and accepts `--count=N`.
- The `can:ability_a,ability_b` middleware checks every ability instead of only the first.
- `Cache::tags()->clear()` flushes only the tagged group instead of the entire object cache when the object cache supports group flushing (WordPress 6.1+ core, or a drop-in that declares `flush_group`); otherwise it still flushes everything. Tag names are joined with `:` to avoid collisions.
- A cached `false` is a hit for `get()`, `has()`, `add()`, `remember()`, and `pull()`, and `get_multiple()` honors its default.
- The queue admin "Run" action locks the job for the timeout from now instead of a timestamp in 1970.
- The WordPress queue provider keeps backslashes in a job's string properties (such as namespaced class names) instead of stripping them when the job is stored, and no longer strips them from the in-memory job.
- Blocks without an explicit editor script no longer fatal on an undefined `mix()`, the editor script version is read from `.asset.php` or `.asset.json`, and a missing asset file no longer breaks registration.
- View data named `post`, `posts`, `id`, `comment`, or `wp` is no longer silently dropped in PHP and Blade views.
- Local disk sub-directories are created with public (0755) visibility by default.
- `Filesystem_Adapter::put()` returns false on a write failure unless the disk is configured to throw.
- `Log::log()` accepts integer Monolog levels.
- `@alias/view` hints resolve only against the aliased path, and the `@framework-views` alias used by `Wrap_Template` is registered.
- `loop()` and `iterate()` accept collections and other iterables.
- `Filesystem::link()` creates a symlink on macOS and Linux.
- `Uploaded_File::store_as_attachment()` with a sub-path no longer doubles the path in `_wp_attached_file` and attachment URLs.
- The asset loader reads `assets.path` (it read `asset.path`), and `#[Admin]` can be applied to classes.

#### Testing

- A throwing trait teardown (an unexpected incorrect usage, deprecation, or hook expectation) no longer skips the database rollback, hook restore, and current user reset for that test.
- `$_SERVER` and `current_screen` are reset after every test.
- A test skipped by a `#[Before]` hook (such as `Multisite_Test` and `Single_Site_Test`) is no longer reported as an error on PHPUnit 12.5.40 and later, which does not run `setUp()` for it but still runs `tearDown()`.
- REST requests made with the test client are served once instead of once per request made so far in the test.
- `wp_scripts` and `wp_styles` are deep-copied so localized and inline data on core handles no longer leaks between tests.
- User roles and capabilities are restored between tests ([#828](https://github.com/alleyinteractive/mantle-framework/pull/828)).
- A checkout whose path contains the content directory but has no WordPress installation above it is rsynced instead of silently skipping `maybe_rsync()`, `with_sqlite()`, and related calls ([#906](https://github.com/alleyinteractive/mantle-framework/pull/906)).
- `assertDatabaseHas()` and `assertHookApplied()` honor an explicit count of 0.
- A failed `chdir()` fallback during rsync no longer exits silently, and the composer executable detection works.
- The user factory generates unique logins and emails.

### Changed

- Relationship queries default to no limit; chain `take()` on the relationship to limit results.
- Added `offset()` and `skip()` to the query builder.
- `Collection::duplicates()` compares loosely (`==`) like Laravel; `duplicates_strict()` compares strictly. Previously the two were inverted.
- `Authorize::handle()` accepts a variadic list of abilities (`string ...$abilities`). A subclass overriding `handle()` with the old `string $ability = ''` signature must update it.
- The `Authorize` middleware's insufficient-permissions message is filtered via `mantle_auth_insufficient_permissions_error`; it reused the not-logged-in filter name before.
- The WordPress queue scheduler reads its configuration from `queue.wordpress.*` (lowercase, matching the shipped `config/queue.php`). A project that keyed the array as `queue.WordPress` to match the old lookup must rename it.
- The test case resets `$_SERVER` (`HTTP_HOST`, `REQUEST_URI`, `REQUEST_METHOD`, `HTTPS`, ...) and `current_screen` after every test. Values set once in a bootstrap file no longer survive past the first test; set them in `setUp()` or via `with_https()`/`with_header()` on the request instead.
- Web routes enforce `where()` patterns and `domain()` hosts. A request that fails a pattern or comes from another host now gets a 404 where it used to match the route.
- After a verb call such as `get()` or `post()`, the HTTP client's `url()` and `method()` no longer return that request's values, and `purge()` with no URL throws instead of purging the previous request. Pass the URL to `purge()`.
- HTTP client middleware receives a per-request copy of the pending request, so changes it makes (such as a refreshed auth header) no longer carry over to later requests made with the same client.
- The `guzzlehttp/guzzle` requirement allows `^7.7 || ^8.0` ([#910](https://github.com/alleyinteractive/mantle-framework/pull/910)).
- **Breaking:** `Mantle\Contracts\Assets\Load_Method` is now a string-backed enum. `Asset_Manager::load_method()`, `Asset_Manager::resolve_load_method()`, and the `$load_method` argument of `Asset`/`asset()->script()`/`asset()->style()` accept a `Load_Method` case instead of a string. Upgrade: keep passing `Load_Method::ASYNC` (now an enum case), replace raw strings such as `'async'` with `Load_Method::from( 'async' )`, and use `Load_Method::ASYNC->value` wherever you need the string.
- **Breaking:** `Mantle\Contracts\Assets\Load_Hook` is now a string-backed enum. The `$load_hook` argument of `Asset` accepts a `Load_Hook` case or a custom action name. Upgrade: use `Load_Hook::FOOTER->value` wherever you compared against or passed the old constant as a string.
- **Breaking:** `Mantle\Framework\Bootloader::with_providers()` accepts only service provider class names as variadic arguments and no longer accepts arrays. Upgrade: replace `->with_providers( [ A::class, B::class ] )` with `->with_providers( A::class, B::class )`, or spread an existing array with `->with_providers( ...$providers )`.

### Deprecated

- `assertNodeHasClass()` and `assertNodeHasAnyClass()` on the HTML assertions. Use `assertHasClass()` and `assertHasAnyClass()` ([#883](https://github.com/alleyinteractive/mantle-framework/pull/883)).
- Rector config (`rector.php`) drops skips and rules that Rector 2.8 deprecated, so `composer rector` prints no warnings.

### Fixed

- Event listeners with a `mixed` parameter no longer throw a `ValueError` when called.

## v1.22.2

### Changed

- Updated the `alleyinteractive/wp-asset-manager` requirement to allow `^1.4.0 || ^2.0` ([#919](https://github.com/alleyinteractive/mantle-framework/pull/919)).
  Projects that require the plugin only through Mantle will upgrade to 2.x on `composer update`.
  Review the [wp-asset-manager 2.0 changes](https://github.com/alleyinteractive/wp-asset-manager/releases/tag/v2.0.0)
  first: for example, a stylesheet with the `defer` load method now loads as `async` and raises
  a `_doing_it_wrong()` notice.

### Deprecated

- `Mantle\Contracts\Assets\Load_Method::ASYNC_DEFER`. wp-asset-manager 2.0 removed the `async-defer`
  load method. Mantle passes it through on wp-asset-manager 1.x and loads it as `async` on 2.x.
  This also applies to a script asset that calls both `async()` and `defer()`. It will be removed
  in Mantle 2.0.

### Fixed

- Fixed a PHPStan `catch.neverThrown` error in `HTML_Helpers::convertToHtmlEntities()`.

## v1.22.1

### Fixed

- Bumped `league/commonmark` to fix a XSS vulnerability.

## v1.22.0

### Changed

- Updated the `alleyinteractive/wp-type-extensions` requirement to allow `>=3.0.0 <6.0.0`.

## v1.21.0

### Changed

- **The minimum supported PHP version is now 8.3.** The framework and every package
  now require `php: ^8.3`; PHP 8.2 is no longer supported. The CI test matrix and the
  Rector target version were updated to match. This is a backwards-incompatible change
  for projects still running PHP 8.2.

- **The framework is now fully PSR-4 compliant ([#812](https://github.com/alleyinteractive/mantle-framework/pull/812)).** Class, trait, interface, and
  enum names — and the published package names (which remain lowercase-hyphenated, e.g.
  `mantle-framework/http-client`) — are unchanged, so this is not a breaking change.

  - Every package's files and namespace directories were renamed to match their
    class/trait/interface/enum names.
  - The source tree was restructured from `src/mantle/` to `src/Mantle/`, with each
    package directory PascalCased to match its namespace (e.g. `http-client` →
    `Http_Client`, `rest-api` → `REST_API`).
  - The root autoload was collapsed to a single `"Mantle\\": "src/Mantle/"` PSR-4
    mapping.
  - The `alleyinteractive/composer-wordpress-autoloader` dependency was removed
    entirely; classes now resolve through Composer's native PSR-4 autoloader.
  - The `App\`-namespaced scaffolding stubs under
    `framework/resources/application-structure/` are intentionally left as-is (they are
    templates published into new applications, not autoloaded framework code) and remain
    excluded from the classmap.

### Fixed

- **Cache:** `Repository::remember()` and `remember_forever()` now return the computed value on a cache miss instead of the boolean result of storing it.
- **Cache:** `Repository::pull()` now returns the cached value (or the default when absent) instead of always returning the default.
- **HTTP Client:** `Pending_Request::retry()` now applies the configured delay between retries (the value was stored under a key that `send()` never read, so retries always ran with no delay).
- **HTTP:** `Response` now serializes `Jsonable` and `Arrayable` payloads via `to_json()`/`to_array()` instead of `json_encode()`-ing the raw object.
- **HTTP:** `Request::offsetExists()` no longer throws a `TypeError` when the request has no route parameters set.
- **HTTP:** `Route::get_request_parameters()` no longer fatals when route parameters are unset; it returns an empty array.
- **HTTP:** `bearer_token()` now returns `null` for non-Bearer `Authorization` headers instead of the raw header value.
- **Database:** `Builder::without()` now removes eager-loaded relations correctly (it compared array keys instead of values and removed nothing).
- **Database:** Reading a queued term attribute now returns all queued terms instead of only the first.
- **Database:** `Has_One_Or_Many::save()` no longer issues a spurious query (and possible fatal) via `$model->first()` when resolving the object name.
- **Queue:** The WordPress provider now sets job locks to an absolute expiry timestamp, so locked jobs are no longer treated as immediately unlocked.
- **Queue:** The scheduler now caps the number of scheduled batches at `max_concurrent_batches` instead of over-scheduling.
- **Console:** `Application::test()` now passes the command name (not the command instance) to the tester.
- **Console:** `option()` no longer discards falsy option values (e.g. `0`, `''`, `false`) in favour of the default.
- **Support:** `defer()` now finishes the request before running the deferred callback.
- **Support:** `Stringable::split()` defaults to an unlimited split (`-1`) so it actually splits on a regex pattern.
- **Support:** `Str::mask()` now respects the supplied encoding when building the trailing segment.

## v1.20.0

### Added

- Added support for a configurable `wp-content` directory name via the `WP_CONTENT_DIR_NAME` environment variable.

  Mantle previously hard-coded `wp-content` when detecting whether the codebase already lives inside a WordPress installation and when resolving the installation root. This broke custom layouts such as Bedrock (which uses `app`). The directory name now defaults to `wp-content` and can be overridden with `WP_CONTENT_DIR_NAME`. Setting it to a value that does not appear in the project path also lets a plugin/theme that lives inside a WordPress install opt into an isolated test installation.

### Changed

- The `mantle-framework/testing` package is now fully PSR-4 compliant: files and
  directories were renamed to match their class/trait names. Class and trait
  names are unchanged, so this is not a breaking change.

## v1.19.4

### Fixed

- Preserve `$_wp_post_type_features` between tests in `Preserves_Globals`.

  When a test called `unregister_post_type()`, the post type itself was restored from the snapshot on the next test, but its features (title, editor, etc.) were not. `post_type_supports()` then returned false for the supposedly-restored post type.

### Changed

- Pin `symfony/dom-crawler` to `^7.4.12`.

## v1.19.3

### Fixed

- Improve `admin_screen_tear_down` for missing backup case.

  Modify `Admin_Screen` trait tear down to (un)set current screen when no backup exists.

## v1.19.2

### Fixed

- Fixed issue with class not being found because of case-sensitivity in the autoloader on some filesystems.

## v1.19.1

### Fixed

- Fixed potential issue with bad typing on the Query Monitor package.

## v1.19.0

- Fix issue introduced in v1.18.1 with packages being moved to `require-dev`.

  New projects that depend on `alleyinteractive/mantle-framework` should
  require on the newly created `mantle-framework/testing-dependencies` package. Projects
  that depend on `mantle-framework/testkit` are not affected. Because
  `mantle-framework/testing-dependencies` also requires PHPUnit, you can also drop
  that as a dependency if you were requiring it directly.

  To upgrade your project, run the following commands:

  ```bash
  # If you were requiring PHPUnit directly.
  composer remove phpunit/phpunit --dev

  # Require the new testing dependencies package.
  composer require alleyinteractive/mantle-framework/testing-dependencies --dev
  ```

  Projects that depend only on Mantle Testkit (`mantle-framework/testkit`) are not affected.

## v1.18.2

### Fixed

- Fix issue with query monitor throwing a fatal error with a miss-matched type.

## v1.18.1

### Changed

- Moved `spatie/phpunit-snapshot-assertions` to `require-dev` for the root package.

## v1.18.0

### Added

- Added a `Delayed_Feature` class to `mantle-framework/types`.

### Fixed

- Allow a request without a duplicate `/` to the HTTP Client when using a base URL.

## v1.17.0

### Added

- Added a `Carbon` class and `travel()` helper in tests to make time mocking easier during testing.
- Added proper support for testing `robots.txt`, feeds, and sitemaps via the testing
  framework's HTTP request methods.
- Added a `Spy_Sitemaps_Renderer` class to replace the sitemap renderer during testing
  to allow for spying on sitemap render calls.

### Changed

- **Potentially breaking:** The `$wp_rewrite` global and public query variables in `WP`
  are now backed up before any tests are run and restored before each test to prevent
  side effects from tests that modify these globals. This will allow tests to properly
  modify the rewrite rules and public query variables without affecting other tests.
- Adds PHPStan testing to more traits.
- Clear object metadata lazy load queue when tearing down a test.

## v1.16.0

### Added

- Added a Query Monitor panel for HTTP client requests made during the request.
  Includes both Mantle and non-Mantle HTTP requests that use `wp_remote_*()`
  functions.
- Added `install_plugins()` helper to the testing installation manager to install
  plugins during testing.

### Changed

- Added `pest` command support to the installation manager's
  `get_phpunit_command()` method to properly detect a Pest testing environment.

## v1.15.0

### Added

- Added better messaging for early `_doing_it_wrong()` calls during testing
  bootstrap.
- Added PHP 8.5 support.

### Changed

- Tests that call `$this->ignoreIncorrectUsage()` or use
  `Ignore_Incorrect_Usage` will no longer make any assertions. Only using the
  `$this->setExpectedIncorrectUsage()` method or the `Expected_Incorrect_Usage`
  attribute will make assertions and pass the test.

## v1.14.1

### Added

- Added closure support for the stale and expire TTLs in the flexible cache
  middleware.
- Added custom cache key support to the HTTP Client cache middleware and flexible cache
  middleware.

### Changed

- Dropped more code support for PHPUnit versions prior to 10.

## v1.14.0

### Added

- Added `laravel/serializable-closure` as a dependency to `mantle-framework/support` to
  support serialization of closures.
- Added support for `Mantle\Types\Validator` attributes on service providers to
  conditionally boot them based on custom logic.
- Added `Mantle\Types\Attributes\Admin` and `Mantle\Types\Attributes\Request`
  validator attributes.

### Changed

- **Bumped minimum PHPUnit version to `10.0.7`.**

  New projects should not pin a version and inherit the latest from the
  framework or `mantle-framework/testing`.
- **📌 Potentially breaking change: 📌** Backup and restore WordPress globals
  (`wp_post_statuses`, `wp_post_types`, and `wp_taxonomies`) before any test
  runs and then restore it before each test to prevent side effects from tests
  that modify these globals. It will also ensure that meta, post types, and
  taxonomies that are registered on `init` (before any test has run when
  WordPress is booted) are preserved between tests. Previously, meta keys were
  always unregistered between tests and any post types or taxonomies registered
  during a test would persist to the next test.

  Note: This is not supported in PHPUnit versions prior to 10.
- Post meta is no longer unregistered on tearDown. You can now opt into
  unregistering all meta using the `Unregister_All_Meta_Keys` trait.
- The framework is now compatible with PHPStan level 8. Many types have been added
  throughout the framework to support this.

## v1.13.4

- Bump `symfony/http-foundation` to `^7.3.7` to address security issue.

## v1.13.3

No changes, re-released to fix a bad tag.

## v1.13.2

### Fixed

- Fixed issue where `is_dir()` is called with multiple arguments in the console kernel.

## v1.13.1

### Fixed

- Fixed issue with `wpmu_delete_blog()` not being loaded before use.

## v1.13.0

### Added

- Added `scheduled()` state to post factory to create scheduled posts.
- Added `create_ordered_set_and_get()` method to factories to create and
  retrieve an ordered set of models.
- Added `collect_many()` and `collect_many_and_get()` methods to factories to
  create multiple models and return them as a collection.
- Added support for passing callables as model attributes in factories.
- Added `PermalinkStructure` attribute to set the permalink structure during tests.
- Added `scheduled()` state to post factory to create scheduled posts.
- Added `create_ordered_set_and_get()` method to factories to create and
  retrieve an ordered set of models.
- Added `collect_many()` and `collect_many_and_get()` methods to factories to
  create multiple models and return them as a collection.
- Added support for passing callables as model attributes in factories.
- Added `PermalinkStructure` attribute to set the permalink structure during tests.

### Changed

- Clear `$_COOKIE` and `$_SESSION` in addition to other superglobals when
  cleaning the global scope between tests.
- Added `Deprecation` attribute to some already-deprecated methods in the
  framework to better indicate their deprecation status.

### Fixed

- Fixed issue where `Mantle\Types\Validator` is used within `mantle-framework/support` but `mantle-framework/types` is not a dependency.

## v1.12.4

### Fixed

- Fixed issue with unserialization of cached HTTP client requests causing errors
  due to uninitialized properties (again).

## v1.12.3

### Fixed

- Fixed issue with unserialization of cached HTTP client requests causing errors
  due to uninitialized properties.

## v1.12.2

### Fixed

- Fixed issue with the `url` property in `Mantle\Http_Client\Response` not being initialized properly.

## v1.12.1

### Changed

- Remove some unnecessary data from the serialized HTTP response to reduce
  the size when caching.

## v1.12.0

### Added

- Added `mixed_query_var()` helper to retrieve a query variable as mixed data type.
- Added `Exit_Simulation_Exception` exception to simulate `exit` calls during testing.
- Added `terminate_request()` helper to be used instead of `exit()` for safer
  termination during testing.
- Added `send_json_response()` helper to send a JSON response and terminate the
  request safely.
- Added `mixed_json()` method to `Mantle\Http_Client\Response` to parse the body
  as JSON and return a mixed data helper.
- Added `with_base_url()` method to the HTTP client.
- Added closure support for the cache TTL in the HTTP client.

### Changed

- Throws an exception in the cached HTTP client if the cache stale TTL is greater
  than the cache expiration TTL.

## v1.11.1

### Fixed

- Ensure that `wp_scripts()` and `wp_styles()` globals are properly set before cloning them.

## v1.11.0

### Added

- Added an `options` callback to the `feed()` method of the HTTP client response
  to allow for customizing the SimplePie feed parser.

### Changed

- Multiple properties in `Makes_Http_Requests` are now private to prevent
  unintended side effects from tests that modify these properties directly.

### Fixed

- Disable rewrite for internal queue post type.

## v1.10.0

### Changed

- Backup the `wp_scripts` and `wp_styles` globals before any tests are run and
  restore it before each HTTP request to prevent side effects from tests that
  modify these globals.
- Backup and restore the state of Alley's `wp-asset-manager` plugin if it is
  present during testing to prevent side effects from tests that modify the
  asset manager state.
- Mark more hooks as not being run before each test run to provide a cleaner
  environment for tests. Filters and actions that are not run include:

    - `parse_query`
    - `parse_request`
    - `posts_selection`
    - `pre_get_posts`
    - `rest_api_init`
    - `send_headers`
    - `template_redirect`
    - `wp_enqueue_scripts`
    - `wp_footer`
    - `wp_head`
    - `wp_print_scripts`
    - `wp_print_styles`
    - `wp`

### Fixed

- Fixed issue with `feed()` method in `Mantle\Http_Client\Response` to account for WordPress 6.5 - 6.6;

## v1.9.5

### Added

- Added flexible caching to the HTTP client.
- Added `is_html()` and `html()` to `Mantle\Http_Client\Response` to check if the
  response is HTML and to return an `HTML` instance for making assertions
  against the HTML content.
- Added `feed()` method to `Mantle\Http_Client\Response` to parse the body
  as a feed using SimplePie.

## v1.9.4

### Added

- Added schema support to `register_meta_from_file()` to validate meta
  definitions against a JSON schema.

### Changed

- Added more strict types to the framework.

### Fixed

- Fix issue with a callable string being passed to the expectation container not
  being handled properly.

## v1.9.3

### Added

- Added array support to the `with_byline_manager_authors()` and
  `with_cap_authors()` methods on post factories.
- Added `assertJsonPathEmpty()`, `assertJsonPathNotEmpty()`,
  `assertJsonPathContains()`, `assertJsonPathNotContains()`, and
  `assertJsonPathCallback()` methods to the test response class.
- Added `dump_backtrace()`/`dd_backtrace()` methods.

### Changed

- Changed the `theme()` method of the installation manager to set the
  `WP_DEFAULT_THEME` environment variable to ensure that the theme is properly
  set during installation.
- Throw an exception if the user attempts to make a testing request to a path
  that is not supported by the testing framework (e.g. `/wp-login.php`,
  `/wp-admin/*`, etc.).

### Fixed

- Fixed issue with empty JSON not being parsed properly with `Assertable_Json_String`.

## v1.9.2

### Added

- Added `Single_Site_Test` trait to skip tests if not in single site mode.

### Changed

- Limit length of site title to 20 characters in blog factory.
- When using the `Refresh_Database` trait, all blogs will be deleted in the
  `tearDownAfterClass()` route.
- Align the `flush_cache()` method in testing to match core's behavior.

### Fixed

- Ensure that the faker instance used in factories and tests has unique enabled
  by default to prevent duplicate values when generating data.

## v1.9.1

### Added

- Added `with_snapshot()` to `Mantle\Testing\Mock_Http_Response` to allow for
  mocking of a HTTP request from a stored snapshot.
- Added a `memo()` helper to memoize the result of a closure based on its
  dependencies and context.

### Changed

- Adjusted the bootstrap of parallel unit testing.

## v1.9.0

### Added

- Added support for casting database attributes as enums.
- Added `subdomain()` method to the blog factory.
- Added `create_many_and_get()` method to factories.

### Changed

- Adjusted the scheduled event system to use a recurring scheduled event instead of a single event.
- Adjusted `Mantle\Http_Client\Request` to return `mixed` for the `body()` method.
- Dump query conditionals with `dump()` on a HTTP test.

### Fixed

- Clear the `the_post` hook after each request to prevent side effects.
- Fixed issue with `uri()` helper needing `null` passed to use the current URI.
- Fixed issue with HTTPS requests appending `:80` to the host with the `Uri` class.

## v1.8.8

### Fixed

- Ensure that all autoloaded PHP files are properly checked for existence before being included.

## v1.8.7

### Changed

- Adjusted the format of pooled HTTP requests to use `Pooled_Pending_Request`
  class methods which support direct chaining of methods like `put()`, `post()`,
  etc.
- Passing a database factory as model meta will now automatically create the
  model instance and set the model's ID as the meta value.

### Fixed

- Fixed an issue where `Mantle\Http_Client\http_client()` would be declared twice.

## v1.8.6

### Fixed

- Fixed the order of attributes returned by
  `Mantle\Support\Reflector::get_attributes_for_class()` to maintain inheritance
  order (parent -> child).

## v1.8.5

### Added

- Added `Mantle\Support\Reflector::get_attributes_for_class()` method to
  retrieve attributes for a class (with parents), with support for filtering by
  attribute name and flags.
- Added `first_or_create()` method to all factories to allow for creating a model if it doesn't exist.

### Changed

- `Mantle\Testing\Concerns\Reads_Annotations::get_attributes_for_method()`
  method will now return attributes for the passed class as well as any parent
  classes. You can disable this by passing `false` for the `$inherit` parameter.

## v1.8.4

### Changed

- Changed the cache key and TTL parameter names in the View class to be more concise (`$key` and `$ttl`).
- Add `post_mime_type` to the attachment factory definition to ensure that
  attachments are created with a valid MIME type.

### Fixed

- Suppress errors during blog/site creation to prevent errors when creating temporary tables.

## v1.8.3

### Fixed

- Fix the parsing of `argv` when handling the `wp-cli` command.
- Adjusted the way that `nunomaduro/collision` is loaded in PHPUnit.

## v1.8.2

No changes, just a re-release to fix a bad tag.

## v1.8.1

No changes, just a re-release to fix a bad tag.

## v1.8.0

### Added

- Adds a `PreserveObjectCache` attribute to prevent the object cache from being
  cleared during unit test HTTP requests.
- Added `Database_Table_Model` class to allow for creating models that
  represent database tables without a post type or taxonomy.
- Added `assertDatabaseHas()` and `assertDatabaseDoesNotHave()` methods to the
  to allow for asserting that a database table has or does not have a specific
  row.
- Added `Mantle\Support\Uri` class and `Mantle\Support\Helpers\uri()` helper to
  create and manipulate URIs. Supports manipulating the current query or
  modifying an arbitrary URI.

### Changed

- Refactored the routing registrar class to be more flexible. Ensure that REST
  API routes are treated the same as web routes.
- Adjusted the template wrapper middleware to use block templates instead of
  `get_header()`/`get_footer()` calls.
- Added callback support to the `assertContent()` method to allow for
  more complex assertions on the content of a response.

### Fixed

- The param for `Post_Type_Arguments::template()` has been fixed to match the argument shape from core.

## v1.7.2

### Fixed

- Bumped `league/commonmark` to fix a XSS vulnerability.

## v1.7.1

### Fixed

- Ensure that an early redirect in `parse_query` prevents the template from being
  loaded.
- Fixed an issue with the `wp_scripts`/`wp_styles`.

## v1.7.0

### Added

- Added `Blade` facade with `Blade::render_string()` method to render a string
  using the Blade templating engine.
- Added `assertBlockExists()` and `assertBlockMissing()` to the response assertions.
- Added `$count` param to `assertPostExists()`.
- Added dynamic sentence length support to `paragraph()` and `paragraphs()` on
  the Faker block provider.
- Added `Environment` attribute to allow environment-specific code to run during tests.
- Added support for user agent setting in tests via the `#[UserAgent]` attribute.
- Added `slash()` helper to factories to automatically slash content before storing.
- Added `Mantle\Support\Registration\Post_Type_Arguments` and
  `Mantle\Support\Registration\Taxonomy_Arguments` classes to allow for
  registering post types/taxonomies with custom arguments fluently.
- Add wildcard event listener support to events.
- Add support for more log drivers and channels.
- Add `environment_mixed()` helper to return a `Mixed_Data` instance for an
  environment variable.

### Changed

- Various types added to the framework to support increasing PHPStan to level 6.
- Remove the `WP_ENVIRONMENT_TYPE` environmental variable on tear down.
- When using the `Hookable` trait, an incorrect usage notice will be fired (or a
  runtime exception if on a local environment) if a method attempts to be
  used as a hook callback that is not public.
- `Interacts_With_Data::bool()` was changed to use `wp_validate_boolean()` to
  determine the boolean value of a value.
- Models' `new_factory()` method return type has changed to
  `Mantle\Database\Factory\Factory|string|null` with the ability to return a
  class string of a factory to use.
- The Console Kernel will attempt to load the commands within `app/console`
  directory and from `routes/console.php` if it exists without needing to define
  a `commands()` method in your application's console kernel.
- Change the priority of the `terminate` callback for the application's kernel
  to `PHP_INT_MAX` to prevent interfering with Query Monitor which outputs data
  at `shutdown` priority 9.

### Fixed

- Ensure that multiple HTTP request calls properly load the
  header/footer/sidebar template. Previously only the first request would load
  the header/footer/sidebar templates and the response returned was only the
  template content.
- Changed the `$_SERVER` variables set for HTTP headers when testing to set it
  as the string value rather than an array of strings. Previously a `X-Example`
  header with a value of `test` would become `$_SERVER['HTTP_X_EXAMPLE'] = ['test']` rather
  than `$_SERVER['HTTP_X_EXAMPLE'] = 'test'`.
- `wp_redirect` calls during `parse_query` can now be properly tested.

## v1.6.0

### Added

- Added a `list()`, `ordered_list()`, `reusable()`, and `button()` methods to the
  block factory to generate the corresponding blocks.
- Add support for PHPUnit 12. Note: PHPUnit 12 drops all support for docblock
  annotations. To easily upgrade your project to use attributes, try
  [Rector](https://getrector.com/documentation).

### Changed

- When using the `Hookable` trait, any `action__{method}`/`on_{method}` will be
  ignored when the method uses an `Action`/`Filter` attribute. To allow for
  legacy behavior, the
  `Mantle\Support\Attributes\Hookable\Allow_Legacy_Duplicate_Registration`
  attribute can be used on the class to allow for duplicate registration of the
  methods.
- Additional typings added to internal framework class methods, parameters, and return types.

## v1.5.8

### Added

- Added an `HTML` class to help with HTML querying, assertions, and manipulation.
- Added `factory()` method to database seeder.

### Changed

- Renamed the base test cases for `mantle-framework/testing` and
  `mantle-framework/testkit` to `TestCase` (previously
  was `Test_Case`). A shim is provided for backward compatibility. The old
  class names are not yet deprecated.

## v1.5.7

### Changed

- Updated `block_factory()->block()` to require `null` to be passed as `$content`
  if no content is desired. This prevents the block factory from generating an
  empty block when `$content` is just an empty string.

## v1.5.6

### Added

- Added a `mixed()` helper function to return a `Interacts_With_Data` instance
  for a mixed value that isn't associated with meta or an option.

### Fixed

- Prevent the site's default category from being added to a post when using the
  `with_terms()` method on a post factory if a category is being set.
- Fixed an issue where the output would not pass back to the console when
  calling a command with `Console::call()`.

## v1.5.5 - 2025-03-12

No changes, just a re-release to fix a bad tag.

## v1.5.4 - 2025-03-12

### Added

- Added a unit testing factory for Byline Manager profiles and Co-Authors-Plus guest authors.
- Added a `Option` and `Object_Metadata` support classes as well as `option()`, `post_meta()`, `term_meta()`, `user_meta()`, and `comment_meta()` helpers to retrieve options and object metadata in a type-safe manner.
- Added a `Option` support class and `option()` helper to retrieve options in a type-safe manner.
- Added `fail()` method to commands to allow for a command to fail with a message.
- Added `with_debug()` and `with_multisite()` methods to the installation manager.

### Changed

- Passing a `\Stringable` as a model attribute will now be cast to a string before being set on the model.

### Fixed

- Fix the `Post::for()`/`Term::for()` methods to properly set the post
  type/taxonomy for the model when creating a new instance. Previously, the
  model would always be created with the default post type/taxonomy.
- Fixed command testing to proper handle failed commands.

## v1.5.3 - 2025-03-04

### Changed

- Change `str()` helper to only accept a string and always return a Stringable object.
- Allow multiple
  `Ignore_Deprecation`/`Ignore_Incorrect_Usage`/`Expected_Deprecation`/`Expected_Incorrect_Usage`
  attributes on a test method/class.

## v1.5.2 - 2025-02-06

### Fixed

- Fixed bad configuration file calling `env()` vs `environment()`.

## v1.5.1 - 2025-02-06

### Changed

- Dropped `nunomaduro/collision` from the main
  `alleyinteractive/mantle-framework` package in favor of making the package a
  dependency on `alleyinteractive/mantle`. It still remains a dependency of
  `mantle-framework/testkit`.

## v1.5.0 - 2025-02-06

### Changed

- Dropped `illuminate/view` from the `alleyinteractive/mantle-framework`
  package. There is a conflict between the dependent package
  `illuminate/support` and `spatie/once`. `alleyinteractive/mantle` will be
  updated to require `illuminate/view` directly.
- Upgraded `mantle-framework/testkit` to support `nunomaduro/collision` v8 (which requires PHP 8.2 and PHPUnit 10+).
- Drop support for `symfony/console` v6.2. All Symfony components are now at v7.0.

## v1.4.5 - 2025-02-03

### Fixed

- Fixed issue setting the domain during installation.

## v1.4.4 - 2025-02-03

### Fixed

- Ensure that when setting the home URL for testing with `Installation_Manager::with_url()` also sets the test domain.
- When setting a HTTPS home URL for testing, ensure that the site is installed using HTTPS.

## v1.4.3 - 2025-01-31

### Fixed

- Fixed issue when making HTTP requests in tests using partial URL paths.

## v1.4.2 - 2025-01-28

### Fixed

- Fix path to load the vip-config.php file during testing.

## v1.4.1 - 2025-01-21

### Changed

- Load `vip-config.php` during testing using the `WP_CONTENT_DIR` constant.
- Use the testing directory (`WP_TESTS_INSTALL_PATH`) for `ABSPATH` if not set.

## v1.4.0 - 2025-01-20

📢 Minimum PHP version is now 8.2. The framework supports 8.2 - 8.4.

### Added

- ✨ Experimental feature ✨: Use the home URL as the base URL for testing rather
  than `WP_TESTS_DOMAIN`. This can be enabled by calling the
  `with_experimental_testing_url_host()` method of the installation manager or
  by setting the `MANTLE_EXPERIMENTAL_TESTING_USE_HOME_URL_HOST` environment
  variable.

  Once enabled, the home URL will be used as the base URL for testing rather
  the hard-coded `WP_TESTS_DOMAIN`. It will also infer the HTTPS status from
  the home URL.
- Added `with_option()`/`with_home_url()`/`with_site_url()` methods to the installation manager.
- Add a `without_local_object_cache()` method to prevent the `object-cache.php` drop-in from being loaded locally.
- Added a better `dump()` method to the response object when testing HTTP
  requests that will dump the request/response to the console.

### Changed

- Removed support for PHP 8.1. The minimum PHP version is now 8.2.
- For projects that require PHPUnit 9, the `phpunit/phpunit` version is now set to `^9.6.22`.
- Upgraded to Symfony 7.0 packages.
- Disable `spatie/once`'s cache if found during unit testing.
- Ensure that the `QUERY_STRING` server variable is set when testing HTTP
  requests.

### Fixed

- Ensure that built-in taxonomies properly register their rewrite rules during testing.

## v1.3.3 - 2025-01-10

### Added

- Added `Mantle\Support\Helpers\capture` helper to capture output from a callback using output buffering.

### Changed

- Updated the `Mantle\Support\Helpers\defer` helper to be able to used outside
  of the Mantle Framework via the `shutdown` hook.

### Fixed

- Allow `Filter`/`Action` attributes to be used multiple times on the same method.

## v1.3.2 - 2024-12-17

- Allow stray requests to be ignored and pass through when stray requests are being prevented.

## v1.3.1 - 2024-12-13

### Fixed

- Fixed issue where output buffers were left open when an exception occurred during setup.

## v1.3.0 - 2024-12-02

### Added

- Define a `thumbnail` relationship on the post model that when defined will return an attachment model.
- Added count support to `assertSee()` for responses and `assertContains()` for HTML string assertions.
- Added `assertContains()` to response assertions.

### Changed

- Post factories that are passed a term slug to `with_terms()` will create the
  term if it doesn't exist by default. This can be disabled by calling the
  `create_terms()` method on the factory or replacing the with terms method call
  with `with_terms_only_existing()`.

### Fixed

- Attachment factories now properly use the `Attachment_Factory` class.
- Ensure that the `delete()` method of the HTTP Client doesn't set a body by default.
- Ensure that `with_terms()` can support an array of term slugs when passed with a
  taxonomy index.
- Ensure that framework configuration respects the application configuration.
- Ensure that collections can properly implode `Stringable` objects.

## v1.2.0 - 2024-09-23

### Added

- Add support for dispatching jobs to the queue after the current response has
  been sent.
- Allow the block factory to override text when generating blocks.
- Added new `defer()` helper.
- Added `Cache::flexible()` method to add SWR support to the cache.
- Added support for parallel unit testing with `brianium/paratest` (in beta).
- Added dynamic creation of post type/taxonomy factories.
- Added `Reset_Server` trait to reset the server between tests.
- Add `with_https()` to control if the request being tested is over HTTPS.
- Add `andReturnBoolean()` and `andReturn( fn ( $value ) => ... )` support to
  action/filter expectations
- Add cached HTTP response support using the `cache()` method.

### Changed

- **Breaking:** Http Client pools should now be built using `->method()` and `->url()` instead.
- Dropped support for Redis as a cache backend in favor of the default object
  cache drop-in.
- Allow returning falsey from `Collection::map_to_dictionary()`.

## v1.1.3 - 2024-08-14

### Added

- Added a `with_image()` helper to mocked HTTP responses.
- Added a `is_blob()` and `is_file()` helper to `Mantle\Http_Client\Response`.
- Added `with_real_thumbnail()` method to post factory for creating posts with
  real underlying thumbnail files.

### Changed

- Added support for faking specific HTTP requests by method.
- Added helper for fluently building HTTP sequence responses.

### Fixed

- Fixed an issue with taxonomy registration not returning an array.

## v1.1.2 - 2024-06-20

### Fixed

- Fixed issue with the `mantle-framework/testkit` package depending on classes
  that do not exist for that package (introduced in v1.1.0).

## v1.1.1 - 2024-06-20

### Added

- Add a `with_json()` helper to the HTTP client to send JSON data in a request.

### Changed

- Added types to the HTTP client methods.

### Fixed

- Fix the order of the `vip-config.php` loading that was added during 1.0.

## v1.1.0

### Added

- Added a `classname`/`the_classname` helper to generate complex class names.
- Added support for installing the Redis `object-cache.php` drop-in during
  testing with `with_object_cache()`.
- Added support for PHPUnit 11.

### Changed

- Overhauled the bootloader to be more flexible and allow for more
  customization. Supports passing configuration, custom kernels, exception
  handlers, etc. via the bootloader when configuring the application.
- Ensure that framework configuration is properly merged into application
  configuration when booting the application. This allows for slimmer
  configuration files in the application. Service providers will always
  load without needing to be declared in the application configuration.
- Load the `wp-content/vip-config/vip-config.php` file if it exists during
  testing to integrate better with VIP Go projects.

### Fixed

- Fixed issue with command jobs not working properly.
- Ensure that unit tests fail when a project's installation script fails.
- Fix anonymous queue jobs from WP-CLI failing to run.
- Fixed issue with HTTP Client not returning the proper headers.

## v1.0.7 - 2024-04-29

### Added

- Added a `block_factory()` helper to generate blocks in tests.

### Changed

- Changed `Hookable` to accept all arguments passed to the `add_action()` and
  `add_filter()` functions.

### Fixed

- Prevent sending mail during the install `wp_install()` call in unit tests by
  mocking the `$phpmailer` global earlier.
- Allow anonymous models to define events via `Model::created()` methods.
- Fixed the Collision printer with PHPUnit 10.

## v1.0.6 - 2024-04-19

### Fixed

- Properly disabling VIP's alloptions protections during unit testing
  (previously applied in v1.0.5).

## v1.0.5 - 2024-04-18

### Changed

- Disable VIP's `pre_wp_load_alloptions_protections` protection during unit testing.

## v1.0.4 - 2024-04-17

### Added

- Define the `WP_RUN_CORE_TESTS` constant during unit tests.

### Fixed

- Ensure that dumping the content dumps non-json content,

## v1.0.3 - 2024-04-15

### Fixed

- Proper unset server headers when testing.

## v1.0.2 - 2024-04-15

### Added

- Added `html_string()` helper to make assertions against a HTML string easier in testing.
- Added new assertion methods to test against elements.

### Fixed

- Fixed incorrect status code when testing.
- Properly tear down the `$wp_the_query` global.

## v1.0.1 - 2024-04-09

### Fixed

- Changed the timing of the `set_up` method being called in tests to be after
  the database transaction is started.
- Allow other use of the `pre_http_request` filter when preventing external
  requests during testing.
- Fixed an issue with the streamed HTTP response not being converted to a
  `WP_Error` when needed.

## v1.0.0 - 2024-04-04

### Added

- Added support for PHP 8.3.
- Add support for querying against against enum values in the database.
- PHPUnit 10 support added and `nunomaduro/collision` depend on to v6-7. See
  [PHPUnit 10 Migration](#phpunit-10-migration) for more information.
- Adds database-specific collections with storage of the `found_rows` value.
- Added testing against `wp_mail()` calls.
- Added assertions for elements by query selector (`assertElementExistsByQuerySelector()` and `assertElementMissingByQuerySelector()`).
- Added `Hookable` support trait.
- Added support for authentication via an attribute on a test case/method.
- Added new `map()` method to the query builder.

### Changed

- Database queries against models now return an instance of
  `Mantle\Database\Query\Collection` which includes the `found_rows` value.
- Overhauled queue performance and added admin interface.
- Tests that make requests using `$this->get()` and other HTTP methods will now
  use a fluent pending request class `Mantle\Testing\Pending_Testable_Request`
  to allow for more complex request building.
- Upgraded Symfony components to 6.2.
- Allow meta to be set as an array on a model.

### Removed

- Removed support for PHP 8.0. The minimum PHP version is now 8.1.

### PHPUnit 10 Migration

When upgrading to Mantle v1 projects will receive `phpunit/phpunit` v10 and
`nunomaduro/collision` v7. PHPUnit 10 requires PSR-4 file structure for tests
(`tests/Feature/MyExampleTest.php` vs `tests/feature/test-my-example.php`). If
you have tests written in the old style, you will need to migrate them to PSR-4.
If you wish to continue using PHPUnit 9, you will need to downgrade to PHPUnit
9/Collision 6. To do so, run the following command:

    composer require --dev phpunit/phpunit:^9 nunomaduro/collision:^6 -W

To upgrade an existing test suite to PHPUnit 10 and PSR-4 standards, consider
using a [helper tool](https://github.com/alleyinteractive/wp-to-psr-4/). You
will also need to adjust your `phpunit.xml` file:

```diff
<phpunit
  bootstrap="tests/bootstrap.php"
  backupGlobals="false"
  colors="true"
  convertErrorsToExceptions="true"
  convertNoticesToExceptions="true"
  convertWarningsToExceptions="true"
-  printerClass="NunoMaduro\Collision\Adapters\Phpunit\Printer"
>
  <testsuites>
    <testsuite name="general">
-      <directory prefix="test-" suffix=".php">tests</directory>
+      <directory suffix="Test.php">tests</directory>
    </testsuite>
  </testsuites>
</phpunit>
```

If you plan on using PHPUnit 10 and previously declared the `phpunit/phpunit`
version in your `composer.json` file, now would be a good time to remove it and
allow Mantle to manage that.

## v0.12.12 - 2024-01-08

### Added

- Adding support back for `alleyinteractive/wp-filter-side-effects` 1.0.

## v0.12.11 - 2023-12-18

### Fixed

- Allow Windows drive paths.

## v0.12.10 - 2023-11-27

### Changed

- Removed PHPUnit 10 support to prevent a breaking change. Moved to 1.x.

## v0.12.9 - 2023-11-21

### Changed

- Added PHPUnit 10 support.

## v0.12.8 - 2023-11-14

### Added

- Adding block assertions to strings.
- Allow partial matching of HTML content by xpath selectors.
- Add a shutdown handler to the installation script to prevent silent fatals.

### Fixed

- Ensure factories can be used with data providers.

## v0.12.7 - 2023-10-02

### Added

- Adding date query builder for posts.
- Adds a trait to easily silence remote requests during testing.

### Changed

- Improve the messaging of assertions when testing.

### Fixed

- Ensure that attribute and action methods are deduplicated in service providers.

## v0.12.6 - 2023-09-06

### Fixed

- Fix issue with custom post types/taxonomies and factories not resuming the
  correct post type/taxonomy after creation.

## v0.12.5 - 2023-09-01

### Fixed

- Improved the performance of the `with_image()` method on attachment factories.

## v0.12.4 - 2023-08-24

### Added

- Added `with_active_plugins()` method to the installation manager to set the active plugins after installation.
- Added the `install_plugin()` method to the installation manager to install a
  plugin from WordPress.org or a remote URL.

### Fixed

- Fixed an issue where the console kernel was not booting unless running `wp mantle` directly.

## v0.12.3 - 2023-08-21

### Added

- Add better support for a query modifier on a relationship.
- Add `whereRaw()` for querying against raw attributes in a SQL query.

### Fixed

- Fixed an issue when saving multiple models.

## v0.12.2 / v0.12.1

No changes, just a re-release to fix a bad tag.

## v0.12.0 - 2023-08-17

### Added

- Introduce a flexible Application Bootloader.
- Allow dynamic instance of a model to be created without defining the model class.
- Add facade docblocks and phpdoc block generation script.
- Stringable and updated Str class.
- Vendor Publishable Assets.
- Add first_or_new/first_or_create/update_or_create methods.
- New assertion helpers.
- Adding PHP 8.2 support.
- Allow JSON to be POST-ed to requests when testing.
- Adding chunk()/chunk_by_id()/each()/each_by_id() methods to the query builder, fixing order by aliases.
- Add dump/dumpSql/dd/ddSql to the query builder.
- Add testing for prefer-lowest.
- Add snapshot testing.

### Fixed

- Fix an error when typehinting and using request variables.
- Fix generator namespaces.
- Fix http-client content_type method by @nlemoine.
- Ensure that REST API headers are persisted when testing.

### Changed

- Remove Guzzle HTTP and move to WordPress Http Client.
- Refresh application routing and add tests.
- Improve the handling of various arguments to with_terms().
- Refactor Factories for simplicity and to combine with testing factories.
- Updating factory generators/stubs.
- Requiring `symfony/console`, upgrading to `psr/log` 3.0.
- Ensure that faker can always generate Gutenberg blocks.


## v0.11.3 - 2023-07-21

- Allow the default database configuration to be customized via environment
  variables: `WP_DB_NAME`, `WP_DB_USER`, `WP_DB_PASSWORD`, `WP_DB_HOST`.

## v0.11.2 - 2023-07-21

- Add back-support for WordPress 6.0 when testing.

## v0.11.1 - 2023-05-31

- Add support for using SQLite in tests (opt-in).

## v0.11.0 - 2023-05-30

### Added

- Add support for rsync-ing mu-plugins and adding object-cache.php during testing.

### Changes

- Assorted fixes from/to support PHPStan (we're now at level 5 with plans to increase).

## v0.10.8 - 2023-04-14

### Fixes

- Remove any reference to `LazyCollection`.

### Added

- Add a `with_image()` helper to create an attachment with a real image.

### Fixes

- Remove duplicate `rsync_exclusions` keys in `Rsync_Installation`.
- Handle some edge cases when running wp-cli on VIP

## v0.10.7 - 2023-04-04

- Fixing issue with core test case shim.

## v0.10.6 - 2023-03-31

### Changed

- Set better defaults for registering meta.
- Improving rsyncing and phpunit path detection during unit tests.
- Introduce a WP_UnitTestCase class and a core shim to the testing framework.
- Improve reporting of stray HTTP requests during unit tests.
- Allow json to be dumped from the testing response.

### Fixed

- Make `wp_insert_post` return `WP_Error`.
- Fix an error with the trace not passing through.
- Fix `get_facade_accessor` signature.

## v0.10.5 - 2023-02-22

### Fixed

- Fix a fatal error when the build directory doesn't exist.

## v0.10.4 - 2023-02-22

### Changed

- Remove Laravel Mix support. Switch to asset loader that aligns with shared company configuration.

## v0.10.3 - 2023-02-17

### Fixed

- Ensure --url doesn't throw an error on bin/mantle

## v0.10.2 - 2023-02-15

- Fix issue with custom namespace in application.

## v0.10.1 - 2023-01-10

- Upgrading to `voku/portable-ascii` v2 to fix conflicted version with `illuminate/support`.

## v0.10.0 - 2023-01-06

- Improvements to database factories: adds `with_meta()` to all supported types, adds `with_posts()` to term factory.
- Upgrading to Symfony 6 and Illuminate/View 9
- Allow `Mantle\Testing\Mock_Http_Response` to be converted to `Mantle\Http_Client\Response`
- Support streamed HTTP responses in the client and fake.
- Add `maybe_rsync_content` during testing.
- Add `--delete` when rsyncing content during testing.
- Work to make Mantle a bit more isolated.

## v0.9.1 - 2022-11-22

- Fix for testing installation.

## v0.9.0 - 2022-11-16

- Allow more flexible control over incorrect usage and deprecations
- Add support for rsync-ing a codebase from within the testing suite
- Fixes for WordPress 6.1
- Adding support for testing commands
- Add support for an isolated console mode
- Use the existing WP_CORE_DIR if one exists
- Display trace for incorrect usage/deprecation notices
- Authentication assertions and tests

## v0.8.0 - 2022-10-25

- **Fix:*- Set default to string incase of missing location.
- Adding assertions for element missing/existing.
- Middleware for testing factories.

## v0.7.0 - 2022-10-06

- Asset assertions and improvements.
- Support for mix pulling in dependencies.
- Cast the item to an array inside of only_children.
- Adding keywords to trigger --dev.
- Separate requires based on what they include.
- Compatibility layer for Refresh_Database and Installs_WordPress.

## v0.6.1 - 2022-09-20

- Adding alleyinteractive/wp-filter-side-effects to mantle-framework/database

## v0.6.0 - 2022-09-16

- Ensure tests have a permalink structure by default.
- Adding only_children() method to collections.
- Update to `alleyinteractive/composer-wordpress-autoloader` v1.0.0.
- Overhaul queue system, add support for closures to be dispatched to the queue asynchronously.
- Remove Caper package in favor of https://github.com/alleyinteractive/wp-caper.

## v0.5.4 - 2022-08-04

- Fixing issue with testing library

## v0.5.2 - 2022-08-03

- Fixing issue with Http Client.

## v0.5.1 - 2022-08-01

- Fixing issue with testing installation callback.

## v0.5.0 - 2022-07-29

- Prevent external requests during unit testing in https://github.com/alleyinteractive/mantle-framework/pull/293
- Adding macroable to responses in https://github.com/alleyinteractive/mantle-framework/pull/292
- Bump actions/cache from 3.0.4 to 3.0.5 by @dependabot in https://github.com/alleyinteractive/mantle-framework/pull/294
- Bumping asset manager in https://github.com/alleyinteractive/mantle-framework/pull/295
- Update testkit to include URL Generator in https://github.com/alleyinteractive/mantle-framework/pull/296
- Add request before/after callbacks in https://github.com/alleyinteractive/mantle-framework/pull/298
- Cleaning up the flag/argument, simplify to flag/argument/option in https://github.com/alleyinteractive/mantle-framework/pull/297
- Including mantle-framework/http-client with testing in https://github.com/alleyinteractive/mantle-framework/pull/299
- Fix Asset_Manager bug on asset() by @anubisthejackle in https://github.com/alleyinteractive/mantle-framework/pull/300
- Adding an Installation_Manager to facilitate installation in https://github.com/alleyinteractive/mantle-framework/pull/302
- Adding Conditionable Method Chaining in https://github.com/alleyinteractive/mantle-framework/pull/304
- Adding support for Mock_Http_Sequence inside an array in https://github.com/alleyinteractive/mantle-framework/pull/303
- Adding Concurrent Http Client Request Support in https://github.com/alleyinteractive/mantle-framework/pull/301
- Bumping composer autoloader to v0.6 in https://github.com/alleyinteractive/mantle-framework/pull/306

## v0.4.0 - 2022-06-28

Fixing a miss-tagged version.

## 0.3.0 - 2022-06-27

### Added

- Allow testing framework factory to return models pull/276
- Define Post Model Terms Fluently
- Add is_json/headline to Str
- Adding a With_Faker trait
- Adding Assert JSON Structure

### Fixed

- Make all headers lowercase for easier comparison when testing

## 0.2.0 - 2022-05-25

### Added

- Create new Testkit cases: Integration and Unit Test by @anubisthejackle in https://github.com/alleyinteractive/mantle-framework/pull/269
- Adding create_ordered_set helper in https://github.com/alleyinteractive/mantle-framework/pull/271
- Allow control over the temporary URL expiration in https://github.com/alleyinteractive/mantle-framework/pull/272
- Allow attributes to register hooks in https://github.com/alleyinteractive/mantle-framework/pull/273
- Registering listeners with attributes in https://github.com/alleyinteractive/mantle-framework/pull/275

### Fixed

- Fix Faker deprecation warnings about accessing methods as parameters by @anubisthejackle in https://github.com/alleyinteractive/mantle-framework/pull/270
- Ensure WP_MULTISITE can be passed properly in https://github.com/alleyinteractive/mantle-framework/pull/274

## [0.1.0](https://github.com/alleyinteractive/mantle-framework/releases/tag/v0.1.0) - 2022-04-19

Initial release of the Mantle Framework 🎉
