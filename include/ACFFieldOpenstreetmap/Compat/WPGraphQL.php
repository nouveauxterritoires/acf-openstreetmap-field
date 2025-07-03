<?php

namespace ACFFieldOpenstreetmap\Compat;

use GraphQL\Type\Definition\ResolveInfo;
use WPGraphQL\Acf\AcfGraphQLFieldType;
use WPGraphQL\Acf\FieldConfig;
use WPGraphQL\AppContext;
use ACFFieldOpenstreetmap\Core;

/**
 * Class WPGraphQL
 * 
 * Provides WPGraphQL compatibility for the OpenStreetMap ACF field
 */
class WPGraphQL extends Core\Singleton {

	/**
	 * @inheritdoc
	 */
	protected function __construct() {
		add_action( 'init', [ $this, 'register_graphql_types' ], 15 );
	}

	/**
	 * Register GraphQL types and field support
	 */
	public function register_graphql_types() {
		// Only proceed if WPGraphQL and WPGraphQL for ACF are active
		if ( ! class_exists( '\WPGraphQL\Acf\AcfGraphQLFieldType' ) || ! function_exists( 'register_graphql_acf_field_type' ) ) {
			return;
		}

		// Only proceed if the necessary GraphQL functions exist
		if ( ! function_exists( 'register_graphql_type' ) ) {
			return;
		}

		// Register the OpenStreetMap marker type
		$this->register_marker_type();

		// Register the OpenStreetMap field type
		$this->register_openstreetmap_field_type();
	}

	/**
	 * Register the OpenStreetMap marker GraphQL type
	 */
	private function register_marker_type() {
		register_graphql_type( 'OpenStreetMapMarker', [
			'description' => __( 'OpenStreetMap marker data', 'acf-openstreetmap-field' ),
			'fields' => [
				'lat' => [
					'type' => 'Float',
					'description' => __( 'Marker latitude', 'acf-openstreetmap-field' ),
				],
				'lng' => [
					'type' => 'Float',
					'description' => __( 'Marker longitude', 'acf-openstreetmap-field' ),
				],
				'label' => [
					'type' => 'String',
					'description' => __( 'Marker label', 'acf-openstreetmap-field' ),
				],
				'defaultLabel' => [
					'type' => 'String',
					'description' => __( 'Marker default label', 'acf-openstreetmap-field' ),
				],
			],
		] );
	}

	/**
	 * Register the OpenStreetMap field type for WPGraphQL
	 */
	private function register_openstreetmap_field_type() {
		register_graphql_type( 'OpenStreetMapField', [
			'description' => __( 'OpenStreetMap field data', 'acf-openstreetmap-field' ),
			'fields' => [
				'lat' => [
					'type' => 'Float',
					'description' => __( 'Map center latitude', 'acf-openstreetmap-field' ),
				],
				'lng' => [
					'type' => 'Float',
					'description' => __( 'Map center longitude', 'acf-openstreetmap-field' ),
				],
				'zoom' => [
					'type' => 'Int',
					'description' => __( 'Map zoom level', 'acf-openstreetmap-field' ),
				],
				'layers' => [
					'type' => [ 'list_of' => 'String' ],
					'description' => __( 'Map layers', 'acf-openstreetmap-field' ),
				],
				'markers' => [
					'type' => [ 'list_of' => 'OpenStreetMapMarker' ],
					'description' => __( 'Map markers', 'acf-openstreetmap-field' ),
				],
				'address' => [
					'type' => 'String',
					'description' => __( 'Map address', 'acf-openstreetmap-field' ),
				],
				'version' => [
					'type' => 'String',
					'description' => __( 'Field version', 'acf-openstreetmap-field' ),
				],
			],
		] );

		register_graphql_acf_field_type(
			'open_street_map',
			[
				'exclude_admin_fields' => [ 'graphql_non_null' ],
				'graphql_type' => static function ( FieldConfig $field_config, AcfGraphQLFieldType $acf_field_type ) {
					if ( empty( $field_config->get_graphql_field_group_type_name() ) || empty( $field_config->get_graphql_field_name() ) ) {
						return null;
					}

					return [
						'type' => 'OpenStreetMapField',
						'description' => $field_config->get_field_description(),
						'resolve' => static function ( $root, $args, AppContext $context, ResolveInfo $info ) use ( $field_config ) {
							$value = $field_config->resolve_field( $root, $args, $context, $info );
							
							// Use instance method to format data
							$instance = self::instance();
							return $instance->format_openstreetmap_data( $value );
						},
					];
				},
			]
		);
	}

	/**
	 * Format and sanitize OpenStreetMap field data for GraphQL
	 * 
	 * @param mixed $value The raw field value
	 * @return array|null The formatted data or null if invalid
	 */
	public function format_openstreetmap_data( $value ) {
		// If no value, return null
		if ( empty( $value ) ) {
			return null;
		}

		// Ensure we have an array
		if ( is_string( $value ) ) {
			$decoded = json_decode( $value, true );
			if ( json_last_error() === JSON_ERROR_NONE ) {
				$value = $decoded;
			}
		}

		if ( ! is_array( $value ) ) {
			return null;
		}

		// Default values from the OpenStreetMap field
		$formatted_value = [
			'lat' => 53.55064, // Hamburg default
			'lng' => 10.00065, // Hamburg default  
			'zoom' => 12,
			'layers' => [ 'OpenStreetMap.Mapnik' ],
			'markers' => [],
			'address' => '',
			'version' => '',
		];

		// Override with actual values
		if ( isset( $value['lat'] ) ) {
			$formatted_value['lat'] = $this->sanitize_coordinate( $value['lat'] );
		}
		if ( isset( $value['lng'] ) ) {
			$formatted_value['lng'] = $this->sanitize_coordinate( $value['lng'] );
		}
		if ( isset( $value['zoom'] ) ) {
			$formatted_value['zoom'] = $this->sanitize_zoom( $value['zoom'] );
		}
		if ( isset( $value['layers'] ) && is_array( $value['layers'] ) ) {
			$formatted_value['layers'] = array_map( 'sanitize_text_field', $value['layers'] );
		}
		if ( isset( $value['address'] ) ) {
			$formatted_value['address'] = sanitize_text_field( $value['address'] );
		}
		if ( isset( $value['version'] ) ) {
			$formatted_value['version'] = sanitize_text_field( $value['version'] );
		}

		// Format markers
		if ( isset( $value['markers'] ) && is_array( $value['markers'] ) ) {
			foreach ( $value['markers'] as $marker ) {
				if ( is_array( $marker ) ) {
					$formatted_marker = [
						'lat' => isset( $marker['lat'] ) ? $this->sanitize_coordinate( $marker['lat'] ) : 0.0,
						'lng' => isset( $marker['lng'] ) ? $this->sanitize_coordinate( $marker['lng'] ) : 0.0,
						'label' => isset( $marker['label'] ) ? sanitize_text_field( $marker['label'] ) : '',
						'defaultLabel' => isset( $marker['default_label'] ) ? sanitize_text_field( $marker['default_label'] ) : '',
					];
					$formatted_value['markers'][] = $formatted_marker;
				}
			}
		}

		// Handle legacy center_lat/center_lng fields
		if ( $formatted_value['lat'] === 53.55064 && isset( $value['center_lat'] ) ) {
			$formatted_value['lat'] = $this->sanitize_coordinate( $value['center_lat'] );
		}
		if ( $formatted_value['lng'] === 10.00065 && isset( $value['center_lng'] ) ) {
			$formatted_value['lng'] = $this->sanitize_coordinate( $value['center_lng'] );
		}

		return $formatted_value;
	}

	/**
	 * Sanitize coordinate values (latitude/longitude)
	 * 
	 * @param mixed $coordinate The coordinate value
	 * @return float The sanitized coordinate
	 */
	private function sanitize_coordinate( $coordinate ) {
		$coord = floatval( $coordinate );
		// Basic validation - coordinates should be reasonable
		if ( is_finite( $coord ) ) {
			return $coord;
		}
		return 0.0;
	}

	/**
	 * Sanitize zoom level
	 * 
	 * @param mixed $zoom The zoom value
	 * @return int The sanitized zoom level
	 */
	private function sanitize_zoom( $zoom ) {
		$zoom_int = intval( $zoom );
		// Zoom should be between 0 and 22 (Leaflet limits)
		return max( 0, min( 22, $zoom_int ) );
	}
}
