# Documentation du Projet "Panier de la Ménagère"

## Présentation du Projet

**Nom du projet :** Panier de la Ménagère  
**Développé par :** KENGUE PEMBA Rodilène Sylviana  
**Niveau :** Licence 2 - Génie Informatique  
**Année :** 2026  

---

## Description

Panier de la Ménagère est une plateforme de commande en ligne qui permet aux clients de commander des produits et de se faire livrer à domicile. L'application dispose de trois types d'utilisateurs : **Admin**, **Client** et **Livreur**.

---

## Technologies utilisées

| Technologie | Rôle |
|-------------|------|
| PHP 8 | Backend et logique métier |
| MySQL | Base de données |
| HTML/CSS | Structure et style |
| Bootstrap 5 | Interface responsive |
| JavaScript | Interactions dynamiques |
| XAMPP | Serveur local |

---

## Structure de la base de données

La base de données s'appelle `rode_db` et contient les tables suivantes :

| Table | Description |
|-------|-------------|
| `users` | Tous les utilisateurs (admin, client, livreur) |
| `produits` | Catalogue des produits |
| `categories` | Catégories de produits |
| `commandes` | En-tête des commandes |
| `commande_items` | Détail des produits commandés |
| `adresses` | Adresses de livraison des clients |
| `livraisons` | Suivi des livraisons par les livreurs |
| `password_resets` | Gestion des mots de passe oubliés |

---

## Fonctionnalités par rôle

### 👑 Administrateur

| Fonction | Description |
|----------|-------------|
| Dashboard | Statistiques (commandes, chiffre d'affaires, alertes stock) |
| Produits | Ajouter, modifier, supprimer, activer/désactiver, upload image |
| Stocks | Gérer les quantités, seuils d'alerte |
| Commandes | Voir, filtrer, changer statut (attente, confirmée, livraison, livrée, annulée) |
| Livraisons | Assigner une commande à un livreur |
| Utilisateurs | Gérer clients et livreurs (ajout, modification, suppression) |
| Profil | Modifier ses informations personnelles et mot de passe |

### 👤 Client

| Fonction | Description |
|----------|-------------|
| Catalogue | Parcourir les produits, filtrer par catégorie, rechercher |
| Panier | Ajouter/supprimer des produits, modifier quantités |
| Commande | Valider la commande avec adresse de livraison |
| Historique | Voir toutes ses commandes passées |
| Détail commande | Voir le détail d'une commande |
| Repasser commande | Reproduire une ancienne commande dans le panier |
| Annuler commande | Annuler une commande (si pas encore livrée) |
| Profil | Modifier ses informations et gérer ses adresses |

### 🚚 Livreur

| Fonction | Description |
|----------|-------------|
| Dashboard | Voir les livraisons assignées |
| Démarrer | Passer une livraison de "assignée" à "en cours" |
| Terminer | Marquer comme livrée, enregistre la date |
| Historique | Voir ses livraisons terminées |
| Détail | Voir toutes les infos client et produits |
| Profil | Modifier ses informations et mot de passe |

---

## Flux de l'application

### 1. Inscription / Connexion

```
Utilisateur → Page d'accueil → Inscription → Remplir formulaire → Connexion → Redirection selon rôle
```

### 2. Processus de commande (Client)

```
Client connecté → Catalogue → Ajouter au panier → Panier → Valider → Choisir adresse → Confirmer → Commande en attente
```

### 3. Processus de livraison (Admin + Livreur)

```
Admin → Commandes → Confirmer + Assigner livreur → Livreur reçoit notification → Livreur démarre → Livreur termine → Commande livrée
```

---

## Identifiants de test

| Rôle | Email | Mot de passe |
|------|-------|--------------|
| **Admin** | rode@gmail.com | 666666 |
| **Client** | bless@gmail.com | bless@ |
| **Livreur** | chancy.rey@pgmail.com | 123456 |

---

## Structure des dossiers

```
panier-menagere/
├── config/
│   ├── db.php              # Connexion base de données
│   └── functions.php       # Fonctions globales
├── admin/
│   ├── dashboard.php       # Tableau de bord admin
│   ├── produits.php        # Gestion des produits
│   ├── stocks.php          # Gestion des stocks
│   ├── commandes.php       # Gestion des commandes
│   ├── livraisons.php      # Gestion des livraisons
│   ├── utilisateurs.php    # Gestion des utilisateurs
│   └── profil.php          # Profil admin
├── client/
│   ├── dashboard.php       # Tableau de bord client
│   ├── catalogue.php       # Catalogue produits
│   ├── panier.php          # Panier d'achat
│   ├── validation.php      # Validation commande
│   ├── commande_success.php # Confirmation commande
│   ├── historique.php      # Historique commandes
│   ├── commande_detail.php # Détail commande
│   ├── repasser_commande.php # Repasser commande
│   ├── annuler_commande.php  # Annuler commande
│   └── profil.php          # Profil client
├── employee/
│   ├── dashboard.php       # Tableau de bord livreur
│   ├── update_livraison.php # Démarrer/Terminer livraison
│   ├── livraison_detail.php # Détail livraison
│   └── profil.php          # Profil livreur
├── auth/
│   ├── login.php           # Connexion
│   ├── register.php        # Inscription
│   ├── logout.php          # Déconnexion
│   ├── forgot_password.php # Mot de passe oublié
│   └── reset_password.php  # Réinitialisation
├── uploads/
│   └── produits/           # Images des produits
├── index.php               # Page d'accueil
├── cgu.php                 # Conditions générales
├── header.php              # En-tête commun
└── footer.php              # Pied de page commun
```

---

## Sécurité implémentée

| Sécurité | Description |
|----------|-------------|
| **Mots de passe hachés** | Utilisation de `password_hash()` et `password_verify()` |
| **Sessions** | Gestion des sessions utilisateur |
| **Vérification des rôles** | Redirection selon le rôle (admin/client/livreur) |
| **Protection des pages** | Vérification de connexion avant accès |
| **Validation des entrées** | Nettoyage avec `htmlspecialchars()` |
| **Requêtes préparées** | Protection contre les injections SQL |

---

## Fonctions principales (config/functions.php)

| Fonction | Utilité |
|----------|---------|
| `isLoggedIn()` | Vérifie si utilisateur connecté |
| `hasRole($role)` | Vérifie si l'utilisateur a un certain rôle |
| `redirectToDashboard()` | Redirige selon le rôle |
| `formatPrix($prix)` | Formate les prix en FCFA |
| `getStatutBadge($statut)` | Affiche le badge de statut d'une commande |
| `ajouterAuPanier()` | Ajoute un produit au panier en session |
| `getTotalPanier()` | Calcule le total du panier |

---

## Gestion des statuts

### Statuts commande

| Statut | Signification |
|--------|---------------|
| `en_attente` | Commande reçue, en attente de validation admin |
| `confirmee` | Commande validée par admin, en attente d'assignation |
| `en_livraison` | Livreur en route |
| `livree` | Commandes livrée |
| `annulee` | Commande annulée |

### Statuts livraison

| Statut | Signification |
|--------|---------------|
| `assignee` | Livraison assignée au livreur |
| `en_cours` | Livreur en route |
| `terminee` | Livraison terminée |
| `retard` | Livraison en retard |

---

## Améliorations possibles

1. **Envoi d'emails réels** pour la réinitialisation de mot de passe
2. **Paiement en ligne** via API (Stripe, PayPal)
3. **Notifications push** pour les livreurs
4. **Export PDF** des factures
5. **Graphiques avancés** pour les statistiques admin
6. **Application mobile** (React Native/Flutter)
7. **Gestion des promotions** et codes promo
8. **Système de notation** des produits

---

## Conclusion

L'application **Panier de la Ménagère** est une solution complète de e-commerce avec gestion des commandes, des stocks et des livraisons. Elle a été développée dans le cadre du cursus de **Licence 2 en Génie Informatique**.

Le projet est fonctionnel et prêt à être déployé. Il permet aux clients de commander en ligne, aux administrateurs de gérer le catalogue et les commandes, et aux livreurs de suivre leurs livraisons.

---

**Développé par : KENGUE PEMBA Rodilène Sylviana**  
**Encadré par :** Professeurs du département Génie Informatique  
**Année académique :** 2025-2026