-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : dim. 14 juin 2026 à 18:26
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `rode_db`
--

-- --------------------------------------------------------

--
-- Structure de la table `adresses`
--

CREATE TABLE `adresses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `adresse_ligne1` varchar(255) NOT NULL,
  `adresse_ligne2` varchar(255) DEFAULT NULL,
  `ville` varchar(100) NOT NULL,
  `quartier` varchar(100) DEFAULT NULL,
  `code_postal` varchar(20) DEFAULT NULL,
  `est_principale` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `categories`
--

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `actif` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `categories`
--

INSERT INTO `categories` (`id`, `nom`, `slug`, `description`, `actif`, `created_at`) VALUES
(1, 'Fruits et Légumes', 'fruits-legumes', 'Produits frais du marché', 1, '2026-06-13 02:04:58'),
(2, 'Produits laitiers', 'produits-laitiers', 'Lait, fromages, yaourts', 1, '2026-06-13 02:04:58'),
(3, 'Viandes et Poissons', 'viandes-poissons', 'Viandes fraîches et poissons', 1, '2026-06-13 02:04:58'),
(4, 'Épicerie salée', 'epicerie-salee', 'Riz, pâtes, huiles, conserves', 1, '2026-06-13 02:04:58'),
(5, 'Boissons', 'boissons', 'Jus, eaux, sodas', 1, '2026-06-13 02:04:58'),
(6, 'Pains et Viennoiseries', 'pains-viennoiseries', 'Pain frais, croissants, baguettes', 1, '2026-06-13 02:04:58');

-- --------------------------------------------------------

--
-- Structure de la table `commandes`
--

CREATE TABLE `commandes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `adresse_id` bigint(20) UNSIGNED NOT NULL,
  `statut` enum('en_attente','confirmee','en_livraison','livree','annulee') DEFAULT 'en_attente',
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `commande_items`
--

CREATE TABLE `commande_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `commande_id` bigint(20) UNSIGNED NOT NULL,
  `produit_id` bigint(20) UNSIGNED NOT NULL,
  `quantite` int(10) UNSIGNED NOT NULL CHECK (`quantite` > 0),
  `prix_unitaire` decimal(10,2) NOT NULL CHECK (`prix_unitaire` >= 0),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déclencheurs `commande_items`
--
DELIMITER $$
CREATE TRIGGER `diminuer_stock_apres_commande` AFTER INSERT ON `commande_items` FOR EACH ROW BEGIN
    UPDATE produits 
    SET stock = stock - NEW.quantite
    WHERE id = NEW.produit_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `livraisons`
--

CREATE TABLE `livraisons` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `commande_id` bigint(20) UNSIGNED NOT NULL,
  `employe_id` bigint(20) UNSIGNED NOT NULL,
  `statut` enum('assignee','en_cours','terminee','retard') DEFAULT 'assignee',
  `date_depart` timestamp NULL DEFAULT NULL,
  `date_livraison` timestamp NULL DEFAULT NULL,
  `notes_livreur` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(191) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expire_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



--
-- Structure de la table `produits`
--

CREATE TABLE `produits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `categorie_id` bigint(20) UNSIGNED DEFAULT NULL,
  `nom` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `prix` decimal(10,2) NOT NULL CHECK (`prix` >= 0),
  `stock` int(10) UNSIGNED DEFAULT 0,
  `stock_alerte` int(10) UNSIGNED DEFAULT 5,
  `image` varchar(255) DEFAULT NULL,
  `actif` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(128) NOT NULL,
  `data` text NOT NULL,
  `last_accessed` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` text DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('client','employee','admin') DEFAULT 'client',
  `actif` tinyint(1) DEFAULT 1,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `nom`, `prenom`, `email`, `telephone`, `adresse`, `password`, `role`, `actif`, `email_verified_at`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'rode', 'sylviana', 'rode@gmail.com', '+242061234567', 'Grand marché, BCI P/N', '$2y$10$41c1JlcBaNduQ1sGpYQeGuGFR56lpNaeEsgL8AwBRODhu1IoJ1Ox.', 'admin', 1, '2026-06-13 02:04:58', NULL, '2026-06-13 02:04:58', '2026-06-13 18:49:00'),
(3, 'bless', 'jr', 'bless@gmail.com', '+242061234569', '', '$2y$10$o9u4oN7cLeytOjnk.gJmt.DLVR5m6rbKpSBiFvrSzjvdc1uoWsOCm', 'client', 1, '2026-06-13 02:04:58', NULL, '2026-06-13 02:04:58', '2026-06-14 16:15:57'),
(6, 'boulou', 'lovely', 'lovely@gmail.com', '+242061234569', 'tchystere', '$2y$10$vgc8Ya8eCqQ9anwuLgfxg.dOYiRGmLcEMXH77M2SROE1foKWlK.JO', 'client', 1, NULL, NULL, '2026-06-14 08:08:18', '2026-06-14 08:08:18'),
(7, 'Rey', 'Chancy', 'chancy.rey@gmail.com', '+242061234567', 'Pointe-Noire', '$2y$10$QPVArDeDYruodd6wwUD2IOzTwHO4wWgapWOrvGZ.AHRvZVS1o2hgu', 'employee', 1, NULL, NULL, '2026-06-14 15:23:35', '2026-06-14 16:20:15');

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `v_commandes_recentes`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `v_commandes_recentes` (
`id` bigint(20) unsigned
,`user_id` bigint(20) unsigned
,`client_nom` varchar(201)
,`total` decimal(10,2)
,`statut` enum('en_attente','confirmee','en_livraison','livree','annulee')
,`created_at` timestamp
,`updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `v_produits_stock_critique`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `v_produits_stock_critique` (
`id` bigint(20) unsigned
,`nom` varchar(200)
,`stock` int(10) unsigned
,`stock_alerte` int(10) unsigned
,`categorie` varchar(100)
,`statut_stock` varchar(9)
);

-- --------------------------------------------------------

--
-- Structure de la vue `v_commandes_recentes`
--
DROP TABLE IF EXISTS `v_commandes_recentes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_commandes_recentes`  AS SELECT `c`.`id` AS `id`, `c`.`user_id` AS `user_id`, concat(`u`.`prenom`,' ',`u`.`nom`) AS `client_nom`, `c`.`total` AS `total`, `c`.`statut` AS `statut`, `c`.`created_at` AS `created_at`, `c`.`updated_at` AS `updated_at` FROM (`commandes` `c` join `users` `u` on(`c`.`user_id` = `u`.`id`)) ORDER BY `c`.`created_at` DESC LIMIT 0, 50 ;

-- --------------------------------------------------------

--
-- Structure de la vue `v_produits_stock_critique`
--
DROP TABLE IF EXISTS `v_produits_stock_critique`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_produits_stock_critique`  AS SELECT `p`.`id` AS `id`, `p`.`nom` AS `nom`, `p`.`stock` AS `stock`, `p`.`stock_alerte` AS `stock_alerte`, `cat`.`nom` AS `categorie`, CASE WHEN `p`.`stock` = 0 THEN 'RUPTURE' WHEN `p`.`stock` <= `p`.`stock_alerte` THEN 'STOCK BAS' ELSE 'OK' END AS `statut_stock` FROM (`produits` `p` left join `categories` `cat` on(`p`.`categorie_id` = `cat`.`id`)) WHERE `p`.`stock` <= `p`.`stock_alerte` ORDER BY `p`.`stock` ASC ;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `adresses`
--
ALTER TABLE `adresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Index pour la table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_slug` (`slug`);

--
-- Index pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `adresse_id` (`adresse_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_statut` (`statut`),
  ADD KEY `idx_created` (`created_at`);

--
-- Index pour la table `commande_items`
--
ALTER TABLE `commande_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_commande_produit` (`commande_id`,`produit_id`),
  ADD KEY `produit_id` (`produit_id`),
  ADD KEY `idx_commande` (`commande_id`);

--
-- Index pour la table `livraisons`
--
ALTER TABLE `livraisons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_commande` (`commande_id`),
  ADD KEY `idx_employe` (`employe_id`),
  ADD KEY `idx_statut` (`statut`);

--
-- Index pour la table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_expire` (`expire_at`);

--
-- Index pour la table `produits`
--
ALTER TABLE `produits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_categorie` (`categorie_id`),
  ADD KEY `idx_actif` (`actif`),
  ADD KEY `idx_stock` (`stock`);

--
-- Index pour la table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_last_accessed` (`last_accessed`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `adresses`
--
ALTER TABLE `adresses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `commandes`
--
ALTER TABLE `commandes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `commande_items`
--
ALTER TABLE `commande_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `livraisons`
--
ALTER TABLE `livraisons`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `produits`
--
ALTER TABLE `produits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `adresses`
--
ALTER TABLE `adresses`
  ADD CONSTRAINT `adresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD CONSTRAINT `commandes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `commandes_ibfk_2` FOREIGN KEY (`adresse_id`) REFERENCES `adresses` (`id`);

--
-- Contraintes pour la table `commande_items`
--
ALTER TABLE `commande_items`
  ADD CONSTRAINT `commande_items_ibfk_1` FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `commande_items_ibfk_2` FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`);

--
-- Contraintes pour la table `livraisons`
--
ALTER TABLE `livraisons`
  ADD CONSTRAINT `fk_livraisons_commande` FOREIGN KEY (`commande_id`) REFERENCES `commandes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_livraisons_employe` FOREIGN KEY (`employe_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `produits`
--
ALTER TABLE `produits`
  ADD CONSTRAINT `produits_ibfk_1` FOREIGN KEY (`categorie_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
