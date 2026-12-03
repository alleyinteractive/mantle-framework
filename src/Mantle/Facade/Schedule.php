<?php
/**
 * View_Loader Facade class file.
 *
 * @package Mantle
 */

namespace Mantle\Facade;

use Mantle\Facade\Attributes\Facade_Accessor;

/**
 * Schedule Facade
 *
 * @method static \Mantle\Scheduling\Event call(callable $callback, array $arguments = [])
 * @method static \Mantle\Scheduling\Event command(string $command, array $arguments = [], array $assoc_args = [])
 * @method static \Mantle\Scheduling\Event job(string $job, array $arguments = [])
 *
 * @see \Mantle\Scheduling\Schedule
 */
#[Facade_Accessor( 'scheduler' )]
class Schedule extends Facade {}
