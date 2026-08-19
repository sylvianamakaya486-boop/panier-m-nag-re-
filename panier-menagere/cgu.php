<?php
session_start();

// Fonction pour rediriger vers le bon espace
function redirectToDashboard() {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    $role = $_SESSION['user_role'] ?? 'client';
    
    switch($role) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'client':
            header("Location: client/dashboard.php");
            break;
        default:
            break;
    }
    exit();
}

// Si l'utilisateur clique sur "Retour à mon espace", on redirige
if (isset($_GET['action']) && $_GET['action'] === 'dashboard') {
    redirectToDashboard();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conditions Générales d'Utilisation - Panier de la Ménagère</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .cgu-header {
            background: linear-gradient(135deg, #2c7da0 0%, #61a5c2 100%);
            color: white;
            padding: 60px 0;
            text-align: center;
        }
        .cgu-content {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-top: -30px;
            margin-bottom: 50px;
        }
        .cgu-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .cgu-section h3 {
            color: #2c7da0;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .cgu-section h4 {
            color: #2d3e50;
            margin-top: 20px;
            margin-bottom: 15px;
            font-weight: 500;
        }
        .cgu-section p, .cgu-section li {
            color: #555;
            line-height: 1.8;
        }
        .btn-back {
            background-color: #2c7da0;
            color: white;
            border-radius: 50px;
            padding: 10px 30px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-back:hover {
            background-color: #1f5e7e;
            color: white;
            transform: translateY(-2px);
        }
        .btn-outline-secondary {
            border: 1px solid #6c757d;
            color: #6c757d;
            border-radius: 50px;
            padding: 10px 30px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-outline-secondary:hover {
            background-color: #6c757d;
            color: white;
        }
        .legal-badge {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
            text-align: center;
            font-size: 0.9rem;
            color: #6c757d;
        }
        .table-of-contents {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .table-of-contents a {
            text-decoration: none;
            color: #2c7da0;
            display: inline-block;
            margin: 5px 10px;
        }
        .table-of-contents a:hover {
            text-decoration: underline;
        }
        .user-info {
            background-color: #e8f4f8;
            padding: 10px 20px;
            border-radius: 30px;
            font-size: 0.85rem;
        }
        .user-info i {
            margin-right: 5px;
        }
    </style>
</head>
<body>

<!-- Header simplifié -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-shopping-basket"></i> Panier Ménagère
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <span class="navbar-text text-light me-2">
                            <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur') ?>
                        </span>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="auth/logout.php">Déconnexion</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="auth/login.php">Connexion</a></li>
                    <li class="nav-item"><a class="nav-link" href="auth/register.php">Inscription</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Header CGU -->
<div class="cgu-header">
    <div class="container">
        <h1 class="display-5 fw-bold">Conditions Générales d'Utilisation</h1>
        <p class="lead">Date de dernière mise à jour : Avril 2026</p>
        <p>Veuillez lire attentivement ces conditions avant d'utiliser nos services</p>
    </div>
</div>

<div class="container">
    <div class="cgu-content">
        
        <!-- Affichage du rôle connecté -->
        <?php if(isset($_SESSION['user_id'])): ?>
        <div class="alert alert-info text-center mb-4">
            <i class="fas fa-info-circle"></i> Vous êtes connecté en tant que 
            <strong>
                <?php 
                $role = $_SESSION['user_role'] ?? 'client';
                switch($role) {
                    case 'admin': echo '<i class="fas fa-crown"></i> Administrateur'; break;
                    case 'employee': echo '<i class="fas fa-truck"></i> Livreur'; break;
                    default: echo '<i class="fas fa-user"></i> Client';
                }
                ?>
            </strong>
            - <?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>
        </div>
        <?php endif; ?>
        
        <!-- Table des matières -->
        <div class="table-of-contents">
            <strong><i class="fas fa-list"></i> Sommaire :</strong><br>
            <a href="#article1">1. Préambule</a>
            <a href="#article2">2. Définitions</a>
            <a href="#article3">3. Accès à la plateforme</a>
            <a href="#article4">4. Inscription et compte utilisateur</a>
            <a href="#article5">5. Commandes</a>
            <a href="#article6">6. Prix et paiement</a>
            <a href="#article7">7. Livraison</a>
            <a href="#article8">8. Droit de rétractation</a>
            <a href="#article9">9. Responsabilités</a>
            <a href="#article10">10. Propriété intellectuelle</a>
            <a href="#article11">11. Protection des données</a>
            <a href="#article12">12. Modification des CGU</a>
            <a href="#article13">13. Droit applicable</a>
        </div>

        <!-- Article 1 -->
        <div id="article1" class="cgu-section">
            <h3>Article 1 : Préambule</h3>
            <p>Les présentes Conditions Générales d'Utilisation (ci-après dénommées "CGU") régissent l'accès et l'utilisation de la plateforme en ligne "Panier de la Ménagère", éditée par la société <strong>Emma+</strong>, située au Grand marché, BCI P/N.</p>
            <p>La plateforme permet aux utilisateurs de commander des produits alimentaires et autres articles en ligne, avec une livraison à domicile assurée par les employés d'Emma+.</p>
            <p>L'utilisation de la plateforme implique l'acceptation pleine et entière des présentes CGU par l'utilisateur.</p>
        </div>

        <!-- Article 2 -->
        <div id="article2" class="cgu-section">
            <h3>Article 2 : Définitions</h3>
            <p>Dans le cadre des présentes CGU, les termes suivants sont définis comme suit :</p>
            <ul>
                <li><strong>"Plateforme"</strong> : désigne le site web "Panier de la Ménagère".</li>
                <li><strong>"Client"</strong> : désigne toute personne physique majeure, utilisatrice de la plateforme et ayant créé un compte.</li>
                <li><strong>"Administrateur"</strong> : désigne le personnel d'Emma+ responsable de la gestion de la plateforme.</li>
                <li><strong>"Employé livreur"</strong> : désigne le personnel d'Emma+ chargé d'effectuer les livraisons.</li>
                <li><strong>"Commande"</strong> : désigne l'acte par lequel un client sélectionne des produits et les valide pour achat.</li>
                <li><strong>"Produit"</strong> : désigne tout article proposé à la vente sur la plateforme.</li>
            </ul>
        </div>

        <!-- Article 3 -->
        <div id="article3" class="cgu-section">
            <h3>Article 3 : Accès à la plateforme</h3>
            <p>La plateforme est accessible gratuitement à tout utilisateur disposant d'un accès à internet. Tous les coûts liés à l'accès (matériel, logiciels, connexion internet) sont à la charge exclusive de l'utilisateur.</p>
            <p>Emma+ se réserve le droit de modifier, suspendre ou interrompre à tout moment l'accès à tout ou partie de la plateforme, sans préavis, notamment pour des raisons de maintenance, de mise à jour ou de force majeure.</p>
            <p>L'accès à certaines fonctionnalités (passage de commande, historique, etc.) nécessite la création d'un compte client.</p>
        </div>

        <!-- Article 4 -->
        <div id="article4" class="cgu-section">
            <h3>Article 4 : Inscription et compte utilisateur</h3>
            <h4>4.1 Création du compte</h4>
            <p>Pour créer un compte, le client doit fournir des informations exactes, complètes et à jour : nom, prénom, adresse email valide, numéro de téléphone, adresse de livraison, et un mot de passe sécurisé.</p>
            <p>Le client est responsable de la confidentialité de ses identifiants de connexion. Toute action réalisée depuis son compte lui sera attribuée.</p>
            
            <h4>4.2 Vérification du compte</h4>
            <p>Emma+ se réserve le droit de vérifier la validité des informations fournies et de suspendre tout compte présentant des informations inexactes ou frauduleuses.</p>
            
            <h4>4.3 Suppression du compte</h4>
            <p>Le client peut à tout moment demander la suppression de son compte en contactant le support. Emma+ peut également supprimer un compte en cas de violation des présentes CGU.</p>
        </div>

        <!-- Article 5 -->
        <div id="article5" class="cgu-section">
            <h3>Article 5 : Commandes</h3>
            <h4>5.1 Passation de commande</h4>
            <p>Le client connecté peut parcourir le catalogue, ajouter des produits à son panier, et valider sa commande en choisissant son adresse de livraison. La commande est alors enregistrée avec le statut "en attente".</p>
            
            <h4>5.2 Validation de la commande</h4>
            <p>L'administrateur vérifie la disponibilité des produits en stock. Si les produits sont disponibles, la commande est confirmée (statut "confirmée"). Dans le cas contraire, le client en est informé et peut modifier sa commande.</p>
            
            <h4>5.3 Annulation de commande</h4>
            <p>Le client peut annuler sa commande tant qu'elle n'a pas le statut "confirmée". Passé ce délai, l'annulation est à la discrétion d'Emma+.</p>
        </div>

        <!-- Article 6 -->
        <div id="article6" class="cgu-section">
            <h3>Article 6 : Prix et paiement</h3>
            <h4>6.1 Prix</h4>
            <p>Les prix des produits sont indiqués en Francs CFA (FCFA), toutes taxes comprises (TTC). Emma+ se réserve le droit de modifier ses prix à tout moment, les produits étant facturés sur la base des tarifs en vigueur au moment de la validation de la commande.</p>
            
            <h4>6.2 Paiement</h4>
            <p>Le paiement s'effectue en ligne par carte bancaire ou à la livraison en espèces (selon les options disponibles). Les transactions sont sécurisées conformément aux normes en vigueur.</p>
        </div>

        <!-- Article 7 -->
        <div id="article7" class="cgu-section">
            <h3>Article 7 : Livraison</h3>
            <p>La livraison est assurée par les employés d'Emma+. Les délais de livraison sont indiqués lors de la validation de la commande et peuvent varier selon la zone géographique et la disponibilité des produits.</p>
            <p>Le client doit être présent à l'adresse de livraison ou désigner une personne habilitée à réceptionner la commande. En cas d'absence, le client sera contacté pour convenir d'une nouvelle date de livraison.</p>
            <p>Les frais de livraison sont calculés en fonction du montant de la commande et de la zone de livraison, et sont indiqués avant validation de la commande.</p>
        </div>

        <!-- Article 8 -->
        <div id="article8" class="cgu-section">
            <h3>Article 8 : Droit de rétractation</h3>
            <p>Conformément à la réglementation en vigueur, le client dispose d'un délai de 10 jours à compter de la réception de sa commande pour exercer son droit de rétractation, sans avoir à justifier de motifs ni à payer de pénalités.</p>
            <p>Les produits périssables (fruits, légumes, produits frais) ne peuvent faire l'objet d'un droit de rétractation pour des raisons d'hygiène et de sécurité.</p>
            <p>Pour exercer ce droit, le client doit contacter le service client et retourner les produits dans leur état d'origine, aux frais d'Emma+ en cas de défaut.</p>
        </div>

        <!-- Article 9 -->
        <div id="article9" class="cgu-section">
            <h3>Article 9 : Responsabilités</h3>
            <h4>9.1 Responsabilité d'Emma+</h4>
            <p>Emma+ s'engage à fournir des produits de qualité et à livrer les commandes dans les meilleurs délais. Cependant, Emma+ ne saurait être tenue responsable des retards de livraison dus à des cas de force majeure (grèves, catastrophes naturelles, pandémies, etc.) ou à des circonstances indépendantes de sa volonté.</p>
            <p>La responsabilité d'Emma+ est limitée au montant total de la commande. En aucun cas, Emma+ ne pourra être tenue responsable des dommages indirects (perte de bénéfices, préjudice commercial, etc.).</p>
            
            <h4>9.2 Responsabilité du client</h4>
            <p>Le client est responsable de l'exactitude des informations fournies lors de la commande (adresse, coordonnées). Toute erreur de saisie engage la responsabilité du client.</p>
        </div>

        <!-- Article 10 -->
        <div id="article10" class="cgu-section">
            <h3>Article 10 : Propriété intellectuelle</h3>
            <p>Tous les éléments de la plateforme (textes, images, logos, codes sources, etc.) sont la propriété exclusive d'Emma+ ou de ses partenaires et sont protégés par le droit d'auteur et les droits de propriété intellectuelle.</p>
            <p>Toute reproduction, représentation, modification, publication ou adaptation de tout ou partie des éléments de la plateforme est interdite sans l'autorisation préalable écrite d'Emma+.</p>
        </div>

        <!-- Article 11 -->
        <div id="article11" class="cgu-section">
            <h3>Article 11 : Protection des données personnelles</h3>
            <p>Emma+ collecte et traite les données personnelles des clients conformément au Règlement Général sur la Protection des Données (RGPD) et à la loi Informatique et Libertés.</p>
            <p>Les données collectées (nom, prénom, email, adresse, téléphone) sont nécessaires à la gestion des commandes et des livraisons. Le client dispose d'un droit d'accès, de rectification, de suppression et d'opposition au traitement de ses données.</p>
            <p>Pour exercer ces droits, le client peut contacter Emma+ à l'adresse : support@panier-menagere.com</p>
            <p>Aucune donnée personnelle n'est cédée à des tiers à des fins commerciales sans le consentement exprès du client.</p>
        </div>

        <!-- Article 12 -->
        <div id="article12" class="cgu-section">
            <h3>Article 12 : Modification des CGU</h3>
            <p>Emma+ se réserve le droit de modifier les présentes CGU à tout moment. Les modifications entrent en vigueur dès leur publication sur la plateforme.</p>
            <p>Le client est invité à consulter régulièrement les CGU pour prendre connaissance des éventuelles modifications. L'utilisation continue de la plateforme après modification vaut acceptation des nouvelles CGU.</p>
        </div>

        <!-- Article 13 -->
        <div id="article13" class="cgu-section">
            <h3>Article 13 : Droit applicable et juridiction compétente</h3>
            <p>Les présentes CGU sont régies par le droit congolais. En cas de litige, une solution amiable sera recherchée avant toute action judiciaire.</p>
            <p>À défaut d'accord amiable, tout litige relatif à l'interprétation ou à l'exécution des présentes CGU sera soumis aux tribunaux compétents de Brazzaville.</p>
        </div>

        <!-- Mentions légales -->
        <div class="legal-badge">
            <p><strong>Contact :</strong> support@panier-menagere.com | <strong>Téléphone :</strong> +242 06 410 65 21 / 05 646 51 36</p>
            <p><strong>Emma+</strong> - Grand marché, BCI P/N - RCS 2005 - TVA 18</p>
            <p><i class="fas fa-shield-alt"></i> Hébergement : INFINITY FREE - Grand marché</p>
        </div>

        <!-- Boutons d'action -->
        <div class="text-center mt-4">
            <?php if(isset($_SESSION['user_id'])): ?>
                <?php 
                $dashboard_link = '';
                $role = $_SESSION['user_role'] ?? 'client';
                switch($role) {
                    case 'admin':
                        $dashboard_link = 'admin/dashboard.php';
                        $dashboard_text = 'Tableau de bord Admin';
                        break;
                    case 'client':
                        $dashboard_link = 'client/dashboard.php';
                        $dashboard_text = 'Mon espace client';
                        break;
                    default:
                        //$dashboard_link = 'employee/dashboard.php';
                        $dashboard_text = 'Mes livraisons';
                        break;
                }
                ?>
                <a href="<?= $dashboard_link ?>" class="btn btn-back me-2">
                    <i class="fas fa-home"></i> <?= $dashboard_text ?>
                </a>
                <a href="auth/logout.php" class="btn btn-outline-secondary">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            <?php else: ?>
                <a href="auth/register.php" class="btn btn-back me-2">
                    <i class="fas fa-user-plus"></i> J'accepte et je m'inscris
                </a>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Retour à l'accueil
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Footer -->
<footer style="background-color: #2d3e50; color: white; padding: 30px 0; margin-top: 30px;">
    <div class="container text-center">
        <p class="mb-0">&copy; 2026 Panier de la Ménagère - Emma+ | Tous droits réservés</p>
        <small>Conditions Générales d'Utilisation - Version 1.0</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>