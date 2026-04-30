<?php
require_once '../includes/config.php';
$pageTitle  = 'Liste des agents';
$activePage = 'agents';
$base       = '../';

$db = getDB();

// Filtres
$search   = $_GET['search']   ?? '';
$service  = $_GET['service']  ?? '';
$statut   = $_GET['statut']   ?? '';

$where  = ['1=1'];
$params = [];

if ($search) {
    $where[]  = "(a.nom LIKE ? OR a.prenoms LIKE ? OR a.matricule LIKE ? OR a.email LIKE ?)";
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s, $s]);
}
if ($service) { $where[] = 'a.service_id = ?'; $params[] = $service; }
if ($statut)  { $where[] = 'a.statut = ?';     $params[] = $statut;  }

$whereStr = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT a.*, s.nom as service_nom, p.libelle as poste_nom
    FROM agents a
    LEFT JOIN services s ON a.service_id = s.id
    LEFT JOIN postes   p ON a.poste_id   = p.id
    WHERE $whereStr
    ORDER BY a.nom, a.prenoms
");
$stmt->execute($params);
$agents = $stmt->fetchAll();

$services = $db->query("SELECT * FROM services ORDER BY nom")->fetchAll();

$msg = '';
if (isset($_GET['msg'])) {
    $msgs = ['added' => 'Agent ajouté avec succès.', 'updated' => 'Agent modifié.', 'deleted' => 'Agent supprimé.'];
    $msg  = $msgs[$_GET['msg']] ?? '';
}

// Suppression
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("DELETE FROM agents WHERE id=?")->execute([$_GET['delete']]);
    header('Location: agents.php?msg=deleted');
    exit;
}

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Agents municipaux</h1>
        <p><?= count($agents) ?> agent<?= count($agents) > 1 ? 's' : '' ?> trouvé<?= count($agents) > 1 ? 's' : '' ?></p>
    </div>
    <div class="btn-group">
        <a href="agent_add.php" class="btn btn-gold"><i class="fas fa-user-plus"></i> Ajouter</a>
        <a href="rapports.php" class="btn btn-outline"><i class="fas fa-file-export"></i> Exporter</a>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $msg ?></div>
<?php endif; ?>

<!-- FILTRES -->
<div class="filter-bar">
    <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Rechercher un agent..." value="<?= htmlspecialchars($search) ?>"
               onkeyup="filterTable()">
    </div>
    <select class="form-control" style="width:180px" onchange="filterByService(this.value)">
        <option value="">Tous les services</option>
        <?php foreach ($services as $s): ?>
        <option value="<?= $s['id'] ?>" <?= $service == $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <select class="form-control" style="width:150px" onchange="filterByStatut(this.value)">
        <option value="">Tous les statuts</option>
        <?php foreach (['Actif','Suspendu','Retraité','Démissionné'] as $st): ?>
        <option value="<?= $st ?>" <?= $statut === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
    </select>
</div>

<!-- TABLEAU -->
<div class="card">
    <div class="table-wrapper">
        <table id="agentsTable">
            <thead>
                <tr>
                    <th>Agent</th>
                    <th>Matricule</th>
                    <th>Service</th>
                    <th>Poste</th>
                    <th>Contrat</th>
                    <th>Embauche</th>
                    <th>Salaire base</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($agents)): ?>
                <tr><td colspan="9">
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <p>Aucun agent trouvé.</p>
                    </div>
                </td></tr>
                <?php else: foreach ($agents as $ag): ?>
                <tr>
                    <td>
                        <div class="agent-cell">
                            <div class="avatar avatar-<?= strtolower($ag['sexe']) ?>">
                                <?= strtoupper(substr($ag['nom'], 0, 1)) ?>
                            </div>
                            <div>
                                <div class="agent-name"><?= htmlspecialchars($ag['nom'] . ' ' . $ag['prenoms']) ?></div>
                                <div class="agent-mat"><?= $ag['email'] ?></div>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge badge-secondary"><?= $ag['matricule'] ?></span></td>
                    <td><?= htmlspecialchars($ag['service_nom'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($ag['poste_nom'] ?? '-') ?></td>
                    <td><?= $ag['type_contrat'] ?></td>
                    <td><?= formatDate($ag['date_embauche']) ?></td>
                    <td><?= formatMoney($ag['salaire_base']) ?></td>
                    <td><?= statutBadge($ag['statut']) ?></td>
                    <td>
                        <div class="btn-group">
                            <a href="agent_view.php?id=<?= $ag['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="Fiche"><i class="fas fa-eye"></i></a>
                            <a href="agent_edit.php?id=<?= $ag['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="Modifier"><i class="fas fa-edit"></i></a>
                            <button onclick="confirmDelete(<?= $ag['id'] ?>, '<?= addslashes($ag['nom'] . ' ' . $ag['prenoms']) ?>')"
                                    class="btn btn-danger btn-sm btn-icon" title="Supprimer"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Confirm Delete Modal -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Confirmer la suppression</span>
            <button class="modal-close" onclick="closeModal('deleteModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <p>Voulez-vous supprimer l'agent <strong id="deleteAgentName"></strong> ?</p>
            <p style="margin-top:8px;font-size:.85rem;color:#b91c1c"><i class="fas fa-exclamation-triangle"></i> Cette action est irréversible.</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('deleteModal')">Annuler</button>
            <a id="deleteConfirmBtn" href="#" class="btn btn-danger"><i class="fas fa-trash"></i> Supprimer</a>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    document.getElementById('deleteAgentName').textContent = name;
    document.getElementById('deleteConfirmBtn').href = 'agents.php?delete=' + id;
    document.getElementById('deleteModal').classList.add('open');
}

function filterByService(val) {
    const url = new URL(window.location);
    if (val) url.searchParams.set('service', val); else url.searchParams.delete('service');
    window.location = url;
}
function filterByStatut(val) {
    const url = new URL(window.location);
    if (val) url.searchParams.set('statut', val); else url.searchParams.delete('statut');
    window.location = url;
}
function filterTable() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#agentsTable tbody tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
</script>

<?php include '../includes/footer.php'; ?>
