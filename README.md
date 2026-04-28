# CMI — Codebase Drupal multi-env

Codebase Drupal 11 du projet **d11-cmi** (Configuration Management Initiative). Ce dépôt **est** le codebase de référence : `main` correspond à la prod, et `dev` / `staging` / `preprod` sont les trois branches qui pilotent les autres environnements.

> Ce dépôt est un **support de formation**. Il sert à expérimenter pas-à-pas les outils de la CMI Drupal (config_split, config_ignore, config_readonly, config_inspector) dans un workflow multi-environnements réaliste. Si tu cherches le contexte pédagogique, va voir le [sommaire de la formation](#).

## Vue d'ensemble

```
┌─────────────────────────────────────────────────────────┐
│            d11-cmi (projet pédagogique)                 │
│                                                         │
│   .ddev/                       config locale Docker     │
│   cmi/                                                  │
│   ├── environments/            orchestrateur settings   │
│   │   ├── include.settings.inc                          │
│   │   ├── prod/   dev/   staging/   preprod/            │
│   │                                                     │
│   └── http/                                             │
│       ├── prod/    ◄── CE DÉPÔT GIT (branche main)      │
│       ├── dev/     ◄── clone du repo (branche dev)      │
│       ├── staging/ ◄── clone du repo (branche staging)  │
│       └── preprod/ ◄── clone du repo (branche preprod)  │
└─────────────────────────────────────────────────────────┘
```

**Ce qui est versionné dans ce repo** : le codebase Drupal pur — `composer.json`, `composer.lock`, `web/` (core, modules contrib, thèmes), `config/sync/` (les YAML de config exportés).

**Ce qui n'est PAS dans ce repo** : la config DDEV, l'orchestrateur de settings (`cmi/environments/`), les `vendor/`, les `web/sites/*/files/`, les `settings.php` (générés par environnement). Tout ça vit ailleurs et sera réaliser pas à pas dans la formation [d11-cmi](#).

## Stack technique

| Composant | Version | Rôle |
|---|---|---|
| Drupal | 11.x | CMS |
| PHP | 8.3 | Imposé par Drupal 11 |
| MariaDB | 10.11 | Une base par environnement (`db_prod`, `db_dev`, …) |
| Composer | 2.x | Gestion des dépendances |
| Drush | 13.x | CLI Drupal |
| DDEV | ≥ 1.24 | Stack locale Docker (uniquement en formation) |

## Branches et environnements

| Branche | Environnement | URL locale | Base de données | Rôle |
|---|---|---|---|---|
| `main` | **prod** | `https://cmi.ddev.site` | `db_prod` | Source de vérité — protégée, modifications via merge |
| `preprod` | preprod | `https://preprod.cmi.ddev.site` | `db_preprod` | Validation finale avant merge `main` |
| `staging` | staging | `https://staging.cmi.ddev.site` | `db_staging` | Tests de l'équipe |
| `dev` | dev | `https://dev.cmi.ddev.site` | `db_dev` | Développement actif |

Les quatre branches partent du **même commit initial** (le clonage du chap 9). Elles divergent au fil des chapitres suivants : un changement nait sur `dev`, remonte vers `staging`, puis `preprod`, puis `main`.

## Modules CMI activés (au commit initial)

- **[config_split](https://www.drupal.org/project/config_split)** — différencie les configs par environnement (active `devel` uniquement sur dev, etc.)
- **[config_ignore](https://www.drupal.org/project/config_ignore)** — protège les configs qui doivent diverger entre envs (nom du site, mails, clés API)
- **[config_inspector](https://www.drupal.org/project/config_inspector)** — outil de debug pour inspecter le schéma des configs
- **[config_readonly](https://www.drupal.org/project/config_readonly)** — verrouille la config en prod (toute modif doit passer par le pipeline Git)

## Quick start

### 1. Cloner la branche correspondant à ton env

```bash
# Pour développer = branche dev
git clone --branch dev https://github.com/<owner>/d11-cmi.git
cd d11-cmi

# Pour reproduire la prod localement = branche main
git clone https://github.com/<owner>/d11-cmi.git
cd d11-cmi
```

### 2. Installer les dépendances

```bash
composer install --no-interaction
```

(Le `vendor/` est gitignoré, il est régénéré depuis `composer.lock`.)

### 3. Brancher Drupal sur l'orchestrateur de settings

Ce repo seul **ne tourne pas**. Il a besoin de l'orchestrateur de settings du projet parent (`cmi/environments/`) pour résoudre la connexion DB, le hash_salt, les overrides par env, etc.

Le `settings.php` Drupal (gitignoré) doit contenir au minimum :

```php
include dirname(DRUPAL_ROOT) . '/../../environments/include.settings.inc';
```

Voir le [chapitre 5](#) pour le détail de cette mécanique.

### 4. Importer la config

Une fois la base initialisée et le `settings.php` en place :

```bash
drush config:import -y
```

Drupal lit `config/sync/` (versionné dans ce repo) + le split actif pour l'env courant et applique l'état attendu.

## Workflow de développement courant

Toutes les commandes ci-dessous supposent que tu es sur la branche correspondant à ton env (`git branch --show-current` doit afficher `dev`, `staging`, `preprod` ou `main`).

### Récapitulatif des commandes CMI utiles

| Commande | Effet |
|---|---|
| `drush cex -y` | Export config base → YAML |
| `drush cim -y` | Import config YAML → base |
| `drush cr` | Rebuild les caches |
| `drush config:get system.site uuid` | Lire l'UUID du site (toujours identique aux 4 envs) |
| `drush config-split:status` | Voir l'état des splits (lequel est actif sur l'env courant) |
| `drush pm:list --type=module --status=enabled` | Lister les modules actifs |

## Notes de sécurité

- **`config_readonly = TRUE` est actif sur `main` (prod)** — l'admin Drupal peut lire la config mais pas la modifier via l'UI. Toute évolution doit passer par un commit + import.
- Les **secrets** (clés API, hash_salt prod, mails de notification) ne vivent **pas** dans ce repo. Ils sont injectés par l'orchestrateur de settings depuis l'environnement (variable d'env, vault). Le `.gitignore` exclut explicitement `web/sites/*/settings.php` et `.env`.
- Les **fichiers utilisateurs** (`web/sites/*/files/`) sont gitignorés. Ils ont leur propre stratégie de sync (rsync, S3, EFS) et ne voyagent jamais via Git.

## Licence

Code Drupal core + modules contrib : GPL-2.0-or-later (licence Drupal).

Code custom de la formation : voir le `LICENSE` à la racine du projet pédagogique.
