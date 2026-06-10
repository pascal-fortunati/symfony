# UNIT_SYMFONY

Projet Symfony conteneurisé avec Docker. L'environnement de développement est
entièrement décrit par Docker Compose : un serveur PHP-FPM pour exécuter
Symfony, un serveur web Nginx, une base de données MySQL et deux outils
d'administration de base de données (Adminer et phpMyAdmin).

## Structure du projet

```
UNIT_SYMFONY/
├── Readme.md            # Ce fichier (documentation du projet)
├── docker-compose.yml   # Définition des services Docker
├── Dockerfile           # Image PHP personnalisée (avec Composer)
├── nginx/
│   └── default.conf     # Configuration du serveur web Nginx
└── app/                 # Code source de l'application Symfony
```

## Démarrage rapide

```bash
docker compose up -d
```

| Service       | URL d'accès                  |
|---------------|------------------------------|
| Application   | http://localhost:8080        |
| Adminer       | http://localhost:8081        |
| phpMyAdmin    | http://localhost:8082        |
| MySQL         | localhost:3306               |

---

## Étape 3 — Explication du fichier `docker-compose.yml`

Ce fichier décrit l'ensemble des services (conteneurs) qui composent
l'environnement. Voici l'explication ligne par ligne.

### `services:`
Bloc racine qui regroupe la définition de tous les conteneurs du projet.

### Service `app` (PHP-FPM — le cœur de Symfony)
```yaml
  app:
    image: php:8.2-fpm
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
- `image: php:8.2-fpm` — utilise l'image officielle PHP 8.2 en version FPM
  (FastCGI Process Manager), conçue pour dialoguer avec un serveur web comme Nginx.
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
FROM php:8.2-fpm
# Installer Composer
RUN apt-get update && apt-get install -y curl unzip git
RUN curl -sS https://getcomposer.org/installer | php \
    && mv composer.phar /usr/local/bin/composer
```

- `FROM php:8.2-fpm` — image de base : PHP 8.2 en version FPM.
  - **Pourquoi ?** C'est la version PHP attendue par Symfony et le format FPM permet à Nginx de lui déléguer l'exécution du PHP.
- `# Installer Composer` — commentaire décrivant l'objectif de l'étape suivante.
- `RUN apt-get update && apt-get install -y curl unzip git` — met à jour la liste des paquets puis installe `curl`, `unzip` et `git`.
  - **Pourquoi ?** `curl` sert à télécharger l'installateur de Composer, `unzip` à décompresser les archives des dépendances, et `git` est requis par Composer pour récupérer certains paquets depuis leurs dépôts.
  - L'option `-y` répond automatiquement « oui » aux invites pour permettre une construction non interactive.
- `RUN curl -sS https://getcomposer.org/installer | php \` — télécharge l'installateur officiel de Composer et l'exécute avec PHP.
  - `-sS` rend `curl` silencieux tout en affichant les éventuelles erreurs ; le `\` indique que la commande continue à la ligne suivante.
- `    && mv composer.phar /usr/local/bin/composer` — déplace l'exécutable généré dans un dossier du `PATH` et le renomme `composer`.
  - **Pourquoi ?** Pour pouvoir invoquer Composer simplement avec la commande `composer` depuis n'importe où dans le conteneur.

### Pourquoi utiliser ce Dockerfile ?
L'image officielle `php:8.2-fpm` ne contient pas Composer ni les outils de
build. Ce Dockerfile permet de **personnaliser l'image** une fois pour toutes,
afin de disposer d'un environnement prêt à installer les dépendances Symfony
(`composer install`) et à exécuter les commandes du framework.

> Remarque : pour que Docker Compose utilise cette image personnalisée, le
> service `app` doit être construit à partir de ce `Dockerfile` (via une clé
> `build: .` à la place de `image: php:8.2-fpm`).
