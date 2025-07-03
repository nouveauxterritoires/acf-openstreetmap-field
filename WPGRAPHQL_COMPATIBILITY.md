# Compatibilité WPGraphQL pour ACF OpenStreetMap Field

Ce plugin inclut maintenant une compatibilité complète avec WPGraphQL pour ACF, permettant d'interroger les champs OpenStreetMap via l'API GraphQL.

## Prérequis

- [WPGraphQL](https://www.wpgraphql.com/) installé et activé
- [WPGraphQL for ACF](https://github.com/wp-graphql/wp-graphql-acf) installé et activé
- Advanced Custom Fields Pro

## Types GraphQL disponibles

### OpenStreetMapField

Le type principal qui représente un champ OpenStreetMap ACF.

**Champs disponibles :**

- `lat` (Float) - Latitude du centre de la carte
- `lng` (Float) - Longitude du centre de la carte  
- `zoom` (Int) - Niveau de zoom de la carte
- `layers` ([String]) - Liste des couches de la carte
- `markers` ([OpenStreetMapMarker]) - Liste des marqueurs sur la carte
- `address` (String) - Adresse associée à la carte
- `version` (String) - Version du champ

### OpenStreetMapMarker

Type représentant un marqueur sur la carte.

**Champs disponibles :**

- `lat` (Float) - Latitude du marqueur
- `lng` (Float) - Longitude du marqueur
- `label` (String) - Étiquette du marqueur
- `defaultLabel` (String) - Étiquette par défaut du marqueur

## Exemples d'utilisation

### Requête basique pour récupérer une carte

```graphql
query GetPostWithMap {
  post(id: "123", idType: DATABASE_ID) {
    title
    myMapField {
      lat
      lng
      zoom
      layers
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

### Requête pour plusieurs posts avec cartes

```graphql
query GetPostsWithMaps {
  posts {
    nodes {
      id
      title
      myMapField {
        lat
        lng
        zoom
        markers {
          lat
          lng
          label
          defaultLabel
        }
      }
    }
  }
}
```

### Requête conditionnelle basée sur la présence de marqueurs

```graphql
query GetPostsWithMapMarkers {
  posts(where: { hasMarkers: true }) {
    nodes {
      id
      title
      myMapField {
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

## Formats de retour supportés

La compatibilité WPGraphQL fonctionne avec tous les formats de retour du champ ACF OpenStreetMap :

- **Raw Data** : Retourne les données brutes sous forme d'objet `OpenStreetMapField`
- **Leaflet JS** : Retourne également les données structurées (pas le HTML)
- **OpenStreetMap** : Retourne les données de base de la carte

## Notes techniques

- Les données sont automatiquement formatées et validées
- Les champs latitude/longitude sont convertis en Float
- Le zoom est converti en Int
- Les champs texte sont assainis avec `sanitize_text_field()`
- Support de la compatibilité descendante avec les champs `center_lat` et `center_lng`
- Gestion des erreurs JSON lors du décodage des valeurs stockées

### Requête pour un Custom Post Type avec géolocalisation

```graphql
query GetLocations {
  locations {
    nodes {
      id
      title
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
}
```

### Filtrage par présence de marqueurs

```graphql
query GetMappedPosts {
  posts(where: { 
    metaKey: "location_map"
    metaCompare: "EXISTS" 
  }) {
    nodes {
      title
      locationMap {
        lat
        lng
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

### Requête avec variables

```graphql
query GetPostMap($postId: ID!) {
  post(id: $postId, idType: DATABASE_ID) {
    id
    title
    locationMap {
      lat
      lng
      zoom
      layers
      markers {
        lat
        lng
        label
        defaultLabel
      }
      address
      version
    }
  }
}
```

Variables :
```json
{
  "postId": "123"
}
```

## Test de la compatibilité

### Vérification dans l'IDE GraphQL

Vous pouvez tester la compatibilité en utilisant l'IDE GraphQL (disponible dans `/wp-admin/admin.php?page=graphiql-ide` si l'extension WPGraphQL IDE est installée).

### Requête de test simple

```graphql
query TestOpenStreetMapField {
  __type(name: "OpenStreetMapField") {
    name
    fields {
      name
      type {
        name
        kind
      }
    }
  }
}
```

Cette requête vérifiera que le type `OpenStreetMapField` est correctement enregistré.

## Configuration

Aucune configuration supplémentaire n'est nécessaire. La compatibilité WPGraphQL est automatiquement activée lorsque :

1. WPGraphQL est installé et activé
2. WPGraphQL for ACF est installé et activé
3. Ce plugin ACF OpenStreetMap Field est activé

La classe `WPGraphQL` est automatiquement instanciée lors de l'action `init` avec une priorité de 15 pour s'assurer que WPGraphQL est chargé en premier.
