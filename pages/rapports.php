<?php
require_once '../includes/config.php';
$pageTitle  = 'Rapports';
$activePage = 'rapports';
$base       = '../';

$db = getDB();

// Données pour rapports
$annee = intval($_GET['annee'] ?? date('Y'));
$mois  = intval($_GET['mois']  ?? date('n'));

$mois_noms = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

// Rapport effectifs
$effectifs = $db->query("
    SELECT s.nom as service,
        COUNT(a.id) as total,
        SUM(a.sexe='M') as hommes,
        SUM(a.sexe='F') as femmes,
        SUM(a.type_contrat='Titulaire') as titulaires,
        SUM(a.type_contrat='CDD') as cdd,
        SUM(a.type_contrat='CDI') as cdi,
        SUM(a.type_contrat='Stagiaire') as stagiaires
    FROM services s
    LEFT JOIN agents a ON a.service_id=s.id AND a.statut='Actif'
    GROUP BY s.id, s.nom
    ORDER BY total DESC
")->fetchAll();

// Rapport absences du mois
$abs_mois = $db->query("
    SELECT type_absence, COUNT(*) as nb, SUM(DATEDIFF(date_fin,date_debut)+1) as total_jours
    FROM absences
    WHERE MONTH(date_debut)=$mois AND YEAR(date_debut)=$annee
    GROUP BY type_absence ORDER BY nb DESC
")->fetchAll();

// Rapport masse salariale par service
$masse_sal = $db->query("
    SELECT s.nom as service,
        COUNT(sal.id) as nb_fiches,
        SUM(sal.salaire_base+sal.indemnite_logement+sal.indemnite_transport+sal.prime_rendement+sal.autres_primes) as brut,
        SUM(sal.retenue_irpp+sal.retenue_cnss+sal.retenue_maladie+sal.autres_retenues) as retenues,
        SUM(sal.salaire_base+sal.indemnite_logement+sal.indemnite_transport+sal.prime_rendement+sal.autres_primes
            -sal.retenue_irpp-sal.retenue_cnss-sal.retenue_maladie-sal.autres_retenues) as net
    FROM salaires sal
    JOIN agents a ON sal.agent_id=a.id
    LEFT JOIN services s ON a.service_id=s.id
    WHERE sal.mois=$mois AND sal.annee=$annee
    GROUP BY s.id, s.nom
    ORDER BY net DESC
")->fetchAll();

// Présence taux moyen mois
$taux_presence = $db->query("
    SELECT
        SUM(statut='Présent') as presents,
        SUM(statut='Absent') as absents,
        SUM(statut='Retard') as retards,
        COUNT(*) as total
    FROM presences
    WHERE MONTH(date_presence)=$mois AND YEAR(date_presence)=$annee
")->fetch();

// Agents par catégorie
$par_categorie = $db->query("
    SELECT p.categorie, COUNT(a.id) as nb
    FROM postes p
    JOIN agents a ON a.poste_id=p.id AND a.statut='Actif'
    GROUP BY p.categorie
")->fetchAll();

// Top absences agents
$top_absences = $db->query("
    SELECT CONCAT(a.nom,' ',a.prenoms) as agent, a.matricule,
           COUNT(ab.id) as nb_absences,
           SUM(DATEDIFF(ab.date_fin,ab.date_debut)+1) as total_jours
    FROM absences ab
    JOIN agents a ON ab.agent_id=a.id
    WHERE YEAR(ab.date_debut)=$annee AND ab.statut='Approuvée'
    GROUP BY a.id
    ORDER BY total_jours DESC
    LIMIT 8
")->fetchAll();

include '../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Rapports & Statistiques</h1>
        <p>Tableaux de bord et analyses du personnel</p>
    </div>
    <div class="btn-group">
        <select class="form-control" style="width:140px" onchange="goReport(this)">
            <?php for ($m=1;$m<=12;$m++): ?>
            <option value="<?= $m ?>" <?= $m===$mois?'selected':'' ?>><?= $mois_noms[$m] ?></option>
            <?php endfor; ?>
        </select>
        <select class="form-control" id="selAnneeRap" style="width:100px" onchange="goReport()">
            <?php for ($y=date('Y')-2;$y<=date('Y');$y++): ?>
            <option value="<?= $y ?>" <?= $y===$annee?'selected':'' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
        <button onclick="window.print()" class="btn btn-outline"><i class="fas fa-print"></i> Imprimer</button>
    </div>
</div>

<!-- KPIs rapides -->
<div class="stats-grid" style="margin-bottom:28px">
    <?php
    $totalActifs   = $db->query("SELECT COUNT(*) FROM agents WHERE statut='Actif'")->fetchColumn();
    $totalHommes   = $db->query("SELECT COUNT(*) FROM agents WHERE statut='Actif' AND sexe='M'")->fetchColumn();
    $totalFemmes   = $db->query("SELECT COUNT(*) FROM agents WHERE statut='Actif' AND sexe='F'")->fetchColumn();
    $totalSalaires = $db->prepare("SELECT SUM(salaire_base+indemnite_logement+indemnite_transport+prime_rendement+autres_primes-retenue_irpp-retenue_cnss-retenue_maladie-autres_retenues) FROM salaires WHERE mois=? AND annee=?");
    $totalSalaires->execute([$mois,$annee]);
    $totalSalaires = $totalSalaires->fetchColumn() ?? 0;
    $tauxP = $taux_presence['total'] > 0 ? round($taux_presence['presents']/$taux_presence['total']*100) : 0;
    ?>
    <div class="stat-card">
        <div class="stat-icon navy"><i class="fas fa-users"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $totalActifs ?></div><div class="stat-label">Agents actifs</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-male"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $totalHommes ?></div><div class="stat-label">Hommes</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon gold"><i class="fas fa-female"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $totalFemmes ?></div><div class="stat-label">Femmes</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-chart-line"></i></div>
        <div class="stat-body"><div class="stat-value"><?= $tauxP ?>%</div><div class="stat-label">Taux présence</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-body">
            <div class="stat-value" style="font-size:1rem"><?= formatMoney($totalSalaires) ?></div>
            <div class="stat-label">Masse salariale nette</div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">

    <!-- Effectifs par service -->
    <div class="card" style="margin-bottom:0">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-sitemap"></i> Effectifs par service</span>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>Service</th><th>Total</th><th>H</th><th>F</th><th>Titulaires</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($effectifs as $e): ?>
                    <tr>
                        <td style="font-weight:500"><?= htmlspecialchars($e['service']) ?></td>
                        <td><strong><?= $e['total'] ?></strong></td>
                        <td><?= $e['hommes'] ?></td>
                        <td><?= $e['femmes'] ?></td>
                        <td><?= $e['titulaires'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:var(--navy);color:#fff">
                        <td style="padding:10px 16px;font-weight:700">TOTAL</td>
                        <td style="padding:10px 16px;font-weight:700"><?= $totalActifs ?></td>
                        <td style="padding:10px 16px"><?= $totalHommes ?></td>
                        <td style="padding:10px 16px"><?= $totalFemmes ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Catégories + Absences type -->
    <div>
        <div class="card" style="margin-bottom:16px">
            <div class="card-header">
                <span class="card-title"><i class="fas fa-layer-group"></i> Répartition par catégorie</span>
            </div>
            <div class="card-body">
                <?php foreach ($par_categorie as $cat): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
                    <div>
                        <span style="font-weight:700;font-size:1.1rem">Catégorie <?= $cat['categorie'] ?></span>
                        <span style="margin-left:8px;font-size:.82rem;color:var(--slate)"><?= $cat['nb'] ?> agent<?= $cat['nb']!=1?'s':'' ?></span>
                    </div>
                    <div style="flex:1;margin:0 14px">
                        <div class="progress">
                            <div class="progress-bar" style="width:<?= $totalActifs>0?round($cat['nb']/$totalActifs*100):0 ?>%"></div>
                        </div>
                    </div>
                    <span style="font-weight:600"><?= $totalActifs>0?round($cat['nb']/$totalActifs*100):0 ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card" style="margin-bottom:0">
            <div class="card-header">
                <span class="card-title"><i class="fas fa-calendar-times"></i> Absences <?= $mois_noms[$mois] ?></span>
            </div>
            <div class="card-body" style="padding:0">
                <?php if (empty($abs_mois)): ?>
                <div class="empty-state" style="padding:24px"><i class="fas fa-check"></i><p>Aucune absence ce mois</p></div>
                <?php else: ?>
                <table><tbody>
                    <?php foreach ($abs_mois as $ab): ?>
                    <tr>
                        <td style="padding:10px 16px;font-weight:500"><?= $ab['type_absence'] ?></td>
                        <td style="padding:10px 16px"><strong><?= $ab['nb'] ?></strong> cas</td>
                        <td style="padding:10px 16px;color:var(--slate)"><?= $ab['total_jours'] ?> j total</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody></table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Masse salariale par service -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-money-bill-wave"></i> Masse salariale par service — <?= $mois_noms[$mois] . ' ' . $annee ?></span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>Service</th><th>Agents payés</th><th>Total brut</th><th>Retenues</th><th>Net total</th></tr>
            </thead>
            <tbody>
                <?php if (empty($masse_sal)): ?>
                <tr><td colspan="5" style="text-align:center;padding:20px;color:var(--slate)">Aucune donnée salariale pour cette période</td></tr>
                <?php else: foreach ($masse_sal as $ms): ?>
                <tr>
                    <td style="font-weight:500"><?= htmlspecialchars($ms['service'] ?? 'Non assigné') ?></td>
                    <td><?= $ms['nb_fiches'] ?></td>
                    <td><?= formatMoney($ms['brut']) ?></td>
                    <td style="color:var(--danger)">- <?= formatMoney($ms['retenues']) ?></td>
                    <td style="font-weight:700"><?= formatMoney($ms['net']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <?php if (!empty($masse_sal)):
                $tBrut = array_sum(array_column($masse_sal,'brut'));
                $tRet  = array_sum(array_column($masse_sal,'retenues'));
                $tNet  = array_sum(array_column($masse_sal,'net'));
            ?>
            <tfoot>
                <tr style="background:var(--navy);color:#fff">
                    <td style="padding:12px 16px;font-weight:700;text-transform:uppercase">TOTAL</td>
                    <td></td>
                    <td style="padding:12px 16px"><?= formatMoney($tBrut) ?></td>
                    <td style="padding:12px 16px">- <?= formatMoney($tRet) ?></td>
                    <td style="padding:12px 16px;font-weight:700;font-size:1rem"><?= formatMoney($tNet) ?></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- Top absences -->
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-chart-bar"></i> Top agents par jours d'absence — <?= $annee ?></span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>#</th><th>Agent</th><th>Matricule</th><th>Nb absences</th><th>Total jours</th><th>Indicateur</th></tr>
            </thead>
            <tbody>
                <?php if (empty($top_absences)): ?>
                <tr><td colspan="6" style="text-align:center;padding:20px;color:var(--slate)">Aucune absence enregistrée</td></tr>
                <?php else:
                    $maxJours = max(array_column($top_absences,'total_jours') ?: [1]);
                    foreach ($top_absences as $i => $ta): ?>
                <tr>
                    <td style="font-weight:700;color:var(--slate)"><?= $i+1 ?></td>
                    <td style="font-weight:600"><?= htmlspecialchars($ta['agent']) ?></td>
                    <td><span class="badge badge-secondary"><?= $ta['matricule'] ?></span></td>
                    <td><?= $ta['nb_absences'] ?> absence<?= $ta['nb_absences']!=1?'s':'' ?></td>
                    <td><strong><?= $ta['total_jours'] ?></strong> jours</td>
                    <td style="min-width:160px">
                        <div class="progress">
                            <div class="progress-bar" style="width:<?= round($ta['total_jours']/$maxJours*100) ?>%;background:<?= $ta['total_jours']>20?'var(--danger)':($ta['total_jours']>10?'var(--warning)':'var(--gold)') ?>"></div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function goReport(sel) {
    const m = document.querySelector('select').value;
    const y = document.getElementById('selAnneeRap').value;
    window.location = `rapports.php?mois=${m}&annee=${y}`;
}
</script>

<?php include '../includes/footer.php'; ?>
