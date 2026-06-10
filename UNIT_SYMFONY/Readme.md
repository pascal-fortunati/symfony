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
