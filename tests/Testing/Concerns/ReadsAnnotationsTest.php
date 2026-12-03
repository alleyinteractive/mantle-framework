<?php

declare(strict_types=1);

namespace Mantle\Tests\Testing\Concerns;

use Attribute;
use Mantle\Testing\FrameworkTestCase;
use PHPUnit\Framework\Attributes\Group;

#[Testing_Marker( 'parent' )]
abstract class Reads_Annotations_Parent_TestCase extends FrameworkTestCase {}

#[Attribute( Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE )]
final readonly class Testing_Marker {
	public function __construct( public string $value ) {}
}

#[Attribute( Attribute::TARGET_CLASS | Attribute::TARGET_METHOD )]
final readonly class Unused_Testing_Marker {}

#[Group( 'testing' )]
#[Testing_Marker( 'class' )]
class ReadsAnnotationsTest extends Reads_Annotations_Parent_TestCase {
	#[Testing_Marker( 'method' )]
	public function test_reads_built_attributes_parent_first(): void {
		$attributes = $this->get_attributes_for_method( Testing_Marker::class );

		$this->assertContainsOnlyInstancesOf( Testing_Marker::class, $attributes );
		$this->assertSame(
			[ 'parent', 'class', 'method' ],
			array_map( static fn ( Testing_Marker $marker ): string => $marker->value, $attributes ),
		);
	}

	public function test_reads_class_attributes_without_a_method_attribute(): void {
		$this->assertSame(
			[ 'parent', 'class' ],
			array_map( static fn ( Testing_Marker $marker ): string => $marker->value, $this->get_attributes_for_method( Testing_Marker::class ) ),
		);
	}

	public function test_method_has_attribute(): void {
		$this->assertTrue( $this->method_has_attribute( Testing_Marker::class ) );
		$this->assertFalse( $this->method_has_attribute( Unused_Testing_Marker::class ) );
	}

	public function test_annotations_are_no_longer_read(): void {
		$this->assertFalse( method_exists( $this, 'get_annotations_for_method' ) );
	}
}
