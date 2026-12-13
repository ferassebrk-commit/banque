![MyBank — PHP · MySQL · PDO · JavaScript](readme-cover.svg)

# MyBank

MyBank simule la gestion de comptes bancaires. Le client suit son solde et effectue des opérations. L’administrateur consulte les comptes, les clients et l’historique des transactions.

![Tableau de bord administrateur de MyBank](readme-preview.png)

## Suivre un virement dans le code

1. [transfer.php](transfer.php) recherche le compte destinataire par son numéro et récupère le compte de l’émetteur.
2. Le traitement met à jour les soldes et enregistre le mouvement.
3. [dashboard.php](dashboard.php) présente le solde et les opérations récentes. [L’espace admin](admin/transactions.php) donne une vue d’ensemble.

## Démarrage local

Prévoir PHP avec `pdo_mysql` et un serveur MySQL local.

> **Base de données requise** — Le dépôt ne contient pas de script SQL d’installation. Il faut disposer du schéma compatible, notamment des tables `users`, `accounts`, `transactions` et `admin`. Une base vide ne suffit pas.

Configurer la connexion dans `configue.php` avec un compte local, sans publier ses identifiants. Depuis le dossier du projet, lancer

```sh
php -S 127.0.0.1:8080
```

Ouvrir [l’inscription](http://127.0.0.1:8080/register.php), puis [la connexion](http://127.0.0.1:8080/login.php).

## Vérification avec des données fictives

Créer deux comptes de test. Après un dépôt de 500 DH sur le premier et un virement de 125 DH vers le second, vérifier les variations de solde attendues par rapport au départ.

| Compte | Variation attendue |
| --- | ---: |
| Émetteur | +375 DH |
| Destinataire | +125 DH |

Projet pédagogique uniquement. Utiliser des données fictives et ne jamais saisir de véritables informations bancaires.
