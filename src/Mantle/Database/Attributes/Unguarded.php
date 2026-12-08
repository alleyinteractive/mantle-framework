<?php
/**
 * Unguarded class file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Database\Attributes;

use Attribute;

/**
 * Allow every attribute of a model to be mass assigned.
 *
 * Applies to child models too, even those with their own Guarded attribute.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Unguarded {}
