<?php
require_once '../includes/config.php';
$pageTitle  = 'Fiche agent';
$activePage = 'agents';
$base       = '../';

$db = getDB();
$id = intval($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT a.*, s.nom as service_nom, p.libelle as poste_nom, p.categorie, p.grade
    FROM agents a
    LEFT JOIN services s ON a.service_id = s.id
    LEFT JOIN postes   p ON a.poste_id   = p.id
    WHERE a.id = ?
");
$stmt->execute([$id]);
$ag = $stmt->fetch();

if (!$ag) { header('Location: agents.php'); exit; }

// Congés
$conge = $db->prepare("SELECT * FROM conges WHERE agent_id=? AND annee=?");
$conge->execute([$id, date('Y')]);
$conge = $conge->fetch();

// Absences
$absences = $db->prepare("
    SELECT *, DATEDIFF(date_fin,date_debut)+1 as nb_jours
    FROM absences WHERE agent_id=? ORDER BY date_debut DESC LIMIT 10
");
$absences->execute([$id]);
$absences = $absences->fetchAll();

// Salaires
$salaires = $db->prepare("
    SELECT *, salaire_base+indemnite_logement+indemnite_transport+prime_rendement+autres_primes
              -retenue_irpp-retenue_cnss-retenue_maladie-autres_retenues AS net
    FROM salaires WHERE agent_id=? ORDER BY annee DESC, mois DESC LIMIT 6
");
$salaires->execute([$id]);
$salaires = $salaires->fetchAll();

$pageTitle = 'Fiche — ' . $ag['nom'] . ' ' . $ag['prenoms'];

$mois_noms = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="breadcrumb">
            <a href="agents.php">Agents</a>
            <i class="fas fa-chevron-right" style="font-size:.65rem"></i>
            <span>Fiche agent</span>
        </div>
        <h1><?= htmlspecialchars($ag['nom'] . ' ' . $ag['prenoms']) ?></h1>
    </div>
    <div class="btn-group">
        <a href="agent_edit.php?id=<?= $id ?>" class="btn btn-gold"><i class="fas fa-edit"></i> Modifier</a>
        <button onclick="window.print()" class="btn btn-outline"><i class="fas fa-print"></i> Imprimer</button>
        <a href="agents.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'added'): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Agent enregistré avec succès. Matricule : <strong><?= $ag['matricule'] ?></strong></div>
<?php endif; ?>

<div class="agent-profile">
    <!-- Carte profil -->
    <div>
        <div class="profile-card">
            <div class="profile-avatar">
                <?= strtoupper(substr($ag['nom'], 0, 1)) ?>
            </div>
            <div class="profile-name"><?= htmlspecialchars($ag['prenoms'] . ' ' . $ag['nom']) ?></div>
            <div class="profile-post"><?= htmlspecialchars($ag['poste_nom'] ?? '-') ?></div>
            <div class="profile-mat"><?= $ag['matricule'] ?></div>
            <div style="margin-top:12px"><?= statutBadge($ag['statut']) ?></div>

            <div class="profile-stats">
                <div class="profile-stat">
                    <div class="profile-stat-val"><?= age($ag['date_naissance']) ?></div>
                    <div class="profile-stat-lbl">Âge</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-val"><?= anciennete($ag['date_embauche']) ?></div>
                    <div class="profile-stat-lbl">Ancienneté</div>
                </div>
                <?php if ($conge): ?>
                <div class="profile-stat">
                    <div class="profile-stat-val"><?= $conge['jours_droits'] - $conge['jours_pris'] ?></div>
                    <div class="profile-stat-lbl">Congés restants</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-val"><?= $conge['jours_pris'] ?></div>
                    <div class="profile-stat-lbl">Congés pris</div>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($conge): ?>
            <div style="margin-top:14px">
                <div style="font-size:.75rem;color:var(--slate);margin-bottom:5px">Congés <?= date('Y') ?></div>
                <div class="progress">
                    <div class="progress-bar" style="width:<?= round($conge['jours_pris']/$conge['jours_droits']*100) ?>%"></div>
                </div>
                <div style="font-size:.72rem;color:var(--slate);margin-top:4px;text-align:right">
                    <?= $conge['jours_pris'] ?>/<?= $conge['jours_droits'] ?> jours
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Infos contact -->
        <div class="card" style="margin-top:16px">
            <div class="card-header">
                <span class="card-title" style="font-size:.9rem"><i class="fas fa-address-card"></i> Contact</span>
            </div>
            <div class="card-body" style="padding:16px">
                <?php if ($ag['email']): ?>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;font-size:.87rem">
                    <i class="fas fa-envelope" style="color:var(--gold);width:16px"></i>
                    <span><?= htmlspecialchars($ag['email']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($ag['telephone']): ?>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;font-size:.87rem">
                    <i class="fas fa-phone" style="color:var(--gold);width:16px"></i>
                    <span><?= htmlspecialchars($ag['telephone']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($ag['adresse']): ?>
                <div style="display:flex;align-items:flex-start;gap:10px;font-size:.87rem">
                    <i class="fas fa-map-marker-alt" style="color:var(--gold);width:16px;margin-top:3px"></i>
                    <span><?= htmlspecialchars($ag['adresse']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Détails -->
    <div>
        <!-- Onglets -->
        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab(this,'tab-info')"><i class="fas fa-info-circle"></i> Informations</button>
            <button class="tab-btn" onclick="switchTab(this,'tab-absences')"><i class="fas fa-calendar-times"></i> Absences</button>
            <button class="tab-btn" onclick="switchTab(this,'tab-salaires')"><i class="fas fa-money-bill"></i> Salaires</button>
        </div>

        <!-- Tab: Infos -->
        <div class="tab-content active" id="tab-info">
            <div class="card">
                <div class="card-header"><span class="card-title"><i class="fas fa-user"></i> État civil</span></div>
                <div class="card-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Nom complet</span>
                            <span class="info-value"><?= htmlspecialchars($ag['nom'] . ' ' . $ag['prenoms']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Matricule</span>
                            <span class="info-value"><?= $ag['matricule'] ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Date de naissance</span>
                            <span class="info-value"><?= formatDate($ag['date_naissance']) ?> (<?= age($ag['date_naissance']) ?> ans)</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Lieu de naissance</span>
                            <span class="info-value"><?= htmlspecialchars($ag['lieu_naissance'] ?: '-') ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Sexe</span>
                            <span class="info-value"><?= $ag['sexe'] === 'M' ? 'Masculin' : 'Féminin' ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Nationalité</span>
                            <span class="info-value"><?= htmlspecialchars($ag['nationalite']) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><span class="card-title"><i class="fas fa-briefcase"></i> Situation professionnelle</span></div>
                <div class="card-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Service</span>
                            <span class="info-value"><?= htmlspecialchars($ag['service_nom'] ?? '-') ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Poste</span>
                            <span class="info-value"><?= htmlspecialchars($ag['poste_nom'] ?? '-') ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Catégorie</span>
                            <span class="info-value"><?= $ag['categorie'] ?? '-' ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Grade</span>
                            <span class="info-value"><?= htmlspecialchars($ag['grade'] ?? '-') ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Type de contrat</span>
                            <span class="info-value"><?= $ag['type_contrat'] ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Date d'embauche</span>
                            <span class="info-value"><?= formatDate($ag['date_embauche']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Ancienneté</span>
                            <span class="info-value"><?= anciennete($ag['date_embauche']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Salaire de base</span>
                            <span class="info-value" style="font-weight:700;color:var(--success)"><?= formatMoney($ag['salaire_base']) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Absences -->
        <div class="tab-content" id="tab-absences">
            <div class="card">
                <div class="card-header">
                    <span class="card-title"><i class="fas fa-calendar-times"></i> Historique des absences</span>
                    <a href="absences.php?agent=<?= $id ?>" class="btn btn-gold btn-sm">+ Nouvelle absence</a>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr><th>Type</th><th>Du</th><th>Au</th><th>Jours</th><th>Statut</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($absences)): ?>
                            <tr><td colspan="5"><div class="empty-state"><i class="fas fa-check"></i><p>Aucune absence</p></div></td></tr>
                            <?php else: foreach ($absences as $ab): ?>
                            <tr>
                                <td><?= $ab['type_absence'] ?></td>
                                <td><?= formatDate($ab['date_debut']) ?></td>
                                <td><?= formatDate($ab['date_fin']) ?></td>
                                <td><strong><?= $ab['nb_jours'] ?></strong></td>
                                <td><?= statutBadge($ab['statut']) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab: Salaires -->
        <div class="tab-content" id="tab-salaires">
            <div class="card">
                <div class="card-header">
                    <span class="card-title"><i class="fas fa-money-bill"></i> Historique des salaires</span>
                    <a href="salaires.php?agent=<?= $id ?>" class="btn btn-gold btn-sm">Gérer</a>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr><th>Période</th><th>Brut</th><th>Retenues</th><th>Net à payer</th><th>Statut</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($salaires)): ?>
                            <tr><td colspan="5"><div class="empty-state"><i class="fas fa-file-invoice-dollar"></i><p>Aucun salaire</p></div></td></tr>
                            <?php else: foreach ($salaires as $sal):
                                $brut     = $sal['salaire_base']+$sal['indemnite_logement']+$sal['indemnite_transport']+$sal['prime_rendement']+$sal['autres_primes'];
                                $retenues = $sal['retenue_irpp']+$sal['retenue_cnss']+$sal['retenue_maladie']+$sal['autres_retenues'];
                            ?>
                            <tr>
                                <td><?= $mois_noms[$sal['mois']] . ' ' . $sal['annee'] ?></td>
                                <td><?= formatMoney($brut) ?></td>
                                <td style="color:var(--danger)">- <?= formatMoney($retenues) ?></td>
                                <td style="font-weight:700;color:var(--success)"><?= formatMoney($sal['net']) ?></td>
                                <td><?= statutBadge($sal['statut']) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function switchTab(btn, tabId) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(tabId).classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>
