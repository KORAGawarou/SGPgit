<?php
require_once '../includes/config.php';
$pageTitle  = 'Présences';
$activePage = 'presences';
$base       = '../';

$db   = getDB();
$date = $_GET['date'] ?? date('Y-m-d');

// Enregistrement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['presences'])) {
    foreach ($_POST['presences'] as $agId => $p) {
        $stmt = $db->prepare("
            INSERT INTO presences (agent_id, date_presence, heure_arrivee, heure_depart, statut, observations)
            VALUES (?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE heure_arrivee=VALUES(heure_arrivee), heure_depart=VALUES(heure_depart),
                statut=VALUES(statut), observations=VALUES(observations)
        ");
        $stmt->execute([
            $agId, $date,
            $p['heure_arrivee'] ?: null,
            $p['heure_depart'] ?: null,
            $p['statut'],
            $p['obs'] ?? ''
        ]);
    }
    header("Location: presences.php?date=$date&saved=1");
    exit;
}

// Liste agents + présences du jour
$agents = $db->prepare("
    SELECT a.id, a.nom, a.prenoms, a.matricule, a.sexe,
           s.nom as service_nom,
           p.date_presence, p.heure_arrivee, p.heure_depart, p.statut as p_statut, p.observations
    FROM agents a
    LEFT JOIN services s ON a.service_id = s.id
    LEFT JOIN presences p ON p.agent_id = a.id AND p.date_presence = ?
    WHERE a.statut = 'Actif'
    ORDER BY a.nom, a.prenoms
");
$agents->execute([$date]);
$agents = $agents->fetchAll();

// Stats jour
$stats = ['Présent'=>0,'Absent'=>0,'Retard'=>0,'Mission'=>0,'Congé'=>0];
foreach ($agents as $ag) {
    $s = $ag['p_statut'] ?? 'Absent';
    if (isset($stats[$s])) $stats[$s]++;
}

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Gestion des présences</h1>
        <p>Enregistrez les présences journalières</p>
    </div>
    <div class="btn-group">
        <a href="?date=<?= date('Y-m-d', strtotime($date . ' -1 day')) ?>" class="btn btn-outline btn-sm">
            <i class="fas fa-chevron-left"></i>
        </a>
        <input type="date" class="form-control" style="width:160px" value="<?= $date ?>"
               onchange="window.location='?date='+this.value">
        <a href="?date=<?= date('Y-m-d', strtotime($date . ' +1 day')) ?>" class="btn btn-outline btn-sm">
            <i class="fas fa-chevron-right"></i>
        </a>
    </div>
</div>

<?php if (isset($_GET['saved'])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Présences enregistrées avec succès.</div>
<?php endif; ?>

<!-- Stats du jour -->
<div class="stats-grid" style="grid-template-columns:repeat(5,1fr);margin-bottom:22px">
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $stats['Présent'] ?></div><div class="stat-label">Présents</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="fas fa-user-times"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $stats['Absent'] ?></div><div class="stat-label">Absents</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $stats['Retard'] ?></div><div class="stat-label">Retards</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-plane"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $stats['Mission'] ?></div><div class="stat-label">En mission</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon gold"><i class="fas fa-umbrella-beach"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $stats['Congé'] ?></div><div class="stat-label">En congé</div></div>
    </div>
</div>

<form method="POST" action="">
    <input type="hidden" name="date" value="<?= $date ?>">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-calendar-check"></i> Feuille de présence — <?= date('d/m/Y', strtotime($date)) ?></span>
            <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Enregistrer</button>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Agent</th>
                        <th>Service</th>
                        <th>Statut</th>
                        <th>Arrivée</th>
                        <th>Départ</th>
                        <th>Observations</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($agents as $ag): ?>
                    <tr>
                        <td>
                            <div class="agent-cell">
                                <div class="avatar avatar-<?= strtolower($ag['sexe']) ?>"><?= strtoupper(substr($ag['nom'],0,1)) ?></div>
                                <div>
                                    <div class="agent-name"><?= htmlspecialchars($ag['nom'] . ' ' . $ag['prenoms']) ?></div>
                                    <div class="agent-mat"><?= $ag['matricule'] ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($ag['service_nom'] ?? '-') ?></td>
                        <td>
                            <select name="presences[<?= $ag['id'] ?>][statut]" class="form-control" style="width:120px" onchange="toggleHours(this, <?= $ag['id'] ?>)">
                                <?php foreach (['Présent','Absent','Retard','Mission','Congé'] as $s): ?>
                                <option value="<?= $s ?>" <?= ($ag['p_statut'] ?? 'Absent') === $s ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="time" name="presences[<?= $ag['id'] ?>][heure_arrivee]" class="form-control" style="width:120px" value="<?= $ag['heure_arrivee'] ?? '' ?>"></td>
                        <td><input type="time" name="presences[<?= $ag['id'] ?>][heure_depart]" class="form-control" style="width:120px" value="<?= $ag['heure_depart'] ?? '' ?>"></td>
                        <td><input type="text" name="presences[<?= $ag['id'] ?>][obs]" class="form-control" placeholder="Remarque..." value="<?= htmlspecialchars($ag['observations'] ?? '') ?>"></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="padding:16px 24px;border-top:1px solid var(--border);display:flex;justify-content:flex-end">
            <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Enregistrer les présences</button>
        </div>
    </div>
</form>

<?php include '../includes/footer.php'; ?>
