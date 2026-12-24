# LAB 8 – Développement d'une API REST CRUD avec PHP et Laravel
## 1. Architecture du code

    lab8-api/
    ├── app/
    │   ├── Http/
    │   │   ├── Controllers/Api/ProductController.php
    │   │   ├── Requests/ProductStoreRequest.php
    │   │   ├── Requests/ProductUpdateRequest.php
    │   │   └── Resources/ProductResource.php
    │   ├── Models/Product.php
    │   └── Models/Category.php
    ├── bootstrap/app.php
    ├── config/
    ├── database/
    │   ├── migrations/
    │   ├── seeders/DatabaseSeeder.php
    │   └── factories/
    ├── routes/api.php
    ├── postman/
    ├── tests/Feature/ProductApiTest.php
    ├── .env.example
    ├── artisan
    ├── composer.json
    └── phpunit.xml


| Méthode | Endpoint | Action Laravel | Statut de succès |
|---|---|---|---|
| GET | /api/products | index | 200 |
| POST | /api/products | store | 201 |
| GET | /api/products/{product} | show | 200 |
| PUT/PATCH | /api/products/{product} | update | 200 |
| DELETE | /api/products/{product} | destroy | 204 |

Les routes sont publiques et prévues pour le TP en local. L'authentification n'est pas demandée dans ce LAB.

### Gestion des migrations

| Commande | Effet |
|---|---|
| php artisan migrate:status | Vérifier les migrations exécutées ou en attente |
| php artisan migrate | Exécuter les migrations en attente |
| php artisan migrate:rollback | Annuler le dernier lot |
| php artisan migrate:refresh --seed | Annuler et réappliquer les migrations, puis ajouter les données |
| php artisan migrate:fresh --seed | Supprimer toutes les tables et recréer les données de démonstration |

Attention : migrate:refresh et migrate:fresh peuvent supprimer les données existantes. Ne les utiliser que sur une base de développement dont les données peuvent être effacées.

## 2. Démarrer l'API

    php artisan serve

Laisser le terminal ouvert, puis visiter :

- Accueil : http://127.0.0.1:8000
- Liste JSON : http://127.0.0.1:8000/api/products
- Vérification : http://127.0.0.1:8000/up

## 3. Migrations et relation Eloquent

Les migrations créent products, puis categories, puis ajoutent category_id à products.

| Table | Colonnes principales |
|---|---|
| categories | id (PK), name, created_at, updated_at |
| products | id (PK), name, description nullable, price DECIMAL(8,2), quantity INTEGER, category_id (FK nullable), created_at, updated_at |

Cardinalités :

    Category (0..N produits) ←──────── Product (0..1 catégorie)
         PK : id                        FK : category_id

- Category::products() : hasMany(Product::class)
- Product::category() : belongsTo(Category::class)
- La clé étrangère est nullable, comme dans le sujet : un produit peut être sans catégorie.
- cascadeOnDelete() supprime les produits liés si leur catégorie est supprimée. Ne pas supprimer une catégorie importante.

Pour tester la relation :

    php artisan tinker

Puis, dans Tinker :

    $category = App\Models\Category::first();
    $category?->products;
    $product = App\Models\Product::first();
    $product?->category;
    exit


## 9. Tester avec Postman

Tout les tests sont dans le fichier :

    postman/LAB8-Laravel-Products-API.postman_collection.json

