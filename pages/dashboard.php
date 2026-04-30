<?php
require_once '../includes/config.php';
$pageTitle  = 'Tableau de bord';
$activePage = 'dashboard';
$base       = '../';

$db = getDB();

// Statistiques globales
$stats = [];

$stats['agents_actifs']   = $db->query("SELECT COUNT(*) FROM agents WHERE statut='Actif'")->fetchColumn();
$stats['agents_total']    = $db->query("SELECT COUNT(*) FROM agents")->fetchColumn();
$stats['services']        = $db->query("SELECT COUNT(*) FROM services")->fetchColumn();

// Présences aujourd'hui
$today = date('Y-m-d');
$stats['presents_today']  = $db->prepare("SELECT COUNT(*) FROM presences WHERE date_presence=? AND statut='Présent'");
$stats['presents_today']->execute([$today]);
$stats['presents_today']  = $stats['presents_today']->fetchColumn();

$stats['absents_today']   = $db->prepare("SELECT COUNT(*) FROM presences WHERE date_presence=? AND statut='Absent'");
$stats['absents_today']->execute([$today]);
$stats['absents_today']   = $stats['absents_today']->fetchColumn();

// Absences en attente
$stats['absences_attente'] = $db->query("SELECT COUNT(*) FROM absences WHERE statut='En attente'")->fetchColumn();

// Masse salariale du mois
$moisActuel  = date('n');
$anneeActuel = date('Y');
$stmt = $db->prepare("SELECT SUM(salaire_base+indemnite_logement+indemnite_transport+prime_rendement+autres_primes-retenue_irpp-retenue_cnss-retenue_maladie-autres_retenues) FROM salaires WHERE mois=? AND annee=?");
$stmt->execute([$moisActuel, $anneeActuel]);
$stats['masse_salariale'] = $stmt->fetchColumn() ?? 0;

// Derniers agents ajoutés
$agents_recents = $db->query("
    SELECT a.*, s.nom as service_nom, p.libelle as poste_nom
    FROM agents a
    LEFT JOIN services s ON a.service_id = s.id
    LEFT JOIN postes p   ON a.poste_id   = p.id
    ORDER BY a.created_at DESC LIMIT 6
")->fetchAll();

// Absences récentes
$absences_recentes = $db->query("
    SELECT ab.*, CONCAT(a.nom,' ',a.prenoms) as agent_nom, a.matricule,
           DATEDIFF(ab.date_fin, ab.date_debut)+1 as nb_jours
    FROM absences ab
    JOIN agents a ON ab.agent_id = a.id
    ORDER BY ab.created_at DESC LIMIT 5
")->fetchAll();

// Répartition par service
$par_service = $db->query("
    SELECT s.nom, COUNT(a.id) as nb
    FROM services s
    LEFT JOIN agents a ON a.service_id = s.id AND a.statut='Actif'
    GROUP BY s.id, s.nom
    ORDER BY nb DESC
")->fetchAll();

include '../includes/header.php';
?>

<!-- STATS -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon navy"><i class="fas fa-users"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $stats['agents_actifs'] ?></div>
            <div class="stat-label">Agents actifs</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $stats['presents_today'] ?></div>
            <div class="stat-label">Présents aujourd'hui</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="fas fa-user-times"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $stats['absents_today'] ?></div>
            <div class="stat-label">Absents aujourd'hui</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $stats['absences_attente'] ?></div>
            <div class="stat-label">Demandes en attente</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon gold"><i class="fas fa-sitemap"></i></div>
        <div class="stat-body">
            <div class="stat-value"><?= $stats['services'] ?></div>
            <div class="stat-label">Services</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-body">
            <div class="stat-value" style="font-size:1.1rem"><?= formatMoney($stats['masse_salariale']) ?></div>
            <div class="stat-label">Masse salariale (mois)</div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">

    <!-- AGENTS RÉCENTS -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-users"></i> Derniers agents enregistrés</span>
            <a href="agents.php" class="btn btn-outline btn-sm">Voir tous</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Agent</th>
                        <th>Matricule</th>
                        <th>Service</th>
                        <th>Statut</th>
                        <th>Date embauche</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($agents_recents as $ag): ?>
                    <tr>
                        <td>
                            <div class="agent-cell">
                                <div class="avatar avatar-<?= strtolower($ag['sexe']) ?>">
                                    <?= strtoupper(substr($ag['nom'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="agent-name"><?= htmlspecialchars($ag['nom'] . ' ' . $ag['prenoms']) ?></div>
                                    <div class="agent-mat"><?= $ag['poste_nom'] ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-secondary"><?= $ag['matricule'] ?></span></td>
                        <td><?= htmlspecialchars($ag['service_nom'] ?? '-') ?></td>
                        <td><?= statutBadge($ag['statut']) ?></td>
                        <td><?= formatDate($ag['date_embauche']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RÉPARTITION SERVICES -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-chart-bar"></i> Par service</span>
        </div>
        <div class="card-body" style="padding-top:16px">
            <?php
            $maxNb = max(array_column($par_service, 'nb') ?: [1]);
            foreach ($par_service as $s): ?>
            <div style="margin-bottom:14px">
                <div style="display:flex;justify-content:space-between;font-size:.83rem;margin-bottom:5px">
                    <span><?= htmlspecialchars($s['nom']) ?></span>
                    <strong><?= $s['nb'] ?></strong>
                </div>
                <div class="progress">
                    <div class="progress-bar" style="width:<?= $maxNb ? round($s['nb']/$maxNb*100) : 0 ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ABSENCES RÉCENTES -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-calendar-times"></i> Absences récentes</span>
        <a href="absences.php" class="btn btn-outline btn-sm">Voir toutes</a>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Agent</th>
                    <th>Type</th>
                    <th>Début</th>
                    <th>Fin</th>
                    <th>Jours</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($absences_recentes)): ?>
                <tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:30px">Aucune absence enregistrée</td></tr>
                <?php else: foreach ($absences_recentes as $ab): ?>
                <tr>
                    <td>
                        <div style="font-weight:600"><?= htmlspecialchars($ab['agent_nom']) ?></div>
                        <div style="font-size:.75rem;color:#94a3b8"><?= $ab['matricule'] ?></div>
                    </td>
                    <td><?= $ab['type_absence'] ?></td>
                    <td><?= formatDate($ab['date_debut']) ?></td>
                    <td><?= formatDate($ab['date_fin']) ?></td>
                    <td><strong><?= $ab['nb_jours'] ?> j</strong></td>
                    <td><?= statutBadge($ab['statut']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
