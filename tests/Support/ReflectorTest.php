<?php
namespace Mantle\Tests\Support;

use Attribute;
use Mantle\Support\Reflector;
use Mantle\Testing\Attributes\Expected_Deprecation;
use Mantle\Testing\FrameworkTestCase;

class ReflectorTest extends FrameworkTestCase {
	protected function setUp(): void {
		parent::setUp();

		Reflector::flush_attribute_cache();
		ExampleCountingAttribute::$instances = 0;
	}

	public function test_it_can_read_a_class_attribute(): void {
		$attributes = Reflector::get_attributes_for_method(
			ExampleClass::class,
			'example_base_method'
		);

		$this->assertCount( 1, $attributes );
		$this->assertSame( ExampleAttribute::class, $attributes[0]->getName() );
	}

	public function test_it_can_read_a_child_class_attribute(): void {
		$attributes = Reflector::get_attributes_for_method(
			ExampleChildClass::class,
			'example_base_method'
		);

		$this->assertCount( 1, $attributes );
		$this->assertSame( ExampleAttribute::class, $attributes[0]->getName() );
	}

	public function test_class_attribute_returns_an_instance(): void {
		$attribute = Reflector::class_attribute( ExampleConfiguredClass::class, ExampleValueAttribute::class );

		$this->assertInstanceOf( ExampleValueAttribute::class, $attribute );
		$this->assertSame( 'parent', $attribute->value );
	}

	public function test_class_attribute_accepts_an_object(): void {
		$attribute = Reflector::class_attribute( new ExampleConfiguredClass(), ExampleValueAttribute::class );

		$this->assertSame( 'parent', $attribute?->value );
	}

	public function test_class_attribute_returns_null_when_missing(): void {
		$this->assertNull( Reflector::class_attribute( ExampleClassWithMethod::class, ExampleValueAttribute::class ) );
	}

	public function test_class_attribute_is_inherited_from_a_parent(): void {
		$attribute = Reflector::class_attribute( ExampleInheritingClass::class, ExampleValueAttribute::class );

		$this->assertSame( 'parent', $attribute?->value );
	}

	public function test_child_class_attribute_wins_over_parent(): void {
		$attribute = Reflector::class_attribute( ExampleOverridingClass::class, ExampleValueAttribute::class );

		$this->assertSame( 'child', $attribute?->value );
	}

	public function test_class_attribute_matches_subclasses_of_the_attribute(): void {
		$attribute = Reflector::class_attribute( ExampleSubclassedAttributeClass::class, ExampleValueAttribute::class );

		$this->assertInstanceOf( ExampleChildValueAttribute::class, $attribute );
		$this->assertSame( 'subclass', $attribute->value );
	}

	public function test_class_attributes_returns_all_instances_child_first(): void {
		$attributes = Reflector::class_attributes( ExampleRepeatableChildClass::class, ExampleRepeatableAttribute::class );

		$this->assertSame(
			[ 'child-one', 'child-two', 'parent' ],
			array_map( fn ( ExampleRepeatableAttribute $attribute ) => $attribute->value, $attributes ),
		);
	}

	public function test_class_attributes_returns_an_empty_array_when_missing(): void {
		$this->assertSame( [], Reflector::class_attributes( ExampleClass::class, ExampleRepeatableAttribute::class ) );
	}

	public function test_class_attributes_are_cached(): void {
		Reflector::class_attribute( ExampleCountingClass::class, ExampleCountingAttribute::class );
		Reflector::class_attribute( ExampleCountingClass::class, ExampleCountingAttribute::class );
		Reflector::class_attributes( new ExampleCountingClass(), ExampleCountingAttribute::class );

		$this->assertSame( 1, ExampleCountingAttribute::$instances );

		Reflector::flush_attribute_cache();
		Reflector::class_attribute( ExampleCountingClass::class, ExampleCountingAttribute::class );

		$this->assertSame( 2, ExampleCountingAttribute::$instances );
	}

	public function test_method_attribute_returns_an_instance(): void {
		$attribute = Reflector::method_attribute( ExampleMethodClass::class, 'configured', ExampleValueAttribute::class );

		$this->assertInstanceOf( ExampleValueAttribute::class, $attribute );
		$this->assertSame( 'method', $attribute->value );
	}

	public function test_method_attribute_returns_null_when_missing(): void {
		$this->assertNull( Reflector::method_attribute( ExampleMethodClass::class, 'plain', ExampleValueAttribute::class ) );
		$this->assertNull( Reflector::method_attribute( ExampleMethodClass::class, 'does_not_exist', ExampleValueAttribute::class ) );
	}

	public function test_method_attribute_reads_an_inherited_method(): void {
		$attribute = Reflector::method_attribute( ExampleMethodChildClass::class, 'configured', ExampleValueAttribute::class );

		$this->assertSame( 'method', $attribute?->value );
	}

	public function test_overriding_a_method_replaces_its_attributes(): void {
		$this->assertSame(
			'override',
			Reflector::method_attribute( ExampleMethodChildClass::class, 'overridden', ExampleValueAttribute::class )?->value,
		);
		$this->assertNull(
			Reflector::method_attribute( ExampleMethodChildClass::class, 'cleared', ExampleValueAttribute::class ),
		);
	}

	public function test_method_attributes_returns_all_instances_including_subclasses(): void {
		$attributes = Reflector::method_attributes( ExampleMethodClass::class, 'repeated', ExampleValueAttribute::class );

		$this->assertSame(
			[ 'one', 'two' ],
			array_map( fn ( ExampleValueAttribute $attribute ) => $attribute->value, $attributes ),
		);
		$this->assertInstanceOf( ExampleChildValueAttribute::class, $attributes[1] );
	}

	public function test_method_attributes_are_cached(): void {
		Reflector::method_attributes( ExampleCountingClass::class, 'counted', ExampleCountingAttribute::class );
		Reflector::method_attribute( new ExampleCountingClass(), 'counted', ExampleCountingAttribute::class );

		$this->assertSame( 1, ExampleCountingAttribute::$instances );
	}

	#[Expected_Deprecation( 'Mantle\Tests\Support\ExampleClass::$name' )]
	public function test_deprecated_for_attribute_fires_a_deprecation(): void {
		$fired = [];

		add_action(
			'deprecated_function_run',
			function ( string $function_name, string $replacement, string $version ) use ( &$fired ): void {
				$fired[] = [ $function_name, $replacement, $version ];
			},
			10,
			3,
		);

		Reflector::deprecated_for_attribute( new ExampleClass(), '$name', ExampleValueAttribute::class );

		$this->assertSame(
			[
				[
					'Mantle\Tests\Support\ExampleClass::$name',
					'the #[Mantle\Tests\Support\ExampleValueAttribute] attribute',
					'2.0.0',
				],
			],
			$fired,
		);
	}

	#[Expected_Deprecation( 'Mantle\Tests\Support\ExampleClass::get_name()' )]
	public function test_deprecated_for_attribute_accepts_a_version(): void {
		$version = null;

		add_action(
			'deprecated_function_run',
			function ( string $function_name, string $replacement, string $deprecated_in ) use ( &$version ): void {
				$version = $deprecated_in;
			},
			10,
			3,
		);

		Reflector::deprecated_for_attribute( ExampleClass::class, 'get_name()', ExampleValueAttribute::class, '2.1.0' );

		$this->assertSame( '2.1.0', $version );
	}
}

#[Attribute]
class ExampleAttribute {}

#[Attribute( Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE )]
class ExampleValueAttribute {
	public function __construct( public string $value ) {}
}

#[Attribute( Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE )]
class ExampleChildValueAttribute extends ExampleValueAttribute {}

#[Attribute( Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE )]
class ExampleRepeatableAttribute {
	public function __construct( public string $value ) {}
}

#[Attribute( Attribute::TARGET_CLASS | Attribute::TARGET_METHOD )]
class ExampleCountingAttribute {
	public static int $instances = 0;

	public function __construct() {
		static::$instances++;
	}
}

#[ExampleAttribute]
class ExampleClass {
	public function example_base_method(): void {}
}

class ExampleChildClass extends ExampleClass {}

class ExampleClassWithMethod {
	#[ExampleAttribute]
	public function example_method(): void {}
}

#[ExampleValueAttribute( 'parent' )]
class ExampleConfiguredClass {}

class ExampleInheritingClass extends ExampleConfiguredClass {}

#[ExampleValueAttribute( 'child' )]
class ExampleOverridingClass extends ExampleConfiguredClass {}

#[ExampleChildValueAttribute( 'subclass' )]
class ExampleSubclassedAttributeClass extends ExampleConfiguredClass {}

#[ExampleRepeatableAttribute( 'parent' )]
class ExampleRepeatableParentClass {}

#[ExampleRepeatableAttribute( 'child-one' )]
#[ExampleRepeatableAttribute( 'child-two' )]
class ExampleRepeatableChildClass extends ExampleRepeatableParentClass {}

#[ExampleCountingAttribute]
class ExampleCountingClass {
	#[ExampleCountingAttribute]
	public function counted(): void {}
}

class ExampleMethodClass {
	#[ExampleValueAttribute( 'method' )]
	public function configured(): void {}

	public function plain(): void {}

	#[ExampleValueAttribute( 'parent' )]
	public function overridden(): void {}

	#[ExampleValueAttribute( 'parent' )]
	public function cleared(): void {}

	#[ExampleValueAttribute( 'one' )]
	#[ExampleChildValueAttribute( 'two' )]
	public function repeated(): void {}
}

class ExampleMethodChildClass extends ExampleMethodClass {
	#[ExampleValueAttribute( 'override' )]
	public function overridden(): void {}

	public function cleared(): void {}
}
