<?php
require_once '../includes/config.php';
$pageTitle  = 'Modifier un agent';
$activePage = 'agents';
$base       = '../';

$db = getDB();
$id = intval($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM agents WHERE id=?");
$stmt->execute([$id]);
$ag = $stmt->fetch();
if (!$ag) { header('Location: agents.php'); exit; }

$services = $db->query("SELECT * FROM services ORDER BY nom")->fetchAll();
$postes   = $db->query("SELECT * FROM postes ORDER BY categorie, libelle")->fetchAll();

$errors = [];
$data   = $ag; // Prefill

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    $required = ['nom','prenoms','date_naissance','sexe','service_id','poste_id','date_embauche','type_contrat','salaire_base'];
    foreach ($required as $f) {
        if (empty($data[$f])) $errors[$f] = 'Champ requis';
    }

    if (empty($errors)) {
        $stmt = $db->prepare("
            UPDATE agents SET nom=?, prenoms=?, date_naissance=?, lieu_naissance=?, sexe=?, nationalite=?,
                email=?, telephone=?, adresse=?, service_id=?, poste_id=?, date_embauche=?,
                type_contrat=?, statut=?, salaire_base=?
            WHERE id=?
        ");
        $stmt->execute([
            strtoupper(trim($data['nom'])),
            trim($data['prenoms']),
            $data['date_naissance'],
            $data['lieu_naissance'] ?? '',
            $data['sexe'],
            $data['nationalite'] ?: 'Béninoise',
            $data['email'] ?? '',
            $data['telephone'] ?? '',
            $data['adresse'] ?? '',
            $data['service_id'],
            $data['poste_id'],
            $data['date_embauche'],
            $data['type_contrat'],
            $data['statut'],
            str_replace(' ', '', $data['salaire_base']),
            $id
        ]);
        header('Location: agent_view.php?id=' . $id . '&msg=updated');
        exit;
    }
}

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="breadcrumb">
            <a href="agents.php">Agents</a>
            <i class="fas fa-chevron-right" style="font-size:.65rem"></i>
            <a href="agent_view.php?id=<?= $id ?>"><?= htmlspecialchars($ag['nom'] . ' ' . $ag['prenoms']) ?></a>
            <i class="fas fa-chevron-right" style="font-size:.65rem"></i>
            <span>Modifier</span>
        </div>
        <h1>Modifier la fiche</h1>
    </div>
    <a href="agent_view.php?id=<?= $id ?>" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
</div>

<form method="POST" action="">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-id-card"></i> Identité civile</span>
            <span class="badge badge-secondary">Mat. <?= $ag['matricule'] ?></span>
        </div>
        <div class="card-body">
            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label class="form-label">Nom *</label>
                    <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($data['nom']) ?>" required>
                </div>
                <div class="form-group col-span-2">
                    <label class="form-label">Prénoms *</label>
                    <input type="text" name="prenoms" class="form-control" value="<?= htmlspecialchars($data['prenoms']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Date de naissance *</label>
                    <input type="date" name="date_naissance" class="form-control" value="<?= $data['date_naissance'] ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Lieu de naissance</label>
                    <input type="text" name="lieu_naissance" class="form-control" value="<?= htmlspecialchars($data['lieu_naissance'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Sexe *</label>
                    <select name="sexe" class="form-control" required>
                        <option value="M" <?= $data['sexe'] === 'M' ? 'selected' : '' ?>>Masculin</option>
                        <option value="F" <?= $data['sexe'] === 'F' ? 'selected' : '' ?>>Féminin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Nationalité</label>
                    <input type="text" name="nationalite" class="form-control" value="<?= htmlspecialchars($data['nationalite']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($data['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Téléphone</label>
                    <input type="text" name="telephone" class="form-control" value="<?= htmlspecialchars($data['telephone'] ?? '') ?>">
                </div>
                <div class="form-group col-span-3">
                    <label class="form-label">Adresse</label>
                    <input type="text" name="adresse" class="form-control" value="<?= htmlspecialchars($data['adresse'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-briefcase"></i> Situation professionnelle</span>
        </div>
        <div class="card-body">
            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label class="form-label">Service *</label>
                    <select name="service_id" class="form-control" required>
                        <?php foreach ($services as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $data['service_id'] == $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Poste *</label>
                    <select name="poste_id" class="form-control" required>
                        <?php foreach ($postes as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $data['poste_id'] == $p['id'] ? 'selected' : '' ?>>[<?= $p['categorie'] ?>] <?= htmlspecialchars($p['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Type de contrat *</label>
                    <select name="type_contrat" class="form-control" required>
                        <?php foreach (['Titulaire','CDI','CDD','Stagiaire'] as $tc): ?>
                        <option value="<?= $tc ?>" <?= $data['type_contrat'] === $tc ? 'selected' : '' ?>><?= $tc ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Date d'embauche *</label>
                    <input type="date" name="date_embauche" class="form-control" value="<?= $data['date_embauche'] ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Statut</label>
                    <select name="statut" class="form-control">
                        <?php foreach (['Actif','Suspendu','Retraité','Démissionné'] as $st): ?>
                        <option value="<?= $st ?>" <?= $data['statut'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Salaire de base (FCFA) *</label>
                    <input type="number" name="salaire_base" class="form-control" value="<?= $data['salaire_base'] ?>" min="0" required>
                </div>
            </div>
        </div>
    </div>

    <div class="btn-group" style="justify-content:flex-end;margin-top:8px">
        <a href="agent_view.php?id=<?= $id ?>" class="btn btn-outline">Annuler</a>
        <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Enregistrer les modifications</button>
    </div>
</form>

<?php include '../includes/footer.php'; ?>
