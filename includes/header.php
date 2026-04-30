<?php ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Gestion du Personnel' ?> — Mairie</title>
    <link rel="stylesheet" href="<?= $base ?? '../' ?>css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Source+Sans+3:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="app-wrapper">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon"><i class="fas fa-landmark"></i></div>
            <div class="brand-text">
                <span class="brand-title">MAIRIE</span>
                <span class="brand-sub">Gestion du Personnel</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">
                <span class="nav-label">PRINCIPAL</span>
                <a href="<?= $base ?? '../' ?>pages/dashboard.php" class="nav-item <?= ($activePage ?? '') === 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-chart-pie"></i><span>Tableau de bord</span>
                </a>
            </div>

            <div class="nav-section">
                <span class="nav-label">AGENTS</span>
                <a href="<?= $base ?? '../' ?>pages/agents.php" class="nav-item <?= ($activePage ?? '') === 'agents' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i><span>Liste des agents</span>
                </a>
                <a href="<?= $base ?? '../' ?>pages/agent_add.php" class="nav-item <?= ($activePage ?? '') === 'agent_add' ? 'active' : '' ?>">
                    <i class="fas fa-user-plus"></i><span>Ajouter un agent</span>
                </a>
                <a href="<?= $base ?? '../' ?>pages/services.php" class="nav-item <?= ($activePage ?? '') === 'services' ? 'active' : '' ?>">
                    <i class="fas fa-sitemap"></i><span>Services</span>
                </a>
            </div>

            <div class="nav-section">
                <span class="nav-label">SUIVI</span>
                <a href="<?= $base ?? '../' ?>pages/presences.php" class="nav-item <?= ($activePage ?? '') === 'presences' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-check"></i><span>Présences</span>
                </a>
                <a href="<?= $base ?? '../' ?>pages/absences.php" class="nav-item <?= ($activePage ?? '') === 'absences' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-times"></i><span>Absences</span>
                </a>
                <a href="<?= $base ?? '../' ?>pages/conges.php" class="nav-item <?= ($activePage ?? '') === 'conges' ? 'active' : '' ?>">
                    <i class="fas fa-umbrella-beach"></i><span>Congés</span>
                </a>
            </div>

            <div class="nav-section">
                <span class="nav-label">FINANCES</span>
                <a href="<?= $base ?? '../' ?>pages/salaires.php" class="nav-item <?= ($activePage ?? '') === 'salaires' ? 'active' : '' ?>">
                    <i class="fas fa-money-bill-wave"></i><span>Salaires</span>
                </a>
            </div>

            <div class="nav-section">
                <span class="nav-label">RAPPORTS</span>
                <a href="<?= $base ?? '../' ?>pages/rapports.php" class="nav-item <?= ($activePage ?? '') === 'rapports' ? 'active' : '' ?>">
                    <i class="fas fa-file-chart-bar"></i><span>Rapports</span>
                </a>
            </div>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar"><i class="fas fa-landmark"></i></div>
                <div class="user-details">
                    <span class="user-name">Mairie</span>
                    <span class="user-role">Gestion du Personnel</span>
                </div>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <header class="topbar">
            <button class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="topbar-title"><?= $pageTitle ?? '' ?></div>
            <div class="topbar-right">
                <span class="topbar-date"><i class="far fa-calendar"></i> <?= date('d/m/Y') ?></span>
            </div>
        </header>
        <div class="content-area">
