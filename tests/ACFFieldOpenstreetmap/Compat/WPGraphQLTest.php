<?php

namespace ACFFieldOpenstreetmap\Tests\Compat;

use PHPUnit\Framework\TestCase;
use ACFFieldOpenstreetmap\Compat\WPGraphQL;

/**
 * Test WPGraphQL compatibility
 */
class WPGraphQLTest extends TestCase {

	private $wpgraphql_compat;

	public function setUp(): void {
		parent::setUp();
		
		// Mock WordPress functions if not available
		if ( ! function_exists( 'sanitize_text_field' ) ) {
			function sanitize_text_field( $str ) {
				return trim( strip_tags( $str ) );
			}
		}
		
		if ( ! function_exists( '__' ) ) {
			function __( $text, $domain = 'default' ) {
				return $text;
			}
		}
	}

	/**
	 * Test data formatting for basic map data
	 */
	public function test_format_basic_map_data() {
		$wpgraphql_compat = $this->getMockWPGraphQL();
		
		$test_data = [
			'lat' => 48.8566,
			'lng' => 2.3522,
			'zoom' => 15,
			'layers' => [ 'OpenStreetMap.Mapnik' ],
			'address' => 'Paris, France',
			'markers' => [],
		];

		$formatted = $wpgraphql_compat->format_openstreetmap_data( $test_data );

		$this->assertIsArray( $formatted );
		$this->assertEquals( 48.8566, $formatted['lat'] );
		$this->assertEquals( 2.3522, $formatted['lng'] );
		$this->assertEquals( 15, $formatted['zoom'] );
		$this->assertEquals( 'Paris, France', $formatted['address'] );
		$this->assertIsArray( $formatted['markers'] );
		$this->assertEmpty( $formatted['markers'] );
	}

	/**
	 * Test data formatting with markers
	 */
	public function test_format_map_data_with_markers() {
		$wpgraphql_compat = $this->getMockWPGraphQL();
		
		$test_data = [
			'lat' => 48.8566,
			'lng' => 2.3522,
			'zoom' => 15,
			'markers' => [
				[
					'lat' => 48.8584,
					'lng' => 2.2945,
					'label' => 'Eiffel Tower',
					'default_label' => 'Default Label',
				],
				[
					'lat' => 48.8606,
					'lng' => 2.3376,
					'label' => 'Louvre Museum',
					'default_label' => '',
				],
			],
		];

		$formatted = $wpgraphql_compat->format_openstreetmap_data( $test_data );

		$this->assertIsArray( $formatted );
		$this->assertCount( 2, $formatted['markers'] );
		
		$first_marker = $formatted['markers'][0];
		$this->assertEquals( 48.8584, $first_marker['lat'] );
		$this->assertEquals( 2.2945, $first_marker['lng'] );
		$this->assertEquals( 'Eiffel Tower', $first_marker['label'] );
		$this->assertEquals( 'Default Label', $first_marker['defaultLabel'] );
	}

	/**
	 * Test legacy data format compatibility
	 */
	public function test_legacy_data_format() {
		$wpgraphql_compat = $this->getMockWPGraphQL();
		
		$test_data = [
			'center_lat' => 48.8566,
			'center_lng' => 2.3522,
			'zoom' => 12,
		];

		$formatted = $wpgraphql_compat->format_openstreetmap_data( $test_data );

		$this->assertIsArray( $formatted );
		$this->assertEquals( 48.8566, $formatted['lat'] );
		$this->assertEquals( 2.3522, $formatted['lng'] );
	}

	/**
	 * Test JSON string input
	 */
	public function test_json_string_input() {
		$wpgraphql_compat = $this->getMockWPGraphQL();
		
		$test_data = json_encode([
			'lat' => 48.8566,
			'lng' => 2.3522,
			'zoom' => 15,
			'address' => 'Paris, France',
		]);

		$formatted = $wpgraphql_compat->format_openstreetmap_data( $test_data );

		$this->assertIsArray( $formatted );
		$this->assertEquals( 48.8566, $formatted['lat'] );
		$this->assertEquals( 2.3522, $formatted['lng'] );
		$this->assertEquals( 'Paris, France', $formatted['address'] );
	}

	/**
	 * Test invalid data handling
	 */
	public function test_invalid_data_handling() {
		$wpgraphql_compat = $this->getMockWPGraphQL();

		// Test null input
		$this->assertNull( $wpgraphql_compat->format_openstreetmap_data( null ) );
		
		// Test empty array
		$formatted = $wpgraphql_compat->format_openstreetmap_data( [] );
		$this->assertIsArray( $formatted );
		
		// Test invalid JSON string
		$this->assertNull( $wpgraphql_compat->format_openstreetmap_data( '{"invalid": json}' ) );
		
		// Test non-array, non-string input
		$this->assertNull( $wpgraphql_compat->format_openstreetmap_data( 123 ) );
	}

	/**
	 * Test coordinate sanitization
	 */
	public function test_coordinate_sanitization() {
		$wpgraphql_compat = $this->getMockWPGraphQL();
		
		$test_data = [
			'lat' => 'invalid_lat',
			'lng' => null,
			'zoom' => 'invalid_zoom',
		];

		$formatted = $wpgraphql_compat->format_openstreetmap_data( $test_data );

		$this->assertIsArray( $formatted );
		$this->assertEquals( 0.0, $formatted['lat'] );
		$this->assertEquals( 0.0, $formatted['lng'] );
		$this->assertEquals( 0, $formatted['zoom'] );
	}

	/**
	 * Test zoom level bounds
	 */
	public function test_zoom_bounds() {
		$wpgraphql_compat = $this->getMockWPGraphQL();
		
		// Test zoom too high
		$test_data = [ 'zoom' => 50 ];
		$formatted = $wpgraphql_compat->format_openstreetmap_data( $test_data );
		$this->assertEquals( 22, $formatted['zoom'] );
		
		// Test zoom too low  
		$test_data = [ 'zoom' => -5 ];
		$formatted = $wpgraphql_compat->format_openstreetmap_data( $test_data );
		$this->assertEquals( 0, $formatted['zoom'] );
		
		// Test valid zoom
		$test_data = [ 'zoom' => 15 ];
		$formatted = $wpgraphql_compat->format_openstreetmap_data( $test_data );
		$this->assertEquals( 15, $formatted['zoom'] );
	}

	/**
	 * Create a mock WPGraphQL instance for testing
	 */
	private function getMockWPGraphQL() {
		$mock = $this->getMockBuilder( WPGraphQL::class )
			->disableOriginalConstructor()
			->setMethods( [] )
			->getMock();
		
		// Make the private method accessible for testing
		$reflection = new \ReflectionClass( $mock );
		$method = $reflection->getMethod( 'format_openstreetmap_data' );
		$method->setAccessible( true );
		
		// Create a test object that calls the method
		return new class( $mock, $method ) {
			private $mock;
			private $method;
			
			public function __construct( $mock, $method ) {
				$this->mock = $mock;
				$this->method = $method;
			}
			
			public function format_openstreetmap_data( $data ) {
				return $this->method->invoke( $this->mock, $data );
			}
		};
	}
}
