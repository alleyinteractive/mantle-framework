<?php
/**
 * Config Facade class file.
 *
 * @package Mantle
 */

namespace Mantle\Facade;

use Mantle\Facade\Attributes\Facade_Accessor;

/**
 * Config Facade
 *
 * @method static bool has(string $key)
 * @method static mixed get(string $key, mixed $default = null)
 * @method static void set(array|string $key, mixed $value)
 * @method static array all()
 *
 * @see \Mantle\Config\Repository
 */
#[Facade_Accessor( 'config' )]
class Config extends Facade {}
