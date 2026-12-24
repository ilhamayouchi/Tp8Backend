# LAB 8 — API REST CRUD avec PHP et Laravel

Projet de gestion de produits et de catégories réalisé à partir du sujet du LAB 8.

**Étudiante : Ilham Ayouchi**

- Backend : PHP 8.3+ (PHP 8.4 recommandé) et Laravel 13
- Base de données principale : MySQL
- Accès aux données : Eloquent ORM
- Tests : PHPUnit (SQLite en mémoire, séparée de la base de développement)
- Client API : Postman ou Thunder Client

## 1. Objectifs

L'API expose les cinq opérations CRUD. Elle valide les données, pagine les résultats (10 produits par page), filtre par nom et intervalle de prix, trie selon une liste de colonnes autorisées et standardise les réponses avec une API Resource. Une relation One-to-Many lie les catégories aux produits.

| Méthode | Endpoint | Action Laravel | Statut de succès |
|---|---|---|---|
| GET | /api/products | index | 200 |
| POST | /api/products | store | 201 |
| GET | /api/products/{product} | show | 200 |
| PUT/PATCH | /api/products/{product} | update | 200 |
| DELETE | /api/products/{product} | destroy | 204 |

Les routes sont publiques et prévues pour le TP en local. L'authentification n'est pas demandée dans ce LAB.

## 2. Prérequis sous Windows

Installer PHP 8.4 si nécessaire (CMD ou PowerShell) :

    winget install --id PHP.PHP.8.4 -e

Fermer et rouvrir le terminal, puis vérifier :

    php -v
    where.exe php
    php --ini
    php -m

Si aucun fichier php.ini n'est chargé, ouvrir le dossier de l'exécutable PHP retourné par where.exe php. Copier php.ini-development en php.ini et ouvrir le fichier dans le Bloc-notes.

Vérifier extension_dir et décommenter les lignes correspondant aux extensions nécessaires, sans créer de doublons :

```
extension_dir = "ext"
extension=openssl
extension=zip
extension=fileinfo
extension=mbstring
extension=pdo_mysql
extension=mysqli
extension=intl
extension=curl
extension=pdo_sqlite
```

pdo_sqlite est nécessaire aux tests. Vérifier aussi PDO, DOM, XML, ctype, tokenizer et filter. Si PHP n'arrive pas à charger une DLL, vérifier le dossier ext de cette installation ; une valeur absolue de extension_dir peut être utile sous Windows.

Installer Composer depuis https://getcomposer.org/Composer-Setup.exe en sélectionnant le PHP 8.4 installé.

    composer --version
    composer diagnose

Démarrer MySQL (XAMPP, WAMP, Laragon ou MySQL autonome). Installer également VS Code et Postman, ou utiliser l'extension Thunder Client.

## 3. Installer le projet fourni

1. Décompresser le ZIP.
2. Ouvrir le dossier **lab8-api** dans VS Code.
3. Ouvrir un terminal dans ce dossier. Vérifier la présence de composer.json et artisan.
4. Installer les dépendances :

       composer install

   Le ZIP contient le code source ; le dossier vendor sera créé par Composer. Comme l'archive ne contient pas de composer.lock, la première installation résout les dépendances compatibles puis génère ce fichier. Conserver composer.lock dans le dépôt Git après cette installation.

### Dépannage : Composer utilise le composer.json de phpMyAdmin

Si Composer pointe vers un fichier tel que C:\xampp\phpMyAdmin\composer.json au lieu de celui du projet, la variable d'environnement COMPOSER peut être incorrecte.

PowerShell :

    $env:COMPOSER
    Remove-Item Env:COMPOSER -ErrorAction SilentlyContinue
    Get-Content .\composer.json -TotalCount 15
    composer install

CMD :

    set COMPOSER
    set COMPOSER=
    type composer.json
    composer install

Si la variable réapparaît après la réouverture du terminal, vérifier les variables d'environnement utilisateur/système Windows et supprimer uniquement la variable COMPOSER incorrecte. Ne pas supprimer le PATH ni les fichiers de phpMyAdmin.

Ne pas utiliser --ignore-platform-reqs pour masquer les incompatibilités.

## 4. Configurer MySQL et Laravel

Dans phpMyAdmin, MySQL Workbench ou le terminal SQL :

    CREATE DATABASE IF NOT EXISTS lab8
        CHARACTER SET utf8mb4
        COLLATE utf8mb4_unicode_ci;

Le même script se trouve dans database/create_database.sql.

Créer le fichier .env depuis .env.example (seulement s'il n'existe pas encore).

PowerShell :

    Copy-Item .env.example .env

CMD :

    copy .env.example .env

Vérifier les paramètres dans .env :

```
APP_NAME="LAB 8 API"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lab8
DB_USERNAME=root
DB_PASSWORD=
```

Adapter DB_USERNAME, DB_PASSWORD et DB_PORT à la configuration MySQL locale. Un mot de passe vide est seulement un exemple de développement XAMPP. Ne jamais publier le fichier .env.

Exécuter les commandes suivantes :

    php artisan key:generate
    php artisan config:clear
    php artisan migrate --seed
    php artisan migrate:status
    php artisan route:list --path=api
    composer check-platform-reqs
    php artisan about

Ne pas régénérer la clé si APP_KEY est déjà renseignée. migrate --seed crée les tables et insère 3 catégories et 15 produits de démonstration sur une base neuve. Les seeders utilisent firstOrCreate pour limiter les doublons en cas de relance.

Pour ajouter les données si les migrations ont déjà été appliquées :

    php artisan db:seed

Vérifications SQL facultatives :

    USE lab8;
    SHOW TABLES;
    DESCRIBE products;
    DESCRIBE categories;
    SELECT * FROM categories;
    SELECT * FROM products;

### Gestion des migrations

| Commande | Effet |
|---|---|
| php artisan migrate:status | Vérifier les migrations exécutées ou en attente |
| php artisan migrate | Exécuter les migrations en attente |
| php artisan migrate:rollback | Annuler le dernier lot |
| php artisan migrate:refresh --seed | Annuler et réappliquer les migrations, puis ajouter les données |
| php artisan migrate:fresh --seed | Supprimer toutes les tables et recréer les données de démonstration |

Attention : migrate:refresh et migrate:fresh peuvent supprimer les données existantes. Ne les utiliser que sur une base de développement dont les données peuvent être effacées.

## 5. Démarrer l'API

    php artisan serve

Laisser le terminal ouvert, puis visiter :

- Accueil : http://127.0.0.1:8000
- Liste JSON : http://127.0.0.1:8000/api/products
- Vérification : http://127.0.0.1:8000/up

Si le port 8000 est occupé : php artisan serve --port=8080. Modifier dans ce cas la variable base_url de la collection Postman.

## 6. Architecture du code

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

Flux d'une requête POST :

    Client HTTP → Route API → Form Request (validation)
        → ProductController → Product (Eloquent) → MySQL
        → ProductResource → réponse HTTP JSON

La commande Route::apiResource('products', ProductController::class)
génère automatiquement les routes en mode API. Le fichier bootstrap/app.php
active routes/api.php avec le préfixe /api ; il ne faut donc pas le doubler.

Les commandes Artisan de création équivalentes aux étapes du sujet sont les suivantes. Ne pas les relancer sur le projet fourni : les fichiers existent déjà.

    php artisan make:migration create_products_table --create=products
    php artisan make:model Product
    php artisan make:request ProductStoreRequest
    php artisan make:request ProductUpdateRequest
    php artisan make:controller Api/ProductController --api --model=Product
    php artisan make:resource ProductResource
    php artisan make:migration create_categories_table --create=categories
    php artisan make:migration add_category_id_to_products_table --table=products
    php artisan make:model Category

## 7. Migrations et relation Eloquent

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

## 8. Validation

| Champ | Création | Modification |
|---|---|---|
| name | Obligatoire, chaîne, 255 caractères max | Validé si présent |
| description | Facultatif, chaîne ou null | Facultatif, chaîne ou null |
| price | Obligatoire, nombre de 0 à 999999.99, au plus 2 décimales | Validé si présent |
| quantity | Obligatoire, entier de 0 à 2147483647 | Validé si présent |
| category_id | Facultatif, entier identifiant une catégorie existante ou null | Facultatif, même validation |

La validation utilise ProductStoreRequest et ProductUpdateRequest. Les clés non validées ne sont pas transmises au modèle. Pour le TP, PUT et PATCH acceptent une mise à jour partielle, conformément aux règles sometimes fournies dans l'énoncé.

ProductResource expose une représentation uniforme (data), comprenant éventuellement la catégorie associée. Le prix est une chaîne décimale formatée sur deux chiffres après la virgule. updated_at n'est pas exposé, conformément à l'exemple de Resource du sujet.

## 9. Tester avec Postman

Importer le fichier :

    postman/LAB8-Laravel-Products-API.postman_collection.json

Dans Postman : Import > sélectionner le fichier JSON > Collections.

La collection contient 19 requêtes avec assertions et statuts attendus.
Le produit créé par la première requête est enregistré dans la variable product_id.
La variable category_id est 2 sur une base fraîche remplie par le seeder ;
adapter cette valeur à un identifiant existant si la base est ancienne.

Exécuter les requêtes dans l'ordre, ou lancer toute la collection avec Run collection.
La dernière partie supprime seulement le produit de test créé lors de cette exécution.

Pour une requête manuelle, utiliser ces en-têtes :

    Accept: application/json
    Content-Type: application/json

Exemple POST http://127.0.0.1:8000/api/products (Body > raw > JSON) :

```
{
  "name": "Ordinateur portable Lenovo",
  "description": "Intel Core i7, 16 Go RAM, SSD 512 Go",
  "price": 8500.00,
  "quantity": 10,
  "category_id": 2
}
```

Résultat attendu : HTTP 201, avec data.id et data.price égal à "8500.00".
category_id peut être omis si la catégorie n'existe pas.

Exemple PATCH /api/products/{id} :

```
{
  "price": 7900.00,
  "quantity": 15
}
```

Résultat attendu : HTTP 200, avec les autres champs inchangés.

Exemple de requête invalide (POST) :

```
{
  "name": "",
  "price": -100,
  "quantity": -5
}
```

Résultat attendu : HTTP 422 avec les erreurs name, price et quantity dans errors.

## 10. Filtrage, pagination et tri

| Fonction | Requête GET |
|---|---|
| Liste | /api/products |
| Page 2 | /api/products?page=2 |
| Nom | /api/products?name=Lenovo |
| Prix min. | /api/products?price_min=5000 |
| Prix max. | /api/products?price_max=12000 |
| Filtres combinés | /api/products?name=Lenovo&price_min=5000&price_max=12000 |
| Prix décroissants | /api/products?sort=price&direction=desc |
| Tri multi-colonnes | /api/products?sort=price,quantity&direction=asc |

Le tri est limité à id, name, price, quantity et created_at.
Les colonnes inconnues sont ignorées ; si aucune n'est valide, le tri est effectué par id croissant.
Une direction invalide ou un intervalle de prix incohérent entraîne une réponse 422.
Un tri final par id est ajouté lorsqu'il n'est pas déjà sélectionné, afin de stabiliser la pagination.

Les listes contiennent data, links et meta. Les liens de navigation conservent les filtres via withQueryString().

Exemple cURL pour CMD ou PowerShell :

    curl.exe -X GET "http://127.0.0.1:8000/api/products?page=1&sort=price&direction=desc" -H "Accept: application/json"

## 11. Tests automatisés

Le fichier tests/Feature/ProductApiTest.php contient 20 tests fonctionnels : CRUD, 404, 422, pagination, filtrage, tri sécurisé, limites des données et relation Category–Product.

Dans php.ini, vérifier que pdo_sqlite est activée. Puis, depuis la racine du projet :

    php artisan config:clear
    php artisan test

Alternative :

    vendor\bin\phpunit.bat

Le fichier phpunit.xml force une base SQLite en mémoire et utilise RefreshDatabase. Les tests ne suppriment pas les tables de la base MySQL lab8.
La clé factice définie dans phpunit.xml est réservée à l'environnement de test ; la véritable clé locale est générée dans .env.

Attendu après exécution réussie : 20 tests passés. Ce nombre est un objectif de vérification et non un résultat mesuré lors de la préparation de l'archive.

## 12. Comparaison des frameworks REST

| Critère | Laravel | Spring Boot | Express.js |
|---|---|---|---|
| Langage | PHP | Java | JavaScript / TypeScript |
| Architecture | MVC | Modulaire / MVC | Flexible |
| ORM | Eloquent | JPA / Hibernate | Prisma / Sequelize… |
| Validation | Form Requests | Bean Validation | Zod / Joi… |
| Migrations | Intégrées | Flyway / Liquibase | Prisma / Knex… |
| Réponses JSON | API Resources | DTO / Jackson | res.json() |
| CLI | Artisan | Maven / Gradle | npm / outils tiers |

Laravel se distingue par ses fonctionnalités intégrées qui facilitent la création rapide d'une API REST. Spring Boot offre un écosystème riche pour les applications d'entreprise et les microservices. Express.js est léger et flexible, mais nécessite souvent le choix et l'assemblage de bibliothèques supplémentaires.

## 13. Dépannage rapide

| Problème | Vérification |
|---|---|
| could not find driver | Activer pdo_mysql pour MySQL ou pdo_sqlite pour les tests, dans le php.ini chargé |
| SQLSTATE[HY000] [2002] | MySQL est-il démarré ? Vérifier DB_HOST et DB_PORT |
| Access denied | Vérifier DB_USERNAME et DB_PASSWORD |
| Unknown database 'lab8' | Créer la base avec database/create_database.sql |
| No application encryption key | Créer .env et lancer php artisan key:generate |
| 404 sur /api/products | Vérifier php artisan route:list --path=api ; bootstrap/app.php active déjà les routes |
| 422 | Vérifier le corps JSON et les champs signalés dans errors |
| Adresse déjà utilisée | php artisan serve --port=8080 puis adapter base_url |
| Class not found ou vendor/autoload.php absent | Vérifier le dossier courant et lancer composer install |

## 14. Références

- Documentation Laravel 13 : https://laravel.com/docs/13.x
- Routage API : https://laravel.com/docs/13.x/routing
- Installation Composer : https://getcomposer.org/download/

Le code est fourni dans une archive sans vendor ni .env personnel. PHP et Composer n'étant pas disponibles dans l'environnement de préparation, l'exécution de Laravel, des migrations MySQL et des tests PHPUnit doit être vérifiée sur la machine locale après installation. Aucune capture ou réussite de test n'est présentée comme réelle avant cette exécution.
