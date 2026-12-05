<?php

declare(strict_types=1);

namespace Mantle\Tests\Testing\Concerns;

use Attribute;
use Mantle\Testing\FrameworkTestCase;
use PHPUnit\Framework\Attributes\Group;

#[TestingMarker( 'parent' )]
abstract class Reads_Annotations_Parent_TestCase extends FrameworkTestCase {}

#[Attribute( Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE )]
final readonly class TestingMarker {
	public function __construct( public string $value ) {}
}

#[Attribute( Attribute::TARGET_CLASS | Attribute::TARGET_METHOD )]
final readonly class UnusedTestingMarker {}

#[Group( 'testing' )]
#[TestingMarker( 'class' )]
class ReadsAnnotationsTest extends Reads_Annotations_Parent_TestCase {
	#[TestingMarker( 'method' )]
	public function test_reads_built_attributes_parent_first(): void {
		$attributes = $this->get_attributes_for_method( TestingMarker::class );

		$this->assertContainsOnlyInstancesOf( TestingMarker::class, $attributes );
		$this->assertSame(
			[ 'parent', 'class', 'method' ],
			array_map( static fn ( TestingMarker $marker ): string => $marker->value, $attributes ),
		);
	}

	public function test_reads_class_attributes_without_a_method_attribute(): void {
		$this->assertSame(
			[ 'parent', 'class' ],
			array_map( static fn ( TestingMarker $marker ): string => $marker->value, $this->get_attributes_for_method( TestingMarker::class ) ),
		);
	}

	public function test_method_has_attribute(): void {
		$this->assertTrue( $this->method_has_attribute( TestingMarker::class ) );
		$this->assertFalse( $this->method_has_attribute( UnusedTestingMarker::class ) );
	}

	public function test_annotations_are_no_longer_read(): void {
		$this->assertFalse( method_exists( $this, 'get_annotations_for_method' ) );
	}
}
