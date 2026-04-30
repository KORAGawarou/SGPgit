<?php
require_once '../includes/config.php';
$pageTitle  = 'Absences';
$activePage = 'absences';
$base       = '../';

$db = getDB();

// Actions
if (isset($_GET['approve']) && is_numeric($_GET['approve'])) {
    $db->prepare("UPDATE absences SET statut='Approuvée', date_approbation=NOW() WHERE id=?")->execute([$_GET['approve']]);
    // Mettre à jour congés si type congé annuel
    $abs = $db->prepare("SELECT * FROM absences WHERE id=?")->execute([$_GET['approve']]);
    header('Location: absences.php?msg=approved'); exit;
}
if (isset($_GET['refuse']) && is_numeric($_GET['refuse'])) {
    $db->prepare("UPDATE absences SET statut='Refusée' WHERE id=?")->execute([$_GET['refuse']]);
    header('Location: absences.php?msg=refused'); exit;
}
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("DELETE FROM absences WHERE id=?")->execute([$_GET['delete']]);
    header('Location: absences.php?msg=deleted'); exit;
}

// Ajout
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = $_POST;
    if (empty($d['agent_id']) || empty($d['type_absence']) || empty($d['date_debut']) || empty($d['date_fin'])) {
        $errors[] = 'Veuillez remplir tous les champs obligatoires.';
    } elseif ($d['date_fin'] < $d['date_debut']) {
        $errors[] = 'La date de fin doit être après la date de début.';
    } else {
        $db->prepare("INSERT INTO absences (agent_id, type_absence, date_debut, date_fin, motif, statut) VALUES (?,?,?,?,?,?)")
           ->execute([$d['agent_id'], $d['type_absence'], $d['date_debut'], $d['date_fin'], $d['motif'] ?? '', 'En attente']);
        header('Location: absences.php?msg=added'); exit;
    }
}

// Filtres
$filtre = $_GET['filtre'] ?? '';
$where  = $filtre ? "WHERE ab.statut='$filtre'" : '';

$absences = $db->query("
    SELECT ab.*, CONCAT(a.nom,' ',a.prenoms) as agent_nom, a.matricule, s.nom as service_nom,
           DATEDIFF(ab.date_fin, ab.date_debut)+1 as nb_jours
    FROM absences ab
    JOIN agents a ON ab.agent_id = a.id
    LEFT JOIN services s ON a.service_id = s.id
    $where
    ORDER BY ab.created_at DESC
")->fetchAll();

$agents = $db->query("SELECT id, nom, prenoms, matricule FROM agents WHERE statut='Actif' ORDER BY nom")->fetchAll();

$msgs = ['added'=>'Demande enregistrée.','approved'=>'Absence approuvée.','refused'=>'Absence refusée.','deleted'=>'Absence supprimée.'];

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Gestion des absences</h1>
        <p><?= count($absences) ?> absence<?= count($absences) > 1 ? 's' : '' ?></p>
    </div>
    <button class="btn btn-gold" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Nouvelle absence</button>
</div>

<?php if (isset($_GET['msg']) && isset($msgs[$_GET['msg']])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $msgs[$_GET['msg']] ?></div>
<?php endif; ?>
<?php foreach ($errors as $e): ?>
<div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= $e ?></div>
<?php endforeach; ?>

<!-- Filtres onglets -->
<div class="tabs">
    <button class="tab-btn <?= !$filtre ? 'active' : '' ?>" onclick="location='absences.php'">Toutes (<?= count($absences) ?>)</button>
    <?php
    $counts = [];
    foreach (['En attente','Approuvée','Refusée'] as $s) {
        $c = $db->prepare("SELECT COUNT(*) FROM absences WHERE statut=?");
        $c->execute([$s]);
        $counts[$s] = $c->fetchColumn();
    }
    foreach (['En attente','Approuvée','Refusée'] as $s): ?>
    <button class="tab-btn <?= $filtre === $s ? 'active' : '' ?>" onclick="location='absences.php?filtre=<?= urlencode($s) ?>'">
        <?= $s ?> (<?= $counts[$s] ?>)
    </button>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Agent</th>
                    <th>Service</th>
                    <th>Type</th>
                    <th>Début</th>
                    <th>Fin</th>
                    <th>Jours</th>
                    <th>Motif</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($absences)): ?>
                <tr><td colspan="9"><div class="empty-state"><i class="fas fa-calendar-check"></i><p>Aucune absence</p></div></td></tr>
                <?php else: foreach ($absences as $ab): ?>
                <tr>
                    <td>
                        <div style="font-weight:600"><?= htmlspecialchars($ab['agent_nom']) ?></div>
                        <div style="font-size:.75rem;color:var(--slate)"><?= $ab['matricule'] ?></div>
                    </td>
                    <td><?= htmlspecialchars($ab['service_nom'] ?? '-') ?></td>
                    <td><span class="badge badge-info"><?= $ab['type_absence'] ?></span></td>
                    <td><?= formatDate($ab['date_debut']) ?></td>
                    <td><?= formatDate($ab['date_fin']) ?></td>
                    <td><strong><?= $ab['nb_jours'] ?> j</strong></td>
                    <td style="max-width:150px;font-size:.82rem"><?= htmlspecialchars(substr($ab['motif'] ?? '', 0, 60)) ?></td>
                    <td><?= statutBadge($ab['statut']) ?></td>
                    <td>
                        <div class="btn-group">
                            <?php if ($ab['statut'] === 'En attente'): ?>
                            <a href="?approve=<?= $ab['id'] ?>" class="btn btn-success btn-sm btn-icon" title="Approuver"><i class="fas fa-check"></i></a>
                            <a href="?refuse=<?= $ab['id'] ?>" class="btn btn-danger btn-sm btn-icon" title="Refuser"><i class="fas fa-times"></i></a>
                            <?php endif; ?>
                            <a href="?delete=<?= $ab['id'] ?>" class="btn btn-outline btn-sm btn-icon"
                               onclick="return confirm('Supprimer cette absence ?')" title="Supprimer"><i class="fas fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Ajout -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-calendar-plus"></i> Enregistrer une absence</span>
            <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="">
        <div class="modal-body">
            <div class="form-group" style="margin-bottom:14px">
                <label class="form-label">Agent *</label>
                <select name="agent_id" class="form-control" required>
                    <option value="">-- Choisir un agent --</option>
                    <?php foreach ($agents as $ag): ?>
                    <option value="<?= $ag['id'] ?>"><?= htmlspecialchars($ag['matricule'] . ' — ' . $ag['nom'] . ' ' . $ag['prenoms']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:14px">
                <label class="form-label">Type d'absence *</label>
                <select name="type_absence" class="form-control" required>
                    <?php foreach (['Maladie','Congé annuel','Congé maternité','Congé paternité','Formation','Mission','Sans solde','Autre'] as $t): ?>
                    <option value="<?= $t ?>"><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px">
                <div class="form-group">
                    <label class="form-label">Date début *</label>
                    <input type="date" name="date_debut" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Date fin *</label>
                    <input type="date" name="date_fin" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Motif</label>
                <textarea name="motif" class="form-control" rows="2" placeholder="Motif de l'absence..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Annuler</button>
            <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Enregistrer</button>
        </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
