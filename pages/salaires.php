<?php
require_once '../includes/config.php';
$pageTitle  = 'Salaires';
$activePage = 'salaires';
$base       = '../';

$db      = getDB();
$mois    = intval($_GET['mois']   ?? date('n'));
$annee   = intval($_GET['annee']  ?? date('Y'));
$agentF  = intval($_GET['agent']  ?? 0);

$mois_noms = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

// Génération salaires du mois (pour tous les agents actifs sans fiche)
if (isset($_GET['generer'])) {
    $actifs = $db->query("SELECT id, salaire_base FROM agents WHERE statut='Actif'")->fetchAll();
    foreach ($actifs as $ag) {
        $exists = $db->prepare("SELECT id FROM salaires WHERE agent_id=? AND mois=? AND annee=?");
        $exists->execute([$ag['id'], $mois, $annee]);
        if (!$exists->fetch()) {
            $db->prepare("INSERT INTO salaires (agent_id, mois, annee, salaire_base, indemnite_transport) VALUES (?,?,?,?,?)")
               ->execute([$ag['id'], $mois, $annee, $ag['salaire_base'], 15000]);
        }
    }
    header("Location: salaires.php?mois=$mois&annee=$annee&msg=generated"); exit;
}

// Marquer comme payé
if (isset($_GET['payer']) && is_numeric($_GET['payer'])) {
    $db->prepare("UPDATE salaires SET statut='Payé', date_paiement=CURDATE() WHERE id=?")->execute([$_GET['payer']]);
    header("Location: salaires.php?mois=$mois&annee=$annee&msg=paid"); exit;
}

// Modifier une fiche salaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sal_id'])) {
    $stmt = $db->prepare("
        UPDATE salaires SET salaire_base=?, indemnite_logement=?, indemnite_transport=?,
            prime_rendement=?, autres_primes=?, retenue_irpp=?, retenue_cnss=?, retenue_maladie=?,
            autres_retenues=?, observations=?
        WHERE id=?
    ");
    $stmt->execute([
        $_POST['salaire_base'] ?? 0, $_POST['indemnite_logement'] ?? 0,
        $_POST['indemnite_transport'] ?? 0, $_POST['prime_rendement'] ?? 0,
        $_POST['autres_primes'] ?? 0, $_POST['retenue_irpp'] ?? 0,
        $_POST['retenue_cnss'] ?? 0, $_POST['retenue_maladie'] ?? 0,
        $_POST['autres_retenues'] ?? 0, $_POST['observations'] ?? '',
        $_POST['sal_id']
    ]);
    header("Location: salaires.php?mois=$mois&annee=$annee&msg=updated"); exit;
}

$where  = "WHERE sal.mois=$mois AND sal.annee=$annee";
if ($agentF) $where .= " AND sal.agent_id=$agentF";

$salaires = $db->query("
    SELECT sal.*, a.nom, a.prenoms, a.matricule, s.nom as service_nom,
        sal.salaire_base+sal.indemnite_logement+sal.indemnite_transport+sal.prime_rendement+sal.autres_primes AS brut,
        sal.retenue_irpp+sal.retenue_cnss+sal.retenue_maladie+sal.autres_retenues AS total_retenues,
        sal.salaire_base+sal.indemnite_logement+sal.indemnite_transport+sal.prime_rendement+sal.autres_primes
            -sal.retenue_irpp-sal.retenue_cnss-sal.retenue_maladie-sal.autres_retenues AS net
    FROM salaires sal
    JOIN agents a ON sal.agent_id = a.id
    LEFT JOIN services s ON a.service_id = s.id
    $where
    ORDER BY a.nom, a.prenoms
")->fetchAll();

$totalNet  = array_sum(array_column($salaires, 'net'));
$totalBrut = array_sum(array_column($salaires, 'brut'));

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Gestion des salaires</h1>
        <p><?= $mois_noms[$mois] . ' ' . $annee ?> — <?= count($salaires) ?> fiche<?= count($salaires)>1?'s':'' ?></p>
    </div>
    <div class="btn-group">
        <a href="?mois=<?= $mois ?>&annee=<?= $annee ?>&generer=1" class="btn btn-outline"
           onclick="return confirm('Générer les fiches pour tous les agents actifs ?')">
            <i class="fas fa-magic"></i> Générer fiches
        </a>
    </div>
</div>

<?php $msgs=['generated'=>'Fiches générées.','paid'=>'Salaire marqué payé.','updated'=>'Fiche mise à jour.']; ?>
<?php if (isset($_GET['msg']) && isset($msgs[$_GET['msg']])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $msgs[$_GET['msg']] ?></div>
<?php endif; ?>

<!-- Sélecteur mois/année -->
<div style="display:flex;gap:12px;margin-bottom:20px;align-items:center;flex-wrap:wrap">
    <select class="form-control" style="width:160px" onchange="goMonth(this)">
        <?php for ($m=1; $m<=12; $m++): ?>
        <option value="<?= $m ?>" <?= $m===$mois ? 'selected' : '' ?>><?= $mois_noms[$m] ?></option>
        <?php endfor; ?>
    </select>
    <select class="form-control" style="width:100px" id="selAnnee" onchange="goMonth()">
        <?php for ($y=date('Y')-2; $y<=date('Y')+1; $y++): ?>
        <option value="<?= $y ?>" <?= $y===$annee ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
    </select>

    <div class="btn-group" style="margin-left:auto">
        <div class="stat-card" style="padding:12px 18px;margin:0">
            <div class="stat-icon gold"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-body">
                <div class="stat-value" style="font-size:1rem"><?= formatMoney($totalNet) ?></div>
                <div class="stat-label">Masse salariale nette</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Agent</th>
                    <th>Service</th>
                    <th>Salaire base</th>
                    <th>Primes/Ind.</th>
                    <th>Retenues</th>
                    <th>Net à payer</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($salaires)): ?>
                <tr><td colspan="8">
                    <div class="empty-state">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <p>Aucune fiche de salaire pour cette période.<br>
                        <a href="?mois=<?= $mois ?>&annee=<?= $annee ?>&generer=1" style="color:var(--gold)">Générer automatiquement</a></p>
                    </div>
                </td></tr>
                <?php else: foreach ($salaires as $sal): ?>
                <tr>
                    <td>
                        <div style="font-weight:600"><?= htmlspecialchars($sal['nom'] . ' ' . $sal['prenoms']) ?></div>
                        <div style="font-size:.75rem;color:var(--slate)"><?= $sal['matricule'] ?></div>
                    </td>
                    <td><?= htmlspecialchars($sal['service_nom'] ?? '-') ?></td>
                    <td><?= formatMoney($sal['salaire_base']) ?></td>
                    <td style="color:var(--success)">+ <?= formatMoney($sal['brut'] - $sal['salaire_base']) ?></td>
                    <td style="color:var(--danger)">- <?= formatMoney($sal['total_retenues']) ?></td>
                    <td style="font-weight:700;font-size:1rem"><?= formatMoney($sal['net']) ?></td>
                    <td><?= statutBadge($sal['statut']) ?></td>
                    <td>
                        <div class="btn-group">
                            <button onclick="openEditModal(<?= htmlspecialchars(json_encode($sal)) ?>)"
                                    class="btn btn-outline btn-sm btn-icon" title="Modifier"><i class="fas fa-edit"></i></button>
                            <?php if ($sal['statut'] === 'En attente'): ?>
                            <a href="?mois=<?= $mois ?>&annee=<?= $annee ?>&payer=<?= $sal['id'] ?>"
                               class="btn btn-success btn-sm" onclick="return confirm('Marquer ce salaire comme payé ?')">
                               <i class="fas fa-check"></i> Payer
                            </a>
                            <?php endif; ?>
                            <button onclick="printSlip(<?= $sal['id'] ?>)" class="btn btn-outline btn-sm btn-icon" title="Bulletin"><i class="fas fa-print"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <?php if (!empty($salaires)): ?>
            <tfoot>
                <tr style="background:var(--navy);color:#fff">
                    <td colspan="5" style="padding:12px 16px;font-weight:700;text-transform:uppercase;letter-spacing:.5px">TOTAL MASSE SALARIALE</td>
                    <td style="padding:12px 16px;font-weight:700;font-size:1rem"><?= formatMoney($totalNet) ?></td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- Modal Edit Salaire -->
<div class="modal-overlay" id="editSalModal">
    <div class="modal" style="max-width:620px">
        <div class="modal-header">
            <span class="modal-title" id="editSalTitle">Modifier la fiche de salaire</span>
            <button class="modal-close" onclick="closeModal('editSalModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="sal_id" id="sal_id">
            <div class="modal-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="form-group">
                        <label class="form-label">Salaire de base</label>
                        <input type="number" name="salaire_base" id="es_base" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Indemnité logement</label>
                        <input type="number" name="indemnite_logement" id="es_log" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Indemnité transport</label>
                        <input type="number" name="indemnite_transport" id="es_tra" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prime de rendement</label>
                        <input type="number" name="prime_rendement" id="es_pri" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Autres primes</label>
                        <input type="number" name="autres_primes" id="es_apr" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Retenue IRPP</label>
                        <input type="number" name="retenue_irpp" id="es_irpp" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Retenue CNSS</label>
                        <input type="number" name="retenue_cnss" id="es_cnss" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Retenue maladie</label>
                        <input type="number" name="retenue_maladie" id="es_mal" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Autres retenues</label>
                        <input type="number" name="autres_retenues" id="es_aret" class="form-control">
                    </div>
                    <div class="form-group" style="grid-column:span 2">
                        <label class="form-label">Observations</label>
                        <input type="text" name="observations" id="es_obs" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editSalModal')">Annuler</button>
                <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function goMonth(sel) {
    const m = document.querySelector('select').value;
    const y = document.getElementById('selAnnee').value;
    window.location = `salaires.php?mois=${m}&annee=${y}`;
}

function openEditModal(sal) {
    document.getElementById('sal_id').value = sal.id;
    document.getElementById('editSalTitle').textContent = 'Fiche — ' + sal.nom + ' ' + sal.prenoms;
    document.getElementById('es_base').value = sal.salaire_base;
    document.getElementById('es_log').value  = sal.indemnite_logement;
    document.getElementById('es_tra').value  = sal.indemnite_transport;
    document.getElementById('es_pri').value  = sal.prime_rendement;
    document.getElementById('es_apr').value  = sal.autres_primes;
    document.getElementById('es_irpp').value = sal.retenue_irpp;
    document.getElementById('es_cnss').value = sal.retenue_cnss;
    document.getElementById('es_mal').value  = sal.retenue_maladie;
    document.getElementById('es_aret').value = sal.autres_retenues;
    document.getElementById('es_obs').value  = sal.observations || '';
    openModal('editSalModal');
}

function printSlip(id) {
    window.open('bulletin_salaire.php?id=' + id, '_blank', 'width=700,height=900');
}
</script>

<?php include '../includes/footer.php'; ?>
