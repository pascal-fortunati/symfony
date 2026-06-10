# UNIT_SYMFONY

Application **Symfony 7.4** conteneurisée avec Docker, avec authentification et
espaces sécurisés **administrateur** et **utilisateur**. L'environnement est
entièrement décrit par Docker Compose : un serveur PHP-FPM pour exécuter
Symfony, un serveur web Nginx, une base de données MySQL et deux outils
d'administration de base de données (Adminer et phpMyAdmin).

## Structure du projet

```
UNIT_SYMFONY/
├── Readme.md            # Ce fichier (documentation du projet)
├── docker-compose.yml   # Définition des services Docker
├── Dockerfile           # Image PHP personnalisée (extensions + Composer)
├── nginx/
│   └── default.conf     # Configuration du serveur web Nginx
├── Screenshot/          # Captures d'écran utilisées dans ce README
└── app/                 # Code source de l'application Symfony
    ├── src/
    │   ├── Controller/  # HomeController, SecurityController, AdminController, UserController...
    │   ├── Entity/      # User (email, rôles, mot de passe)
    │   └── DataFixtures/# Comptes de test admin + user
    ├── config/packages/security.yaml  # Pare-feu, login, contrôle d'accès
    ├── templates/       # Pages Twig (accueil, login, admin, user)
    └── migrations/      # Migrations Doctrine
```

## Démarrage rapide

```bash
# Construit l'image personnalisée et démarre tous les services
docker compose up -d --build

# Crée le schéma de base et les comptes de test
docker exec symfony_app php bin/console doctrine:migrations:migrate --no-interaction
docker exec symfony_app php bin/console doctrine:fixtures:load --no-interaction
```

| Service       | URL d'accès                  |
|---------------|------------------------------|
| Application   | http://localhost:8080        |
| Adminer       | http://localhost:8081        |
| phpMyAdmin    | http://localhost:8082        |
| MySQL         | localhost:3306               |

### Comptes de démonstration

| Compte | Email | Mot de passe | Rôle |
|---|---|---|---|
| Administrateur | `admin@admin.com` | `password` | `ROLE_ADMIN` |
| Utilisateur | `user@user.com` | `password` | `ROLE_USER` |

---

## Étape 3 — Explication du fichier `docker-compose.yml`

Ce fichier décrit l'ensemble des services (conteneurs) qui composent
l'environnement. Voici l'explication ligne par ligne.

### `services:`
Bloc racine qui regroupe la définition de tous les conteneurs du projet.

### Service `app` (PHP-FPM — le cœur de Symfony)
```yaml
  app:
    build:
      context: .
    image: symfony_app:latest
    container_name: symfony_app
    working_dir: /var/www/html
    volumes:
      - ./app:/var/www/html
      - app_logs:/var/log/php
      - app_cache:/var/www/html/var
    networks:
      - symfony_network
```
- `app:` — nom du service ; c'est lui qui exécute le code PHP de Symfony.
- `build: context: .` — construit une image personnalisée à partir du `Dockerfile`
  situé à la racine du projet (au lieu d'utiliser directement `php:8.3-fpm`). C'est
  indispensable car l'image de base ne contient ni Composer ni l'extension
  `pdo_mysql` requise pour se connecter à MySQL.
- `image: symfony_app:latest` — nom donné à l'image construite (réutilisé ensuite
  pour la pousser sur Docker Hub).
- `container_name: symfony_app` — nom fixe et lisible donné au conteneur.
- `working_dir: /var/www/html` — répertoire de travail par défaut à l'intérieur du conteneur.
- `volumes:` — monte des dossiers entre la machine hôte et le conteneur.
  - `./app:/var/www/html` — partage le code source local `./app` dans le conteneur (les modifications sont immédiatement visibles).
  - `app_logs:/var/log/php` — volume nommé qui conserve les logs PHP.
  - `app_cache:/var/www/html/var` — volume nommé pour le cache de Symfony (dossier `var/`).
- `networks: symfony_network` — rattache le conteneur au réseau privé du projet.

### Service `webserver` (Nginx — le serveur web)
```yaml
  webserver:
    image: nginx:stable
    container_name: symfony_webserver
    ports:
      - "8080:80"
    volumes:
      - ./app:/var/www/html
      - ./nginx:/etc/nginx/conf.d
      - nginx_logs:/var/log/nginx
    depends_on:
      - app
    networks:
      - symfony_network
```
- `image: nginx:stable` — image officielle Nginx en version stable.
- `ports: "8080:80"` — expose le port 80 du conteneur sur le port 8080 de la machine (accès via http://localhost:8080).
- `volumes:`
  - `./app:/var/www/html` — donne à Nginx accès aux fichiers de l'application pour les servir.
  - `./nginx:/etc/nginx/conf.d` — injecte notre configuration Nginx personnalisée (`default.conf`).
  - `nginx_logs:/var/log/nginx` — volume nommé conservant les logs d'accès et d'erreur de Nginx.
- `depends_on: app` — démarre le service `app` avant le serveur web (Nginx en dépend pour exécuter le PHP).
- `networks: symfony_network` — rattache Nginx au réseau privé du projet.

### Service `database` (MySQL — la base de données)
```yaml
  database:
    image: mysql:8.0
    container_name: symfony_db
    environment:
      MYSQL_ROOT_PASSWORD: root
      MYSQL_DATABASE: symfony
      MYSQL_USER: symfony
      MYSQL_PASSWORD: symfony
    ports:
      - "3306:3306"
    volumes:
      - db_data:/var/lib/mysql
    networks:
      - symfony_network
```
- `image: mysql:8.0` — image officielle MySQL version 8.0.
- `environment:` — variables d'initialisation de la base :
  - `MYSQL_ROOT_PASSWORD: root` — mot de passe du super-utilisateur `root`.
  - `MYSQL_DATABASE: symfony` — crée automatiquement une base nommée `symfony`.
  - `MYSQL_USER` / `MYSQL_PASSWORD` — crée un utilisateur `symfony` avec son mot de passe.
- `ports: "3306:3306"` — expose le port MySQL sur la machine hôte.
- `volumes: db_data:/var/lib/mysql` — volume nommé qui persiste les données (elles survivent à la suppression du conteneur).
- `networks: symfony_network` — rattache la base au réseau privé.

### Service `adminer` (outil d'administration de BDD léger)
```yaml
  adminer:
    image: adminer
    container_name: symfony_adminer
    restart: always
    ports:
      - "8081:8080"
    depends_on:
      - database
    networks:
      - symfony_network
```
- `image: adminer` — interface web légère pour gérer la base de données.
- `restart: always` — redémarre automatiquement le conteneur s'il s'arrête.
- `ports: "8081:8080"` — accessible via http://localhost:8081.
- `depends_on: database` — démarre après la base de données.
- `networks: symfony_network` — sur le même réseau pour joindre MySQL.

### Service `phpmyadmin` (outil d'administration de BDD complet)
```yaml
  phpmyadmin:
    image: phpmyadmin/phpmyadmin
    container_name: symfony_phpmyadmin
    restart: always
    ports:
      - "8082:80"
    environment:
      PMA_HOST: symfony_db
      MYSQL_ROOT_PASSWORD: root
      PMA_PMADB: phpmyadmin
      PMA_CONTROLUSER: symfony
      PMA_CONTROLPASS: symfony
    depends_on:
      - database
    networks:
      - symfony_network
    volumes:
      - phpmyadmin_data:/var/lib/phpmyadmin
```
- `image: phpmyadmin/phpmyadmin` — interface web complète de gestion MySQL.
- `restart: always` — relance automatique du conteneur en cas d'arrêt.
- `ports: "8082:80"` — accessible via http://localhost:8082.
- `environment:` — configuration de connexion :
  - `PMA_HOST: symfony_db` — indique le serveur de base de données cible (le conteneur MySQL).
  - `MYSQL_ROOT_PASSWORD: root` — mot de passe root pour se connecter.
  - `PMA_PMADB`, `PMA_CONTROLUSER`, `PMA_CONTROLPASS` — paramètres de la base de contrôle interne de phpMyAdmin (stockage des préférences).
- `depends_on: database` — démarre après MySQL.
- `volumes: phpmyadmin_data:/var/lib/phpmyadmin` — persiste les données internes de phpMyAdmin.

### `networks:`
```yaml
networks:
  symfony_network:
    driver: bridge
```
- Déclare le réseau privé `symfony_network` partagé par tous les services, avec le pilote `bridge` (le réseau Docker standard qui permet aux conteneurs de communiquer entre eux par leur nom).

### `volumes:`
```yaml
volumes:
  db_data:
  phpmyadmin_data:
  app_logs:
  app_cache:
  nginx_logs:
```
- Déclare les volumes nommés utilisés plus haut. Ils sont gérés par Docker et conservent les données (base, cache, logs) indépendamment du cycle de vie des conteneurs.

---

## Étape 4 — Explication du fichier `nginx/default.conf`

Ce fichier configure le serveur web Nginx pour servir l'application Symfony et
transmettre l'exécution du PHP au conteneur `app` (PHP-FPM). Explication ligne
par ligne.

```nginx
server {
    listen 80;
    server_name localhost;
    root /var/www/html/public;

    index index.php index.html;

    location / {
        try_files $uri /index.php$is_args$args;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass app:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

- `server { ... }` — définit un bloc de configuration pour un site web (un hôte virtuel).
- `listen 80;` — Nginx écoute les requêtes HTTP sur le port 80 à l'intérieur du conteneur.
- `server_name localhost;` — nom d'hôte traité par ce bloc serveur (ici `localhost`).
- `root /var/www/html/public;` — racine des fichiers servis : le dossier `public/` de Symfony, qui contient le point d'entrée `index.php`.
- `index index.php index.html;` — fichiers recherchés par défaut quand on demande un dossier (priorité à `index.php`).
- `location / { ... }` — règle appliquée à toutes les URL.
  - `try_files $uri /index.php$is_args$args;` — tente d'abord de servir le fichier réel demandé (`$uri`) ; s'il n'existe pas, redirige vers `index.php` en conservant les paramètres de l'URL (`$is_args$args`). C'est le mécanisme de routage (front controller) de Symfony.
- `location ~ \.php$ { ... }` — règle appliquée à toutes les URL se terminant par `.php`.
  - `include fastcgi_params;` — charge les paramètres FastCGI standard fournis par Nginx.
  - `fastcgi_pass app:9000;` — transmet l'exécution du PHP au service `app` (PHP-FPM) sur le port 9000, via le réseau Docker.
  - `fastcgi_index index.php;` — fichier PHP par défaut si l'URL pointe vers un dossier.
  - `fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;` — indique à PHP-FPM le chemin absolu du script à exécuter.
- `location ~ /\.ht { deny all; }` — interdit l'accès aux fichiers commençant par `.ht` (comme `.htaccess` / `.htpasswd`), pour des raisons de sécurité.

---

## Étape 5 — Explication du fichier `Dockerfile`

Ce fichier construit une image PHP personnalisée à partir de l'image officielle,
en y ajoutant Composer (le gestionnaire de dépendances de Symfony) et les outils
nécessaires. Explication ligne par ligne et justification.

```dockerfile
FROM php:8.3-fpm

# Outils système et bibliothèques nécessaires à la compilation des extensions PHP
RUN apt-get update && apt-get install -y \
    curl \
    unzip \
    git \
    libicu-dev \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Extensions PHP requises par Symfony et Doctrine (connexion MySQL)
RUN docker-php-ext-install pdo pdo_mysql intl zip opcache

# Installer Composer (copié depuis l'image officielle)
COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html
```

- `FROM php:8.3-fpm` — image de base : PHP 8.3 en version FPM.
  - **Pourquoi ?** C'est la version PHP exigée par Symfony 7.4 et le format FPM permet à Nginx de lui déléguer l'exécution du PHP.
- `RUN apt-get update && apt-get install -y curl unzip git libicu-dev libzip-dev` — installe les outils et bibliothèques système.
  - **Pourquoi ?** `git`/`unzip`/`curl` sont utilisés par Composer ; `libicu-dev` et `libzip-dev` sont les bibliothèques nécessaires pour compiler les extensions `intl` et `zip`.
  - `rm -rf /var/lib/apt/lists/*` nettoie le cache apt pour réduire la taille de l'image.
- `RUN docker-php-ext-install pdo pdo_mysql intl zip opcache` — compile et active les extensions PHP.
  - **Pourquoi ?** `pdo_mysql` est **indispensable** pour que Symfony/Doctrine se connecte à MySQL ; `intl` est requise par Symfony, `zip` par Composer, et `opcache` accélère l'exécution.
- `COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer` — copie le binaire Composer depuis l'image officielle `composer`.
  - **Pourquoi ?** Méthode propre et fiable pour disposer de Composer dans le conteneur sans script d'installation.
- `WORKDIR /var/www/html` — définit le répertoire de travail par défaut.

### Pourquoi utiliser ce Dockerfile ?
L'image officielle `php:8.3-fpm` ne contient ni Composer, ni les extensions
nécessaires (notamment `pdo_mysql`). Sans elles, les migrations Doctrine et la
connexion à la base échouent. Ce Dockerfile **personnalise l'image** une fois
pour toutes afin d'obtenir un environnement complet et prêt à l'emploi, qui sera
ensuite poussé sur Docker Hub.

---

## Étape 6 — Installation de Symfony et mise en route

### 1. Création du projet Symfony

Le projet est généré dans le dossier `app/` avec la commande suivante :

```bash
symfony new app --version="7.4" --webapp
```

L'option `--version="7.4"` fixe la version de Symfony et `--webapp` installe le
pack complet (Twig, Doctrine, formulaires, etc.) pour une application web.

![Création du projet Symfony 7.4](Screenshot/new_project_symfony.png)

### 2. Construction et démarrage des conteneurs

On lance ensuite l'ensemble de la stack Docker :

```bash
docker compose up -d --build
```

Docker télécharge les images (PHP, Nginx, MySQL, Adminer, phpMyAdmin)...

![Téléchargement des images Docker](Screenshot/docker_build.png)

...puis crée le réseau, les volumes et démarre tous les conteneurs.

![Conteneurs et volumes créés](Screenshot/docker_build_finish.png)

### 3. Génération de la clé secrète de l'application

Symfony utilise une variable `APP_SECRET` (dans le fichier `.env`) pour sécuriser
les sessions, les jetons CSRF, etc. On génère une valeur aléatoire avec :

```bash
php -r "echo bin2hex(random_bytes(32)).PHP_EOL;"
```

![Génération de la clé secrète](Screenshot/key_generate.png)

### 4. Réglage des permissions dans le conteneur

On entre dans le conteneur `app` pour donner les bons droits au dossier de
travail et au cache de Symfony (sinon Symfony ne peut pas écrire dans `var/`) :

```bash
docker exec -it symfony_app bash
chown -R www-data:www-data /var/www/html
chmod -R 775 /var/www/html/var
exit
```

- `chown -R www-data:www-data ...` — attribue les fichiers à l'utilisateur `www-data` (celui qui exécute PHP-FPM/Nginx) de façon récursive (`-R`).
- `chmod -R 775 /var/www/html/var` — donne les droits de lecture/écriture/exécution au propriétaire et au groupe sur le dossier `var/` (cache et logs de Symfony).

![Réglage des permissions chown / chmod](Screenshot/chown_chmod.png)

---

## Problèmes rencontrés et solutions

### Problème 1 — Composer ne peut pas décompresser (extension `zip` manquante)

À la création du projet, Composer a échoué avec :

> The zip extension and unzip/7z commands are both missing, skipping.

**Cause :** le PHP en ligne de commande (installé via WinGet) n'avait pas
l'extension `zip` activée, et ni `unzip` ni `7z` n'étaient présents. Composer ne
pouvait donc pas extraire les archives téléchargées.

**Solution :** activer l'extension `zip` dans le `php.ini` utilisé par la ligne
de commande, en décommentant la ligne :

```ini
;extension=zip      ->     extension=zip
```

(La DLL `php_zip.dll` était bien présente dans le dossier `ext/`, et
`extension_dir = "ext"` était correctement défini.) Après cela, la commande
`symfony new` s'est terminée correctement.

### Problème 2 — Version de PHP incompatible (8.2 vs 8.3)

En ouvrant l'application via Docker (http://localhost:8080), l'erreur fatale
suivante est apparue :

![Erreur de version PHP 8.2 / 8.3](Screenshot/error_version_php.png)

> Fatal error: Composer detected issues in your platform: Your Composer
> dependencies require a PHP version ">= 8.3.0". You are running 8.2.31.

**Cause :** le projet Symfony a été créé avec le PHP de la machine hôte
(**8.3**), donc Composer a verrouillé des dépendances exigeant **PHP ≥ 8.3**.
Or le conteneur `app` utilisait l'image **`php:8.2-fpm`** (8.2.31). Le fichier
`vendor/composer/platform_check.php` détecte cette incompatibilité au démarrage
et stoppe l'exécution.

| Élément | Version PHP | Conséquence |
|---|---|---|
| Machine hôte (WinGet) | 8.3 | Composer verrouille des dépendances exigeant ≥ 8.3 |
| Conteneur `app` (avant) | 8.2.31 | `platform_check.php` refuse → erreur fatale |
| Conteneur `app` (après) | 8.3 | ✅ compatible |

**Solution :** aligner le conteneur sur PHP 8.3 en remplaçant l'image dans
`docker-compose.yml` (et dans le `Dockerfile`) :

```yaml
image: php:8.2-fpm     ->     image: php:8.3-fpm
```

Puis reconstruire la stack :

```bash
docker compose down
docker compose up -d --build
```

Après ce changement, l'erreur de plateforme disparaît et l'application
fonctionne.

### Problème 3 — Extensions PHP et Composer absents du conteneur

En voulant lancer les migrations, deux blocages sont apparus dans le conteneur
`app` : l'extension **`pdo_mysql`** était absente (impossible de se connecter à
MySQL) et **Composer** n'était pas installé (le service utilisait `image:` au
lieu de construire le `Dockerfile`).

**Cause :** l'image de base `php:8.3-fpm` est volontairement minimale.

**Solution :** enrichir le `Dockerfile` (extensions `pdo_mysql`, `intl`, `zip`,
`opcache` + Composer) et faire pointer le service `app` sur `build: .` au lieu de
`image: php:8.3-fpm`, puis reconstruire :

```bash
docker compose up -d --build app
```

---

## Étape 7 — Test et migration des données dans la base

> Toutes ces commandes s'exécutent **dans le conteneur** `symfony_app`.

### 1. Configurer la connexion à la base

Dans `app/.env`, la variable `DATABASE_URL` pointe vers le service MySQL du
`docker-compose.yml` :

```dotenv
DATABASE_URL="mysql://symfony:symfony@symfony_db:3306/symfony?serverVersion=8.0&charset=utf8mb4"
```

### 2. Générer la migration

La migration est générée automatiquement à partir des entités (ici l'entité
`User`) :

```bash
docker exec -it symfony_app php bin/console make:migration
```

![Génération de la migration](Screenshot/migration_make.png)

### 3. Exécuter la migration

Cette commande crée les tables dans la base de données :

```bash
docker exec -it symfony_app php bin/console doctrine:migrations:migrate
```

![Exécution de la migration](Screenshot/migration_migrate.png)

### 4. Charger les données de test (fixtures)

Les comptes administrateur et utilisateur sont insérés via les fixtures :

```bash
docker exec -it symfony_app php bin/console doctrine:fixtures:load
```

![Chargement des fixtures](Screenshot/fixtures_load.png)

### 5. Vérifier la persistance des données

On vérifie que les comptes sont bien enregistrés (via phpMyAdmin
http://localhost:8082 ou en SQL) :

```bash
docker exec -it symfony_app php bin/console dbal:run-sql "SELECT id, email, roles FROM user"
```

![Données persistées dans la base](Screenshot/database_users.png)

| Compte | Email | Mot de passe | Rôle |
|---|---|---|---|
| Administrateur | `admin@admin.com` | `password` | `ROLE_ADMIN` |
| Utilisateur | `user@user.com` | `password` | `ROLE_USER` |

---

## Développement de l'application

> À partir d'ici (phase de code), conformément aux consignes, il n'y a plus de
> captures d'écran ni d'explications détaillées.

L'application fournit :

- une **page d'accueil** publique avec un menu de connexion en haut à droite ;
- une **page de connexion** (formulaire sécurisé) ;
- un **espace administrateur** (`/admin`) réservé au rôle `ROLE_ADMIN` ;
- un **espace utilisateur** (`/user`) réservé au rôle `ROLE_USER`.

Les accès sont protégés par le pare-feu de sécurité Symfony (`access_control`).

| Page | URL |
|---|---|
| Accueil | http://localhost:8080/ |
| Connexion | http://localhost:8080/login |
| Espace administrateur | http://localhost:8080/admin |
| Espace utilisateur | http://localhost:8080/user |

---

## Livraison

### Pousser l'image sur Docker Hub

```bash
# 1. Se connecter à Docker Hub
docker login

# 2. Étiqueter l'image avec votre identifiant Docker Hub
docker tag symfony_app:latest <votre_user_dockerhub>/symfony_app:latest

# 3. Pousser l'image
docker push <votre_user_dockerhub>/symfony_app:latest
```

Puis, sur le site Docker Hub, ouvrir le dépôt et le partager avec le formateur
(dépôt public, ou onglet *Collaborators* pour l'ajouter).

### Pousser le projet sur GitHub

```bash
# Si Symfony a créé un dépôt git imbriqué dans app/, le retirer d'abord :
Remove-Item -Recurse -Force app\.git

# Depuis la racine du dépôt
git add .
git commit -m "Application Symfony : authentification admin/user"
git push
```

Enfin, partager le dépôt GitHub avec le formateur (*Settings → Collaborators*).
