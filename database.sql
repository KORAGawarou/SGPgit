-- ============================================
-- BASE DE DONNÉES : GESTION DU PERSONNEL MAIRIE
-- ============================================

CREATE DATABASE IF NOT EXISTS mairie_gestion_personnel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mairie_personnel;

-- TABLE : SERVICES
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    description TEXT,
    chef_service INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- TABLE : POSTES
CREATE TABLE postes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    categorie ENUM('A','B','C') NOT NULL,
    grade VARCHAR(50),
    indice_base INT DEFAULT 0
);

-- TABLE : AGENTS
CREATE TABLE agents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(60) NOT NULL,
    prenoms VARCHAR(100) NOT NULL,
    date_naissance DATE NOT NULL,
    lieu_naissance VARCHAR(100),
    sexe ENUM('M','F') NOT NULL,
    nationalite VARCHAR(50) DEFAULT 'Béninoise',
    email VARCHAR(100),
    telephone VARCHAR(20),
    adresse TEXT,
    photo VARCHAR(255),
    service_id INT,
    poste_id INT,
    date_embauche DATE NOT NULL,
    type_contrat ENUM('CDI','CDD','Titulaire','Stagiaire') DEFAULT 'Titulaire',
    statut ENUM('Actif','Suspendu','Retraité','Démissionné') DEFAULT 'Actif',
    salaire_base DECIMAL(10,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
    FOREIGN KEY (poste_id) REFERENCES postes(id) ON DELETE SET NULL
);

-- TABLE : SALAIRES
CREATE TABLE salaires (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT NOT NULL,
    mois INT NOT NULL,
    annee INT NOT NULL,
    salaire_base DECIMAL(10,2) DEFAULT 0,
    indemnite_logement DECIMAL(10,2) DEFAULT 0,
    indemnite_transport DECIMAL(10,2) DEFAULT 0,
    prime_rendement DECIMAL(10,2) DEFAULT 0,
    autres_primes DECIMAL(10,2) DEFAULT 0,
    retenue_irpp DECIMAL(10,2) DEFAULT 0,
    retenue_cnss DECIMAL(10,2) DEFAULT 0,
    retenue_maladie DECIMAL(10,2) DEFAULT 0,
    autres_retenues DECIMAL(10,2) DEFAULT 0,
    date_paiement DATE,
    statut ENUM('En attente','Payé') DEFAULT 'En attente',
    observations TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_salaire (agent_id, mois, annee),
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE CASCADE
);

-- TABLE : ABSENCES
CREATE TABLE absences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT NOT NULL,
    type_absence ENUM('Maladie','Congé annuel','Congé maternité','Congé paternité','Formation','Mission','Sans solde','Autre') NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    motif TEXT,
    justificatif VARCHAR(255),
    statut ENUM('En attente','Approuvée','Refusée') DEFAULT 'En attente',
    approuve_par INT DEFAULT NULL,
    date_approbation DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE CASCADE
);

-- TABLE : CONGÉS
CREATE TABLE conges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT NOT NULL,
    annee INT NOT NULL,
    jours_droits INT DEFAULT 30,
    jours_pris INT DEFAULT 0,
    UNIQUE KEY unique_conge (agent_id, annee),
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE CASCADE
);

-- TABLE : PRÉSENCES
CREATE TABLE presences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT NOT NULL,
    date_presence DATE NOT NULL,
    heure_arrivee TIME,
    heure_depart TIME,
    statut ENUM('Présent','Absent','Retard','Mission','Congé') DEFAULT 'Présent',
    observations VARCHAR(255),
    UNIQUE KEY unique_presence (agent_id, date_presence),
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE CASCADE
);

-- TABLE : UTILISATEURS
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_complet VARCHAR(100) NOT NULL,
    login VARCHAR(50) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('Admin','RH','Superviseur') DEFAULT 'RH',
    actif TINYINT(1) DEFAULT 1,
    derniere_connexion DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- DONNÉES DE DÉMONSTRATION
-- ============================================

INSERT INTO services (nom, code, description) VALUES
('Direction Générale', 'DG', 'Direction et coordination générale'),
('Ressources Humaines', 'RH', 'Gestion du personnel'),
('Service Financier', 'SF', 'Budget et finances'),
('État Civil', 'EC', 'Actes administratifs'),
('Urbanisme', 'URB', 'Planification urbaine'),
('Hygiène et Assainissement', 'HA', 'Salubrité publique'),
('Travaux et Infrastructure', 'TI', 'Maintenance et travaux'),
('Affaires Sociales', 'AS', 'Services sociaux');

INSERT INTO postes (libelle, categorie, grade, indice_base) VALUES
('Secrétaire Général', 'A', 'Administrateur Civil', 650),
('Directeur de Service', 'A', 'Attaché Principal', 550),
('Chef de Service', 'A', 'Attaché d Administration', 450),
('Gestionnaire RH', 'B', 'Secrétaire d Administration', 350),
('Comptable', 'B', 'Agent Comptable', 320),
('Agent Administratif', 'B', 'Adjoint Administratif', 280),
('Technicien', 'B', 'Technicien Principal', 300),
('Agent d Exécution', 'C', 'Agent de Bureau', 220),
('Gardien', 'C', 'Agent de Surveillance', 200),
('Chauffeur', 'C', 'Conducteur', 210);

INSERT INTO agents (matricule, nom, prenoms, date_naissance, lieu_naissance, sexe, email, telephone, service_id, poste_id, date_embauche, type_contrat, salaire_base) VALUES
('M001', 'ADANNOU', 'Kossivi Jean-Marie', '1975-03-15', 'Cotonou', 'M', 'k.adannou@mairie.bj', '+229 97 11 22 33', 1, 1, '2000-01-15', 'Titulaire', 450000),
('M002', 'DOSSOU', 'Fatoumata Cécile', '1980-07-22', 'Porto-Novo', 'F', 'f.dossou@mairie.bj', '+229 96 44 55 66', 2, 2, '2005-03-01', 'Titulaire', 380000),
('M003', 'HOUNSOU', 'Arnaud Boris', '1985-11-10', 'Parakou', 'M', 'a.hounsou@mairie.bj', '+229 97 77 88 99', 3, 3, '2008-06-15', 'Titulaire', 320000),
('M004', 'KPAGNIHA', 'Aissatou Rosine', '1990-04-05', 'Abomey', 'F', 'a.kpagniha@mairie.bj', '+229 96 12 34 56', 2, 4, '2015-09-01', 'Titulaire', 250000),
('M005', 'AGBODJOGBE', 'Michel Hervé', '1983-08-18', 'Cotonou', 'M', 'm.agbodjogbe@mairie.bj', '+229 97 23 45 67', 3, 5, '2010-01-20', 'Titulaire', 270000),
('M006', 'TOVIHO', 'Clarisse Nadège', '1992-12-30', 'Lokossa', 'F', 'c.toviho@mairie.bj', '+229 96 34 56 78', 5, 6, '2018-04-10', 'CDD', 200000),
('M007', 'ZINSOU', 'Rodrigue Paul', '1978-06-25', 'Ouidah', 'M', 'r.zinsou@mairie.bj', '+229 97 45 67 89', 7, 7, '2003-11-15', 'Titulaire', 290000),
('M008', 'ALLAGBADA', 'Sophie Anastasie', '1995-02-14', 'Cotonou', 'F', 's.allagbada@mairie.bj', '+229 96 56 78 90', 6, 8, '2020-07-01', 'Stagiaire', 150000),
('M009', 'BOCCO', 'Emmanuel Constant', '1970-09-03', 'Natitingou', 'M', 'e.bocco@mairie.bj', '+229 97 67 89 01', 1, 9, '1998-05-10', 'Titulaire', 180000),
('M010', 'VIDAHO', 'Marcelline Hortense', '1988-01-20', 'Abomey-Calavi', 'F', 'm.vidaho@mairie.bj', '+229 96 78 90 12', 8, 3, '2012-10-05', 'Titulaire', 310000);

INSERT INTO conges (agent_id, annee, jours_droits, jours_pris) VALUES
(1,2026,30,12),(2,2026,30,5),(3,2026,30,20),(4,2026,30,0),
(5,2026,30,8),(6,2026,25,3),(7,2026,30,15),(8,2026,15,2),
(9,2026,30,25),(10,2026,30,10);

INSERT INTO absences (agent_id, type_absence, date_debut, date_fin, motif, statut) VALUES
(3,'Congé annuel','2026-02-01','2026-02-20','Congé annuel 2026','Approuvée'),
(2,'Maladie','2026-03-14','2026-03-18','Grippe saisonnière','Approuvée'),
(5,'Formation','2026-03-10','2026-03-12','Formation comptabilité publique','Approuvée'),
(6,'Maladie','2026-04-08','2026-04-10','Indisposition','En attente'),
(1,'Mission','2026-04-15','2026-04-17','Réunion inter-mairie Cotonou','Approuvée');

INSERT INTO salaires (agent_id, mois, annee, salaire_base, indemnite_logement, indemnite_transport, prime_rendement, retenue_irpp, retenue_cnss, statut) VALUES
(1,3,2026,450000,50000,15000,30000,45000,18000,'Payé'),
(2,3,2026,380000,40000,15000,25000,35000,15000,'Payé'),
(3,3,2026,320000,35000,15000,20000,28000,12500,'Payé'),
(4,3,2026,250000,25000,15000,15000,20000,10000,'Payé'),
(5,3,2026,270000,30000,15000,15000,22000,10500,'Payé'),
(6,3,2026,200000,20000,10000,0,15000,8000,'En attente'),
(7,3,2026,290000,30000,15000,18000,25000,11500,'Payé'),
(8,3,2026,150000,15000,10000,0,10000,6000,'En attente'),
(9,3,2026,180000,20000,10000,8000,12000,7000,'Payé'),
(10,3,2026,310000,35000,15000,20000,28000,12000,'Payé');

INSERT INTO presences (agent_id, date_presence, heure_arrivee, heure_depart, statut) VALUES
(1,'2026-04-21','07:45:00','17:00:00','Présent'),
(2,'2026-04-21','08:05:00','17:15:00','Présent'),
(3,'2026-04-21','08:30:00','17:00:00','Retard'),
(4,'2026-04-21','07:55:00','17:00:00','Présent'),
(5,'2026-04-21',NULL,NULL,'Absent'),
(6,'2026-04-21','08:00:00','17:00:00','Présent'),
(7,'2026-04-21','07:50:00','17:00:00','Présent'),
(8,'2026-04-21','08:15:00','17:00:00','Présent'),
(9,'2026-04-21',NULL,NULL,'Congé'),
(10,'2026-04-21','08:00:00','17:30:00','Présent');

INSERT INTO utilisateurs (nom_complet, login, mot_de_passe, role) VALUES
('Administrateur Système', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin'),
('Gestionnaire RH', 'rh', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'RH');
-- Mot de passe par défaut : password
