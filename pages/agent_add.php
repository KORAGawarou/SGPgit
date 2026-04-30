<?php
require_once '../includes/config.php';
$pageTitle  = 'Ajouter un agent';
$activePage = 'agent_add';
$base       = '../';

$db = getDB();
$services = $db->query("SELECT * FROM services ORDER BY nom")->fetchAll();
$postes   = $db->query("SELECT * FROM postes ORDER BY categorie, libelle")->fetchAll();

$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;

    // Validation
    $required = ['nom','prenoms','date_naissance','sexe','service_id','poste_id','date_embauche','type_contrat','salaire_base'];
    foreach ($required as $f) {
        if (empty($data[$f])) $errors[$f] = 'Champ requis';
    }

    if (empty($errors)) {
        try {
            $matricule = generateMatricule();
            $stmt = $db->prepare("
                INSERT INTO agents (matricule, nom, prenoms, date_naissance, lieu_naissance, sexe, nationalite,
                    email, telephone, adresse, service_id, poste_id, date_embauche, type_contrat, statut, salaire_base)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $matricule,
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
                $data['statut'] ?? 'Actif',
                str_replace(' ', '', $data['salaire_base'])
            ]);

            $agentId = $db->lastInsertId();

            // Initialiser congés
            $db->prepare("INSERT INTO conges (agent_id, annee, jours_droits) VALUES (?, ?, 30)")
               ->execute([$agentId, date('Y')]);

            header('Location: agent_view.php?id=' . $agentId . '&msg=added');
            exit;
        } catch (PDOException $e) {
            $errors['general'] = 'Erreur : ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="breadcrumb">
            <a href="agents.php">Agents</a>
            <i class="fas fa-chevron-right" style="font-size:.65rem"></i>
            <span>Ajouter</span>
        </div>
        <h1>Nouvel agent</h1>
    </div>
    <a href="agents.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
</div>

<?php if (!empty($errors['general'])): ?>
<div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= $errors['general'] ?></div>
<?php endif; ?>

<form method="POST" action="">
    <!-- Identité -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-id-card"></i> Identité civile</span>
        </div>
        <div class="card-body">
            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label class="form-label">Nom <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nom" class="form-control <?= isset($errors['nom']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($data['nom'] ?? '') ?>" placeholder="NOM (majuscules)" required>
                </div>
                <div class="form-group col-span-2">
                    <label class="form-label">Prénoms <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="prenoms" class="form-control"
                           value="<?= htmlspecialchars($data['prenoms'] ?? '') ?>" placeholder="Prénoms" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Date de naissance <span style="color:var(--danger)">*</span></label>
                    <input type="date" name="date_naissance" class="form-control"
                           value="<?= $data['date_naissance'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Lieu de naissance</label>
                    <input type="text" name="lieu_naissance" class="form-control"
                           value="<?= htmlspecialchars($data['lieu_naissance'] ?? '') ?>" placeholder="Ville">
                </div>
                <div class="form-group">
                    <label class="form-label">Sexe <span style="color:var(--danger)">*</span></label>
                    <select name="sexe" class="form-control" required>
                        <option value="">-- Choisir --</option>
                        <option value="M" <?= ($data['sexe'] ?? '') === 'M' ? 'selected' : '' ?>>Masculin</option>
                        <option value="F" <?= ($data['sexe'] ?? '') === 'F' ? 'selected' : '' ?>>Féminin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Nationalité</label>
                    <input type="text" name="nationalite" class="form-control"
                           value="<?= htmlspecialchars($data['nationalite'] ?? 'Béninoise') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Email professionnel</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= htmlspecialchars($data['email'] ?? '') ?>" placeholder="nom@mairie.bj">
                </div>
                <div class="form-group">
                    <label class="form-label">Téléphone</label>
                    <input type="text" name="telephone" class="form-control"
                           value="<?= htmlspecialchars($data['telephone'] ?? '') ?>" placeholder="+229 XX XX XX XX">
                </div>
                <div class="form-group col-span-3">
                    <label class="form-label">Adresse</label>
                    <input type="text" name="adresse" class="form-control"
                           value="<?= htmlspecialchars($data['adresse'] ?? '') ?>" placeholder="Adresse complète">
                </div>
            </div>
        </div>
    </div>

    <!-- Poste -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-briefcase"></i> Situation professionnelle</span>
        </div>
        <div class="card-body">
            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label class="form-label">Service <span style="color:var(--danger)">*</span></label>
                    <select name="service_id" class="form-control" required>
                        <h2></h2>
                        <option value="">-- Choisir un service --</option>
                       
                        <?php foreach ($services as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= ($data['service_id'] ?? '') == $s['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Poste <span style="color:var(--danger)">*</span></label>
                    <select name="poste_id" class="form-control" required>
                        <option value="">-- Choisir un poste --</option>
                        <?php foreach ($postes as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= ($data['poste_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                            [<?= $p['categorie'] ?>] <?= htmlspecialchars($p['libelle']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Type de contrat <span style="color:var(--danger)">*</span></label>
                    <select name="type_contrat" class="form-control" required>
                        <?php foreach (['Titulaire','CDI','CDD','Stagiaire'] as $tc): ?>
                        <option value="<?= $tc ?>" <?= ($data['type_contrat'] ?? '') === $tc ? 'selected' : '' ?>><?= $tc ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Date d'embauche <span style="color:var(--danger)">*</span></label>
                    <input type="date" name="date_embauche" class="form-control"
                           value="<?= $data['date_embauche'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Statut</label>
                    <select name="statut" class="form-control">
                        <?php foreach (['Actif','Suspendu','Stagiaire'] as $st): ?>
                        <option value="<?= $st ?>" <?= ($data['statut'] ?? 'Actif') === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Salaire de base (FCFA) <span style="color:var(--danger)">*</span></label>
                    <input type="number" name="salaire_base" class="form-control"
                           value="<?= $data['salaire_base'] ?? '' ?>" placeholder="Ex: 250000" min="0" required>
                </div>
            </div>
        </div>
    </div>

    <div class="btn-group" style="justify-content:flex-end;margin-top:8px">
        <a href="agents.php" class="btn btn-outline">Annuler</a>
        <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Enregistrer l'agent</button>
    </div>
</form>

<?php include '../includes/footer.php'; ?>
