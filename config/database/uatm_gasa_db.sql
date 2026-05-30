-- ═══════════════════════════════════════════════════════════════════
--  UATM GASA FORMATION — uatm_gasa_db.sql
--  Script de création complète de la base de données
--  Importez ce fichier dans phpMyAdmin :
--  Onglet "Importer" → choisir ce fichier → Exécuter
-- ═══════════════════════════════════════════════════════════════════

-- Créer et sélectionner la base de données
CREATE DATABASE IF NOT EXISTS `uatm_gasa_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `uatm_gasa_db`;

-- ───────────────────────────────────────────────
--  TABLE : demandes_inscription
--  Stocke les demandes du formulaire de contact
-- ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `demandes_inscription` (
  `id`          INT          UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom`         VARCHAR(100) NOT NULL,
  `prenom`      VARCHAR(100) NOT NULL,
  `email`       VARCHAR(180) NOT NULL,
  `telephone`   VARCHAR(30)  NOT NULL,
  `filiere`     VARCHAR(150) DEFAULT NULL,
  `niveau`      VARCHAR(80)  DEFAULT NULL,
  `message`     TEXT         DEFAULT NULL,
  `statut`      ENUM('nouveau','en_cours','traite','rejete')
                NOT NULL DEFAULT 'nouveau',
  `ip_address`  VARCHAR(45)  DEFAULT NULL  COMMENT 'IPv4 ou IPv6',
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_email`      (`email`),
  INDEX `idx_statut`     (`statut`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_filiere`    (`filiere`(50))
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Demandes de pré-inscription reçues via le formulaire web';


-- ───────────────────────────────────────────────
--  TABLE : facultes
--  Gestion dynamique des facultés
-- ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `facultes` (
  `id`          INT         UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`        VARCHAR(20) NOT NULL UNIQUE COMMENT 'Ex: UFR-ST, IPST',
  `nom`         VARCHAR(200) NOT NULL,
  `description` TEXT,
  `icone`       VARCHAR(80)  DEFAULT 'fas fa-university',
  `actif`       TINYINT(1)   NOT NULL DEFAULT 1,
  `ordre`       SMALLINT     NOT NULL DEFAULT 0,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ───────────────────────────────────────────────
--  TABLE : filieres
--  Filières par faculté
-- ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `filieres` (
  `id`          INT         UNSIGNED NOT NULL AUTO_INCREMENT,
  `faculte_id`  INT         UNSIGNED NOT NULL,
  `nom`         VARCHAR(200) NOT NULL,
  `code`        VARCHAR(20)  DEFAULT NULL COMMENT 'Ex: SIL, RIT',
  `description` TEXT,
  `diplomes`    VARCHAR(100) DEFAULT NULL COMMENT 'Ex: Licence, Master',
  `duree`       VARCHAR(50)  DEFAULT NULL COMMENT 'Ex: 3 ans',
  `actif`       TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`faculte_id`) REFERENCES `facultes`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX `idx_faculte` (`faculte_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ───────────────────────────────────────────────
--  TABLE : actualites
--  Articles d'actualités du site
-- ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `actualites` (
  `id`          INT          UNSIGNED NOT NULL AUTO_INCREMENT,
  `titre`       VARCHAR(300) NOT NULL,
  `contenu`     LONGTEXT,
  `extrait`     TEXT         COMMENT 'Résumé court pour la liste',
  `categorie`   ENUM('Événement','Formation','Institutionnel','Récompense','Autre')
                NOT NULL DEFAULT 'Autre',
  `image_url`   VARCHAR(500) DEFAULT NULL,
  `lien_url`    VARCHAR(500) DEFAULT NULL,
  `publie`      TINYINT(1)   NOT NULL DEFAULT 1,
  `date_pub`    DATE         NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_publie`   (`publie`),
  INDEX `idx_date_pub` (`date_pub`),
  INDEX `idx_categorie`(`categorie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ───────────────────────────────────────────────
--  TABLE : admins
--  Comptes d'administration du tableau de bord
-- ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `admins` (
  `id`            INT          UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom`           VARCHAR(100) NOT NULL,
  `prenom`        VARCHAR(100) NOT NULL,
  `email`         VARCHAR(180) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('superadmin','admin','lecteur') NOT NULL DEFAULT 'admin',
  `dernier_login` DATETIME     DEFAULT NULL,
  `actif`         TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ───────────────────────────────────────────────
--  TABLE : rate_limit
--  Limitation des soumissions par IP
-- ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `rate_limit` (
  `ip_address`  VARCHAR(45)  NOT NULL,
  `compteur`    SMALLINT     UNSIGNED NOT NULL DEFAULT 1,
  `fenetre_fin` DATETIME     NOT NULL,
  PRIMARY KEY (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ═══════════════════════════════════════════════
--  DONNÉES DE DÉMARRAGE (seed)
-- ═══════════════════════════════════════════════

-- Facultés
INSERT INTO `facultes` (`code`, `nom`, `description`, `icone`, `ordre`) VALUES
('UFR-ST',  'UFR Sciences & Techniques',             'Ingénieurs, techniciens et développeurs spécialisés dans les technologies avancées.', 'fas fa-microchip',       1),
('UFR-SA',  'UFR Sciences Agronomiques',             'Agronomes, vétérinaires et experts en développement agricole durable.',               'fas fa-leaf',             2),
('UFR-SEG', 'UFR Sciences Économiques & Gestion',    'Managers, comptables, banquiers et entrepreneurs du continent africain.',             'fas fa-chart-line',       3),
('UFR-SJP', 'UFR Sciences Juridiques & Politiques',  'Juristes, diplomates et experts en droit des affaires et relations internationales.', 'fas fa-balance-scale',    4),
('IPST',    'IPST — Institut Professionnel Sciences & Technologies', 'Formation BTS pratique et certifiante dès BAC+2.',                    'fas fa-tools',            5);

-- Filières
INSERT INTO `filieres` (`faculte_id`, `nom`, `code`, `diplomes`, `duree`) VALUES
(1, 'Systèmes Informatiques & Logiciels',       'SIL', 'Licence, Master, Ingénieur', '3 à 5 ans'),
(1, 'Réseaux Informatiques & Télécoms',         'RIT', 'Licence, Master, Ingénieur', '3 à 5 ans'),
(1, 'Systèmes Industriels & Électronique',      'SI',  'Licence, Master, Ingénieur', '3 à 5 ans'),
(1, 'Biotechnologie',                           'BIO', 'Licence, Master',            '3 à 5 ans'),
(1, 'Énergie Renouvelable',                     'ER',  'Licence, Master',            '3 à 5 ans'),
(2, 'Production Végétale',                      'PV',  'Licence, Master, Ingénieur', '3 à 5 ans'),
(2, 'Production Animale & Élevage',             'PA',  'Licence, Master, Ingénieur', '3 à 5 ans'),
(2, 'Agroalimentaire',                          'AA',  'Licence, Master',            '3 à 5 ans'),
(2, 'Agrobusiness & Développement Rural',       'ADR', 'Licence, Master',            '3 à 5 ans'),
(3, 'Banque, Finance & Assurance',              'BFA', 'Licence, Master',            '3 à 5 ans'),
(3, 'Comptabilité & Gestion',                   'CG',  'Licence, Master',            '3 à 5 ans'),
(3, 'Marketing & Commerce',                     'MC',  'Licence, Master',            '3 à 5 ans'),
(3, 'Administration des Entreprises',           'AE',  'Licence, Master',            '3 à 5 ans'),
(3, 'Gestion des Projets',                      'GP',  'Licence, Master',            '3 à 5 ans'),
(4, 'Droit des Affaires',                       'DA',  'Licence, Master',            '3 à 5 ans'),
(4, 'Droit du Commerce Électronique',           'DCE', 'Licence, Master',            '3 à 5 ans'),
(4, 'Relations Internationales',                'RI',  'Licence, Master',            '3 à 5 ans'),
(4, 'Communication',                            'COM', 'Licence, Master',            '3 à 5 ans'),
(5, 'BTS Électronique',                         'EL',  'BTS',                        '2 ans'),
(5, 'BTS Informatique de Gestion',              'IG',  'BTS',                        '2 ans'),
(5, 'BTS Automatisme Industriel',               'AI',  'BTS',                        '2 ans'),
(5, 'BTS Télécommunications',                   'TC',  'BTS',                        '2 ans');

-- Actualités
INSERT INTO `actualites` (`titre`, `extrait`, `categorie`, `image_url`, `lien_url`, `publie`, `date_pub`) VALUES
(
  'Séminaire national sur l\'enseignement par études de cas',
  'L\'UATM GASA Formation a accueilli à son siège de Gbégamey un séminaire de formation réunissant des enseignants des universités publiques et privées du Bénin.',
  'Événement',
  'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=900&q=80',
  'https://uatm-gasa.com',
  1, '2025-07-30'
),
(
  'Nouvelles filières dès la rentrée 2025-2026',
  'L\'UATM annonce l\'ouverture de nouvelles filières pour la rentrée prochaine, élargissant son offre dans les sciences et technologies.',
  'Formation',
  'https://images.unsplash.com/photo-1531482615713-2afd69097998?w=600&q=80',
  'https://uatm-gasa.com',
  1, '2025-07-27'
),
(
  'La ministre Eléonore Yayi Ladékan en visite à l\'UATM',
  'La ministre de l\'Enseignement Supérieur a visité les locaux et salué le dispositif innovant de l\'UATM, aligné sur le programme d\'actions du gouvernement.',
  'Institutionnel',
  'https://images.unsplash.com/photo-1606761568499-6d2451b23c66?w=600&q=80',
  'https://uatm-gasa.com/visite-du-mesrs/',
  1, '2023-06-08'
),
(
  '1er de la CEDEAO à HUAWEI ICT Competition',
  'Badarou Youssouf, étudiant Master RIT, remporte la 1ère place de la CEDEAO au concours HUAWEI ICT Competition Track Network.',
  'Récompense',
  'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600&q=80',
  'https://uatm-gasa.com',
  1, '2022-11-01'
);

-- Compte admin par défaut
-- Mot de passe : Admin@UATM2025  (hashé avec password_hash)
-- ⚠️ CHANGER ce mot de passe immédiatement après installation !
INSERT INTO `admins` (`nom`, `prenom`, `email`, `password_hash`, `role`) VALUES
(
  'AYI',
  'Théophane',
  'admin@uatm-gasa.com',
  '$2y$12$YzN8kZfL1eWjQ3Pz9Dx2geRqVmT4sXuC8oN5bA7wL0hK6dIvJ1a.e',
  'superadmin'
);

-- ═══════════════════════════════════════════════
--  VUES UTILES
-- ═══════════════════════════════════════════════

-- Vue : statistiques des demandes par filière
CREATE OR REPLACE VIEW `v_stats_filieres` AS
SELECT
  filiere,
  COUNT(*)                                           AS total_demandes,
  SUM(statut = 'nouveau')                            AS nouvelles,
  SUM(statut = 'en_cours')                           AS en_cours,
  SUM(statut = 'traite')                             AS traitees,
  SUM(statut = 'rejete')                             AS rejetees,
  MIN(created_at)                                    AS premiere_demande,
  MAX(created_at)                                    AS derniere_demande
FROM `demandes_inscription`
GROUP BY `filiere`
ORDER BY total_demandes DESC;

-- Vue : demandes récentes (dernières 30 jours)
CREATE OR REPLACE VIEW `v_demandes_recentes` AS
SELECT
  id, nom, prenom, email, telephone,
  filiere, niveau, statut, created_at
FROM `demandes_inscription`
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
ORDER BY created_at DESC;

-- Vue : dashboard résumé
CREATE OR REPLACE VIEW `v_dashboard` AS
SELECT
  (SELECT COUNT(*) FROM demandes_inscription)                          AS total_demandes,
  (SELECT COUNT(*) FROM demandes_inscription WHERE statut='nouveau')   AS demandes_nouvelles,
  (SELECT COUNT(*) FROM demandes_inscription
   WHERE DATE(created_at) = CURDATE())                                 AS demandes_aujourd_hui,
  (SELECT COUNT(*) FROM filieres WHERE actif=1)                        AS nb_filieres,
  (SELECT COUNT(*) FROM actualites WHERE publie=1)                     AS nb_actualites;


-- ═══════════════════════════════════════════════
--  PROCÉDURES STOCKÉES
-- ═══════════════════════════════════════════════
DELIMITER //

-- Changer le statut d'une demande
CREATE PROCEDURE IF NOT EXISTS `changer_statut_demande`(
  IN p_id     INT UNSIGNED,
  IN p_statut ENUM('nouveau','en_cours','traite','rejete')
)
BEGIN
  UPDATE demandes_inscription
  SET statut = p_statut, updated_at = NOW()
  WHERE id = p_id;
  SELECT ROW_COUNT() AS lignes_affectees;
END//

-- Supprimer les entrées rate_limit expirées
CREATE PROCEDURE IF NOT EXISTS `nettoyer_rate_limit`()
BEGIN
  DELETE FROM rate_limit WHERE fenetre_fin < NOW();
  SELECT ROW_COUNT() AS lignes_supprimees;
END//

DELIMITER ;

-- ═══════════════════════════════════════════════
--  VÉRIFICATION FINALE
-- ═══════════════════════════════════════════════
SELECT 'Tables créées:' AS Info;
SHOW TABLES;

SELECT 'Facultés insérées:' AS Info;
SELECT id, code, nom FROM facultes ORDER BY ordre;

SELECT 'Filières insérées:' AS Info;
SELECT f.id, fc.code AS faculte, f.nom, f.code AS filiere FROM filieres f
JOIN facultes fc ON fc.id = f.faculte_id
ORDER BY fc.ordre, f.id;

SELECT 'Base de données UATM GASA prête !' AS Résultat;