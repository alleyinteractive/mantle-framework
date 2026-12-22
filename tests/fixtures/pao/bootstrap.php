<?php
/**
 * Bootstrap for the suite that PaoOutputTest runs.
 *
 * @package Mantle
 */

require_once __DIR__ . '/../../../vendor/autoload.php';

\Mantle\Testing\manager()
	->without_local_object_cache()
	->install();
