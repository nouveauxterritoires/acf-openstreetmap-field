<?php
/**
 * Test simple pour vérifier la compatibilité WPGraphQL
 * 
 * Ajoutez ce code dans functions.php pour tester rapidement
 * la compatibilité WPGraphQL avec ACF OpenStreetMap Field
 */

add_action( 'init', function() {
    // Vérifier que toutes les dépendances sont présentes
    if ( ! class_exists( '\WPGraphQL\Acf\AcfGraphQLFieldType' ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-warning"><p>';
            echo 'WPGraphQL for ACF n\'est pas installé. ';
            echo 'La compatibilité WPGraphQL pour ACF OpenStreetMap Field nécessite ce plugin.';
            echo '</p></div>';
        });
        return;
    }

    if ( ! function_exists( 'register_graphql_acf_field_type' ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-warning"><p>';
            echo 'WPGraphQL n\'est pas correctement configuré. ';
            echo 'Veuillez vérifier l\'installation de WPGraphQL et WPGraphQL for ACF.';
            echo '</p></div>';
        });
        return;
    }

    // Test si le type OpenStreetMap est bien enregistré
    add_action( 'graphql_register_types', function() {
        // Vérifier que notre type personnalisé est enregistré
        $type_registry = \WPGraphQL\TypeRegistry::get_instance();
        
        if ( $type_registry && method_exists( $type_registry, 'get_type' ) ) {
            $osm_field_type = $type_registry->get_type( 'OpenStreetMapField' );
            $osm_marker_type = $type_registry->get_type( 'OpenStreetMapMarker' );
            
            if ( ! $osm_field_type ) {
                error_log( 'ACF OpenStreetMap WPGraphQL: Type OpenStreetMapField non trouvé' );
            }
            
            if ( ! $osm_marker_type ) {
                error_log( 'ACF OpenStreetMap WPGraphQL: Type OpenStreetMapMarker non trouvé' );
            }
            
            if ( $osm_field_type && $osm_marker_type ) {
                error_log( 'ACF OpenStreetMap WPGraphQL: Types correctement enregistrés' );
            }
        }
    }, 20 );
});

/**
 * Créer un groupe de champs de test pour WPGraphQL
 */
add_action( 'acf/init', function() {
    if ( ! function_exists( 'acf_add_local_field_group' ) ) {
        return;
    }

    acf_add_local_field_group( array(
        'key' => 'group_osm_wpgraphql_test',
        'title' => 'Test OpenStreetMap WPGraphQL',
        'fields' => array(
            array(
                'key' => 'field_test_location_map',
                'label' => 'Carte de test',
                'name' => 'test_location_map',
                'type' => 'open_street_map',
                'instructions' => 'Champ de test pour WPGraphQL',
                'required' => 0,
                'conditional_logic' => 0,
                'wrapper' => array(
                    'width' => '',
                    'class' => '',
                    'id' => '',
                ),
                'return_format' => 'raw',
                'allow_map_layers' => 1,
                'max_markers' => '',
                'height' => 400,
                'center_lat' => 48.8566,
                'center_lng' => 2.3522,
                'zoom' => 12,
                'layers' => array(
                    'OpenStreetMap.Mapnik',
                ),
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'post',
                ),
            ),
        ),
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => 'Groupe de champs de test pour la compatibilité WPGraphQL',
        'show_in_rest' => 1,
        'show_in_graphql' => 1,
        'graphql_field_name' => 'testLocationMap',
    ));
});

/**
 * Ajouter un message d'information dans l'admin
 */
add_action( 'admin_notices', function() {
    $screen = get_current_screen();
    
    if ( $screen && ( $screen->id === 'edit-post' || $screen->id === 'post' ) ) {
        echo '<div class="notice notice-info is-dismissible">';
        echo '<p><strong>ACF OpenStreetMap WPGraphQL:</strong> ';
        echo 'Un champ de test "Carte de test" a été ajouté aux articles pour tester la compatibilité WPGraphQL. ';
        echo 'Vous pouvez maintenant tester les requêtes GraphQL sur l\'endpoint <code>/graphql</code>.';
        echo '</p>';
        echo '</div>';
    }
});

/**
 * Enregistrer un Custom Post Type de test (optionnel)
 */
add_action( 'init', function() {
    register_post_type( 'test_location', array(
        'labels' => array(
            'name' => 'Locations de test',
            'singular_name' => 'Location de test',
        ),
        'public' => true,
        'show_in_rest' => true,
        'show_in_graphql' => true,
        'graphql_single_name' => 'testLocation',
        'graphql_plural_name' => 'testLocations',
        'supports' => array( 'title', 'editor', 'custom-fields' ),
    ));
});

/**
 * Ajouter le groupe de champs au CPT de test
 */
add_action( 'acf/init', function() {
    if ( ! function_exists( 'acf_add_local_field_group' ) ) {
        return;
    }

    acf_add_local_field_group( array(
        'key' => 'group_test_location_cpt',
        'title' => 'Informations de localisation',
        'fields' => array(
            array(
                'key' => 'field_location_map_cpt',
                'label' => 'Localisation',
                'name' => 'location_map',
                'type' => 'open_street_map',
                'instructions' => 'Sélectionnez la localisation sur la carte',
                'required' => 0,
                'return_format' => 'raw',
                'allow_map_layers' => 1,
                'max_markers' => 5,
                'height' => 400,
                'center_lat' => 48.8566,
                'center_lng' => 2.3522,
                'zoom' => 12,
                'layers' => array( 'OpenStreetMap.Mapnik' ),
            ),
            array(
                'key' => 'field_location_description',
                'label' => 'Description de la localisation',
                'name' => 'location_description',
                'type' => 'textarea',
                'instructions' => 'Décrivez cette localisation',
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'test_location',
                ),
            ),
        ),
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => '',
        'show_in_rest' => 1,
        'show_in_graphql' => 1,
        'graphql_field_name' => 'locationMap',
    ));
});
