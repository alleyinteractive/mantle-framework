<?php
/**
 * View_Loader Facade class file.
 *
 * @package Mantle
 */

namespace Mantle\Facade;

use Mantle\Facade\Attributes\Facade_Accessor;

/**
 * View_Loader Facade
 *
 * @method static \Mantle\Http\View\View_Finder add_extension(string $extension)
 * @method static string[] get_extensions()
 * @method static \Mantle\Http\View\View_Finder add_path(string $path, string $alias = null)
 * @method static \Mantle\Http\View\View_Finder remove_path(string $path)
 * @method static void set_default_paths()
 * @method static array<string> get_paths()
 * @method static \Mantle\Http\View\View_Finder clear_paths()
 * @method static string find(string $slug, string $name = null)
 * @method static bool has_hint_information(string $alias)
 *
 * @see \Mantle\Http\View\View_Finder
 */
#[Facade_Accessor( 'view.loader' )]
class View_Loader extends Facade {}
