<?php
require_once '../includes/config.php';
$pageTitle  = 'Services';
$activePage = 'services';
$base       = '../';

$db = getDB();

// Suppression
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("DELETE FROM services WHERE id=?")->execute([$_GET['delete']]);
    header('Location: services.php?msg=deleted'); exit;
}

// Ajout / Modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom  = trim($_POST['nom'] ?? '');
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $desc = trim($_POST['description'] ?? '');
    if ($nom && $code) {
        if (!empty($_POST['edit_id'])) {
            $db->prepare("UPDATE services SET nom=?, code=?, description=? WHERE id=?")
               ->execute([$nom, $code, $desc, $_POST['edit_id']]);
            header('Location: services.php?msg=updated'); exit;
        } else {
            $db->prepare("INSERT INTO services (nom, code, description) VALUES (?,?,?)")
               ->execute([$nom, $code, $desc]);
            header('Location: services.php?msg=added'); exit;
        }
    }
}

$services = $db->query("
    SELECT s.*, COUNT(a.id) as nb_agents
    FROM services s
    LEFT JOIN agents a ON a.service_id = s.id AND a.statut = 'Actif'
    GROUP BY s.id
    ORDER BY s.nom
")->fetchAll();

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Services municipaux</h1>
        <p><?= count($services) ?> service<?= count($services)>1?'s':'' ?></p>
    </div>
    <button class="btn btn-gold" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Nouveau service</button>
</div>

<?php $msgs=['added'=>'Service ajouté.','updated'=>'Service modifié.','deleted'=>'Service supprimé.']; ?>
<?php if (isset($_GET['msg']) && isset($msgs[$_GET['msg']])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $msgs[$_GET['msg']] ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:18px">
    <?php foreach ($services as $s): ?>
    <div class="card" style="margin-bottom:0">
        <div class="card-body" style="padding:20px">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px">
                <div>
                    <div style="font-family:'Playfair Display',serif;font-size:1.05rem;font-weight:700;color:var(--navy)">
                        <?= htmlspecialchars($s['nom']) ?>
                    </div>
                    <span class="badge badge-secondary" style="margin-top:4px"><?= $s['code'] ?></span>
                </div>
                <div style="width:48px;height:48px;background:var(--navy);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:1.3rem;font-weight:700">
                    <?= strtoupper(substr($s['nom'],0,1)) ?>
                </div>
            </div>
            <?php if ($s['description']): ?>
            <p style="font-size:.83rem;color:var(--slate);margin-bottom:14px"><?= htmlspecialchars($s['description']) ?></p>
            <?php endif; ?>
            <div style="display:flex;align-items:center;justify-content:space-between">
                <div style="display:flex;align-items:center;gap:8px;font-size:.87rem">
                    <i class="fas fa-users" style="color:var(--gold)"></i>
                    <strong><?= $s['nb_agents'] ?></strong> agent<?= $s['nb_agents']!=1?'s':'' ?> actif<?= $s['nb_agents']!=1?'s':'' ?>
                </div>
                <div class="btn-group">
                    <button onclick="editService(<?= htmlspecialchars(json_encode($s)) ?>)"
                            class="btn btn-outline btn-sm btn-icon"><i class="fas fa-edit"></i></button>
                    <?php if ($s['nb_agents'] == 0): ?>
                    <a href="?delete=<?= $s['id'] ?>" class="btn btn-danger btn-sm btn-icon"
                       onclick="return confirm('Supprimer ce service ?')"><i class="fas fa-trash"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Modal Ajout/Édition -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title" id="modalTitle"><i class="fas fa-sitemap"></i> Nouveau service</span>
            <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="edit_id" id="edit_id" value="">
            <div class="modal-body">
                <div class="form-group" style="margin-bottom:14px">
                    <label class="form-label">Nom du service *</label>
                    <input type="text" name="nom" id="f_nom" class="form-control" placeholder="Ex: Direction Générale" required>
                </div>
                <div class="form-group" style="margin-bottom:14px">
                    <label class="form-label">Code *</label>
                    <input type="text" name="code" id="f_code" class="form-control" placeholder="Ex: DG" maxlength="10" style="text-transform:uppercase" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="f_desc" class="form-control" rows="2" placeholder="Description du service..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Annuler</button>
                <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function editService(s) {
    document.getElementById('edit_id').value    = s.id;
    document.getElementById('f_nom').value      = s.nom;
    document.getElementById('f_code').value     = s.code;
    document.getElementById('f_desc').value     = s.description || '';
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Modifier le service';
    openModal('addModal');
}
</script>

<?php include '../includes/footer.php'; ?>
