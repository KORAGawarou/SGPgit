<?php
require_once '../includes/config.php';
$pageTitle  = 'Congés';
$activePage = 'conges';
$base       = '../';

$db    = getDB();
$annee = intval($_GET['annee'] ?? date('Y'));

// Mise à jour droits
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['conge_id'])) {
    $db->prepare("UPDATE conges SET jours_droits=?, jours_pris=? WHERE id=?")
       ->execute([$_POST['jours_droits'], $_POST['jours_pris'], $_POST['conge_id']]);
    header("Location: conges.php?annee=$annee&msg=updated"); exit;
}

// Initialiser congés pour tous les agents actifs si manquant
if (isset($_GET['init'])) {
    $actifs = $db->query("SELECT id FROM agents WHERE statut='Actif'")->fetchAll();
    foreach ($actifs as $ag) {
        $db->prepare("INSERT IGNORE INTO conges (agent_id, annee, jours_droits, jours_pris) VALUES (?,?,30,0)")
           ->execute([$ag['id'], $annee]);
    }
    header("Location: conges.php?annee=$annee&msg=init"); exit;
}

$conges = $db->query("
    SELECT c.*, a.nom, a.prenoms, a.matricule, s.nom as service_nom,
           c.jours_droits - c.jours_pris AS jours_restants
    FROM conges c
    JOIN agents a ON c.agent_id = a.id
    LEFT JOIN services s ON a.service_id = s.id
    WHERE c.annee = $annee
    ORDER BY a.nom, a.prenoms
")->fetchAll();

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Gestion des congés</h1>
        <p>Suivi des droits et soldes de congés — <?= $annee ?></p>
    </div>
    <div class="btn-group">
        <select class="form-control" style="width:100px" onchange="location='conges.php?annee='+this.value">
            <?php for ($y=date('Y')-1; $y<=date('Y')+1; $y++): ?>
            <option value="<?= $y ?>" <?= $y===$annee?'selected':'' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
        <a href="?annee=<?= $annee ?>&init=1" class="btn btn-outline"
           onclick="return confirm('Initialiser les congés pour tous les agents actifs ?')">
            <i class="fas fa-sync"></i> Initialiser
        </a>
    </div>
</div>

<?php $msgs=['updated'=>'Congé mis à jour.','init'=>'Congés initialisés.']; ?>
<?php if (isset($_GET['msg']) && isset($msgs[$_GET['msg']])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $msgs[$_GET['msg']] ?></div>
<?php endif; ?>

<!-- Stats rapides -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:22px">
    <?php
    $totalAgents  = count($conges);
    $totalDroits  = array_sum(array_column($conges,'jours_droits'));
    $totalPris    = array_sum(array_column($conges,'jours_pris'));
    $totalRest    = $totalDroits - $totalPris;
    ?>
    <div class="stat-card">
        <div class="stat-icon navy"><i class="fas fa-users"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $totalAgents ?></div><div class="stat-label">Agents suivis</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon gold"><i class="fas fa-calendar"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $totalDroits ?></div><div class="stat-label">Jours droits total</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-umbrella-beach"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $totalPris ?></div><div class="stat-label">Jours pris</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $totalRest ?></div><div class="stat-label">Jours restants</div></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-umbrella-beach"></i> Soldes de congés <?= $annee ?></span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Agent</th>
                    <th>Service</th>
                    <th>Droits (j)</th>
                    <th>Pris (j)</th>
                    <th>Restants (j)</th>
                    <th>Consommation</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($conges)): ?>
                <tr><td colspan="7">
                    <div class="empty-state">
                        <i class="fas fa-umbrella-beach"></i>
                        <p>Aucun congé pour <?= $annee ?>.<br>
                        <a href="?annee=<?= $annee ?>&init=1" style="color:var(--gold)">Initialiser les congés</a></p>
                    </div>
                </td></tr>
                <?php else: foreach ($conges as $c):
                    $pct = $c['jours_droits'] > 0 ? round($c['jours_pris']/$c['jours_droits']*100) : 0;
                    $pctColor = $pct >= 90 ? 'var(--danger)' : ($pct >= 60 ? 'var(--warning)' : 'var(--gold)');
                ?>
                <tr>
                    <td>
                        <div style="font-weight:600"><?= htmlspecialchars($c['nom'] . ' ' . $c['prenoms']) ?></div>
                        <div style="font-size:.75rem;color:var(--slate)"><?= $c['matricule'] ?></div>
                    </td>
                    <td><?= htmlspecialchars($c['service_nom'] ?? '-') ?></td>
                    <td style="font-weight:600"><?= $c['jours_droits'] ?></td>
                    <td><?= $c['jours_pris'] ?></td>
                    <td>
                        <strong style="color:<?= $c['jours_restants'] <= 5 ? 'var(--danger)' : 'var(--success)' ?>">
                            <?= $c['jours_restants'] ?>
                        </strong>
                    </td>
                    <td style="min-width:140px">
                        <div class="progress">
                            <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $pctColor ?>"></div>
                        </div>
                        <div style="font-size:.72rem;color:var(--slate);margin-top:3px"><?= $pct ?>%</div>
                    </td>
                    <td>
                        <button onclick="openCongeEdit(<?= htmlspecialchars(json_encode($c)) ?>)"
                                class="btn btn-outline btn-sm btn-icon" title="Modifier">
                            <i class="fas fa-edit"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Congé -->
<div class="modal-overlay" id="congeModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title" id="congeModalTitle">Modifier les congés</span>
            <button class="modal-close" onclick="closeModal('congeModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="conge_id" id="conge_id">
            <div class="modal-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
                    <div class="form-group">
                        <label class="form-label">Jours de droits</label>
                        <input type="number" name="jours_droits" id="c_droits" class="form-control" min="0" max="60">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jours pris</label>
                        <input type="number" name="jours_pris" id="c_pris" class="form-control" min="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('congeModal')">Annuler</button>
                <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCongeEdit(c) {
    document.getElementById('conge_id').value  = c.id;
    document.getElementById('c_droits').value  = c.jours_droits;
    document.getElementById('c_pris').value    = c.jours_pris;
    document.getElementById('congeModalTitle').textContent = 'Congés — ' + c.nom + ' ' + c.prenoms;
    openModal('congeModal');
}
</script>

<?php include '../includes/footer.php'; ?>
