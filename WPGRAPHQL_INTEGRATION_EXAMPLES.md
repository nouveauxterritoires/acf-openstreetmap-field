# Exemple d'intégration WPGraphQL avec ACF OpenStreetMap Field

Ce fichier présente des exemples concrets d'utilisation de la compatibilité WPGraphQL pour le champ ACF OpenStreetMap.

## Configuration d'un champ ACF

Voici comment configurer un champ OpenStreetMap dans ACF :

```php
// Dans functions.php ou dans un plugin
if( function_exists('acf_add_local_field_group') ):
    acf_add_local_field_group(array(
        'key' => 'group_location_map',
        'title' => 'Localisation',
        'fields' => array(
            array(
                'key' => 'field_location_map',
                'label' => 'Carte de localisation',
                'name' => 'location_map',
                'type' => 'open_street_map',
                'instructions' => 'Sélectionnez la localisation sur la carte',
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
                'center_lat' => 53.55064,
                'center_lng' => 10.00065,
                'zoom' => 12,
                'layers' => array(
                    0 => 'OpenStreetMap.Mapnik',
                ),
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'location',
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
endif;
```

## Requêtes GraphQL d'exemple

### 1. Récupérer toutes les locations

```graphql
query GetAllLocations {
  locations {
    nodes {
      id
      databaseId
      title
      locationMap {
        lat
        lng
        zoom
        address
        layers
        markers {
          lat
          lng
          label
          defaultLabel
        }
        version
      }
    }
  }
}
```

### 2. Récupérer une location spécifique

```graphql
query GetLocation($id: ID!) {
  location(id: $id, idType: DATABASE_ID) {
    id
    title
    content
    locationMap {
      lat
      lng
      zoom
      address
      markers {
        lat
        lng
        label
      }
    }
  }
}
```

### 3. Recherche de contenu avec géolocalisation

```graphql
query GetPostsWithMaps($first: Int = 10) {
  posts(first: $first, where: { 
    metaKey: "location_map"
    metaCompare: "EXISTS" 
  }) {
    nodes {
      id
      title
      excerpt
      locationMap {
        lat
        lng
        zoom
        markers {
          lat
          lng
          label
        }
      }
    }
    pageInfo {
      hasNextPage
      hasPreviousPage
      startCursor
      endCursor
    }
  }
}
```

### 4. Mutation pour créer un post avec localisation

```graphql
mutation CreateLocationPost($input: CreateLocationInput!) {
  createLocation(input: $input) {
    location {
      id
      databaseId
      title
      locationMap {
        lat
        lng
        zoom
        markers {
          lat
          lng
          label
        }
      }
    }
  }
}
```

Variables pour la mutation :
```json
{
  "input": {
    "title": "Nouveau lieu",
    "content": "Description du lieu",
    "status": "PUBLISH",
    "locationMap": {
      "lat": 48.8566,
      "lng": 2.3522,
      "zoom": 15,
      "address": "Paris, France",
      "markers": [
        {
          "lat": 48.8566,
          "lng": 2.3522,
          "label": "Paris Centre"
        }
      ]
    }
  }
}
```

## Utilisation côté client (React/Next.js)

### Hook React pour récupérer des locations

```jsx
import { useQuery, gql } from '@apollo/client';

const GET_LOCATIONS = gql`
  query GetLocations {
    locations {
      nodes {
        id
        title
        locationMap {
          lat
          lng
          zoom
          markers {
            lat
            lng
            label
          }
        }
      }
    }
  }
`;

function LocationsList() {
  const { loading, error, data } = useQuery(GET_LOCATIONS);

  if (loading) return <p>Chargement...</p>;
  if (error) return <p>Erreur : {error.message}</p>;

  return (
    <div>
      <h2>Locations</h2>
      {data.locations.nodes.map((location) => (
        <div key={location.id}>
          <h3>{location.title}</h3>
          {location.locationMap && (
            <div>
              <p>
                Coordonnées : {location.locationMap.lat}, {location.locationMap.lng}
              </p>
              {location.locationMap.markers.length > 0 && (
                <ul>
                  {location.locationMap.markers.map((marker, index) => (
                    <li key={index}>
                      {marker.label} ({marker.lat}, {marker.lng})
                    </li>
                  ))}
                </ul>
              )}
            </div>
          )}
        </div>
      ))}
    </div>
  );
}

export default LocationsList;
```

### Composant carte avec Leaflet

```jsx
import { MapContainer, TileLayer, Marker, Popup } from 'react-leaflet';
import 'leaflet/dist/leaflet.css';

function LocationMap({ locationData }) {
  if (!locationData || !locationData.lat || !locationData.lng) {
    return <div>Aucune donnée de localisation disponible</div>;
  }

  const { lat, lng, zoom = 13, markers = [] } = locationData;

  return (
    <MapContainer 
      center={[lat, lng]} 
      zoom={zoom} 
      style={{ height: '400px', width: '100%' }}
    >
      <TileLayer
        url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
        attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
      />
      
      {markers.map((marker, index) => (
        <Marker key={index} position={[marker.lat, marker.lng]}>
          {marker.label && (
            <Popup>
              {marker.label}
            </Popup>
          )}
        </Marker>
      ))}
    </MapContainer>
  );
}

export default LocationMap;
```

## Types TypeScript

```typescript
// types/openstreetmap.ts
export interface OpenStreetMapMarker {
  lat: number;
  lng: number;
  label: string;
  defaultLabel?: string;
}

export interface OpenStreetMapField {
  lat: number;
  lng: number;
  zoom: number;
  layers: string[];
  markers: OpenStreetMapMarker[];
  address: string;
  version: string;
}

export interface Location {
  id: string;
  databaseId: number;
  title: string;
  content?: string;
  locationMap?: OpenStreetMapField;
}

export interface LocationsQuery {
  locations: {
    nodes: Location[];
    pageInfo: {
      hasNextPage: boolean;
      hasPreviousPage: boolean;
      startCursor?: string;
      endCursor?: string;
    };
  };
}
```

## Validation côté serveur

Pour valider les données côté serveur, vous pouvez ajouter des hooks ACF :

```php
// Dans functions.php
function validate_location_map($valid, $value, $field, $input) {
    if (!$valid) {
        return $valid;
    }
    
    // Validation des coordonnées
    if (isset($value['lat']) && (abs($value['lat']) > 90)) {
        $valid = 'La latitude doit être comprise entre -90 et 90 degrés.';
    }
    
    if (isset($value['lng']) && (abs($value['lng']) > 180)) {
        $valid = 'La longitude doit être comprise entre -180 et 180 degrés.';
    }
    
    // Validation du zoom
    if (isset($value['zoom']) && ($value['zoom'] < 0 || $value['zoom'] > 22)) {
        $valid = 'Le niveau de zoom doit être compris entre 0 et 22.';
    }
    
    return $valid;
}

add_filter('acf/validate_value/type=open_street_map', 'validate_location_map', 10, 4);
```

## Debug et dépannage

### Vérifier que WPGraphQL fonctionne

```graphql
query TestGraphQL {
  generalSettings {
    title
    description
  }
}
```

### Vérifier les types ACF

```graphql
query TestACFTypes {
  __schema {
    types {
      name
    }
  }
}
```

Recherchez "OpenStreetMapField" et "OpenStreetMapMarker" dans les résultats.

### Logs de débogage

Ajoutez ceci dans `wp-config.php` pour activer les logs :

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('GRAPHQL_DEBUG', true);
```

Les logs seront disponibles dans `/wp-content/debug.log`.
