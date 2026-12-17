<?php
/**
 * Monorepo Builder
 * For internal use only.
 *
 * phpcs:disable
 *
 * @package Mantle
 */

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symplify\ComposerJsonManipulator\ValueObject\ComposerJsonSection;
use Symplify\MonorepoBuilder\ValueObject\Option;

return static function ( ContainerConfigurator $container_config ): void {
	$parameters = $container_config->parameters();

	$parameters->set( Option::DEFAULT_BRANCH_NAME, 'main' );

	// Define the location of the packages.
	$parameters->set(
		Option::PACKAGE_DIRECTORIES,
		[
			__DIR__ . '/src/Mantle',
		],
	);

	// Ignore specific packages.
	$parameters->set(
		Option::PACKAGE_DIRECTORIES_EXCLUDES,
		[
			__DIR__ . '/src/Mantle/Framework',
		],
	);

	// Append specific items to the composer.json.
	$parameters->set(
		Option::DATA_TO_APPEND,
		[
			ComposerJsonSection::REQUIRE     => [
				'php' => '^8.3',
			],
			ComposerJsonSection::REQUIRE_DEV => [
				'alleyinteractive/alley-coding-standards' => '^2.0',
				'phpunit/phpunit'                         => '^10.5.62 || ^11.5.50 || ^12.5.22 || ^13.4.4',
			],
		],
	);
};
