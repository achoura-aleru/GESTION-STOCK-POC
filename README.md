# Mediatec - Gestion automatisée des stocks (PHP + MySQL)

Application web qui met en oeuvre le dossier de conception (MCD, MLD-R, MCT, MOT).

## Installation (WAMP, XAMPP ou Laragon)

1. Copiez le dossier `mediatec` dans le répertoire web (`htdocs` ou `www`).
2. Ouvrez phpMyAdmin, onglet **Importer**, puis importez `db/mediatec_stock.sql`
   (la base `mediatec_stock` est créée avec ses tables, triggers, procédures, vues et un jeu d'essai).
3. Vérifiez `config.php` (hôte, utilisateur et mot de passe MySQL).
4. Ouvrez `http://localhost/mediatec/setup.php` et choisissez le mot de passe du compte **admin**.
5. **Supprimez `setup.php`**, puis connectez-vous sur `login.php`.

Prérequis : PHP 7.4 ou plus (extension PDO MySQL), MySQL 8.0.16 ou plus (ou MariaDB 10.5+ à vérifier pour la syntaxe des procédures).

## Rôles

| Rôle | Accès |
|---|---|
| Admin | Tout, y compris utilisateurs, suppressions et annulation d'une vente validée |
| Magasinier | Produits (écriture), catégories, fournisseurs, approvisionnements, mouvements, alertes |
| Vendeur | Produits (lecture), clients, ventes, factures, alertes |

Créez les comptes Vendeur et Magasinier depuis **Utilisateurs** (les comptes du jeu d'essai n'ont pas de mot de passe valide).

## Scénario de test

1. **Catégories** puis **Fournisseurs**, puis **Produits** (le stock part à 0).
2. **Approvisionnements > Nouvel approvisionnement** : le stock augmente automatiquement.
3. **Clients**, puis **Ventes > Nouvelle vente** : ajoutez des produits, puis **Valider**.
   Le stock diminue, un mouvement de sortie est créé et la **facture** est émise (imprimable).
4. Essayez de vendre plus que le stock : la validation est refusée.
5. Quand un produit passe sous son seuil, il apparaît dans **Alertes** avec un bouton *Réapprovisionner*.

## Principes de conception

- `PRODUIT.QTE_STOCK` n'est jamais modifiée à la main : seul un trigger la met à jour à chaque `MOUVEMENT_STOCK`.
- La validation et l'annulation d'une vente passent par les procédures `sp_valider_vente` et `sp_annuler_vente` (transactionnelles).
- Sécurité : requêtes préparées (PDO), mots de passe hachés (`password_hash`), jetons CSRF sur tous les formulaires, sessions HttpOnly, contrôle des rôles sur chaque page.

## Structure

```
config.php            paramètres de connexion et devise (DEVISE)
includes/             lib.php (base, rôles, CSRF, CRUD), header.php, footer.php
assets/style.css
index.php             tableau de bord
produits.php  categories.php  fournisseurs.php  clients.php
approvisionnements.php  appro_nouveau.php
ventes.php  vente_nouvelle.php  vente.php  facture.php
alertes.php  mouvements.php  utilisateurs.php
login.php  logout.php  setup.php (à supprimer)
db/mediatec_stock.sql
```

## En production

Changez le mot de passe MySQL (ne pas utiliser `root` sans mot de passe), servez le site en HTTPS et supprimez `setup.php`.
