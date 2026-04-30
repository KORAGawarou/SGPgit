<?php
require_once '../includes/config.php';


$db  = getDB();
$id  = intval($_GET['id'] ?? 0);

$sal = $db->prepare("
    SELECT sal.*, a.nom, a.prenoms, a.matricule, p.libelle as poste, p.categorie, p.grade,
           s.nom as service, a.date_embauche,
           sal.salaire_base+sal.indemnite_logement+sal.indemnite_transport+sal.prime_rendement+sal.autres_primes AS brut,
           sal.retenue_irpp+sal.retenue_cnss+sal.retenue_maladie+sal.autres_retenues AS total_retenues,
           sal.salaire_base+sal.indemnite_logement+sal.indemnite_transport+sal.prime_rendement+sal.autres_primes
               -sal.retenue_irpp-sal.retenue_cnss-sal.retenue_maladie-sal.autres_retenues AS net
    FROM salaires sal
    JOIN agents a ON sal.agent_id = a.id
    LEFT JOIN postes p ON a.poste_id = p.id
    LEFT JOIN services s ON a.service_id = s.id
    WHERE sal.id=?
");
$sal->execute([$id]);
$sal = $sal->fetch();
if (!$sal) die('Fiche introuvable.');

$mois_noms = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bulletin de salaire — <?= $sal['nom'] ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Source Sans 3', sans-serif; font-size: 13px; color: #0d1f3c; background: #fff; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #0d1f3c; padding-bottom: 14px; margin-bottom: 18px; }
        .header-left h1 { font-family: 'Playfair Display', serif; font-size: 1.3rem; color: #0d1f3c; }
        .header-left p { font-size: .8rem; color: #64748b; }
        .header-right { text-align: right; }
        .bulletin-title { font-family: 'Playfair Display', serif; font-size: 1.1rem; background: #0d1f3c; color: #fff; padding: 8px 18px; border-radius: 6px; text-align: center; margin-bottom: 16px; }
        .agent-info { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 18px; background: #f8f6f1; padding: 14px; border-radius: 8px; }
        .info-item label { display: block; font-size: .72rem; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 2px; }
        .info-item span { font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th { background: #0d1f3c; color: #fff; padding: 8px 12px; text-align: left; font-size: .8rem; }
        td { padding: 7px 12px; border-bottom: 1px solid #e2e0d8; }
        tr:nth-child(even) td { background: #f8f6f1; }
        .total-row td { font-weight: 700; background: #c8a84b !important; color: #0d1f3c; }
        .net-row td { font-weight: 700; font-size: 1rem; background: #0d1f3c !important; color: #fff; }
        .footer { margin-top: 30px; display: flex; justify-content: space-between; }
        .sign-box { border-top: 1px solid #ccc; padding-top: 8px; width: 200px; text-align: center; font-size: .8rem; color: #64748b; }
        @media print { body { padding: 15px; } }
    </style>
</head>
<body>
<div class="header">
    <div class="header-left">
        <h1>🏛 MAIRIE OUASSA-PEHUNCO</h1>
        <p>Service des Ressources Humaines<br>République du Bénin</p>
    </div>
    <div class="header-right" style="font-size:.82rem;color:#64748b">
        N° <?= $sal['id'] ?>/<?= $sal['annee'] ?><br>
        Édité le <?= date('d/m/Y') ?>
    </div>
</div>

<div class="bulletin-title">BULLETIN DE SALAIRE — <?= strtoupper($mois_noms[$sal['mois']]) . ' ' . $sal['annee'] ?></div>

<div class="agent-info">
    <div class="info-item"><label>Matricule</label><span><?= $sal['matricule'] ?></span></div>
    <div class="info-item"><label>Nom & Prénoms</label><span><?= htmlspecialchars($sal['nom'] . ' ' . $sal['prenoms']) ?></span></div>
    <div class="info-item"><label>Grade / Catégorie</label><span><?= htmlspecialchars($sal['grade'] ?? '') ?> (Cat. <?= $sal['categorie'] ?? '-' ?>)</span></div>
    <div class="info-item"><label>Poste</label><span><?= htmlspecialchars($sal['poste'] ?? '-') ?></span></div>
    <div class="info-item"><label>Service</label><span><?= htmlspecialchars($sal['service'] ?? '-') ?></span></div>
    <div class="info-item"><label>Date d'embauche</label><span><?= formatDate($sal['date_embauche']) ?></span></div>
</div>

<table>
    <thead><tr><th colspan="2">RÉMUNÉRATIONS</th><th>Montant (FCFA)</th></tr></thead>
    <tbody>
        <tr><td colspan="2">Salaire de base</td><td><?= number_format($sal['salaire_base'],0,',',' ') ?></td></tr>
        <?php if ($sal['indemnite_logement']): ?>
        <tr><td colspan="2">Indemnité de logement</td><td><?= number_format($sal['indemnite_logement'],0,',',' ') ?></td></tr>
        <?php endif; ?>
        <?php if ($sal['indemnite_transport']): ?>
        <tr><td colspan="2">Indemnité de transport</td><td><?= number_format($sal['indemnite_transport'],0,',',' ') ?></td></tr>
        <?php endif; ?>
        <?php if ($sal['prime_rendement']): ?>
        <tr><td colspan="2">Prime de rendement</td><td><?= number_format($sal['prime_rendement'],0,',',' ') ?></td></tr>
        <?php endif; ?>
        <?php if ($sal['autres_primes']): ?>
        <tr><td colspan="2">Autres primes</td><td><?= number_format($sal['autres_primes'],0,',',' ') ?></td></tr>
        <?php endif; ?>
        <tr class="total-row"><td colspan="2">TOTAL BRUT</td><td><?= number_format($sal['brut'],0,',',' ') ?></td></tr>
    </tbody>
</table>

<table>
    <thead><tr><th colspan="2">RETENUES</th><th>Montant (FCFA)</th></tr></thead>
    <tbody>
        <?php if ($sal['retenue_irpp']): ?>
        <tr><td colspan="2">Impôt sur le Revenu des Personnes Physiques (IRPP)</td><td><?= number_format($sal['retenue_irpp'],0,',',' ') ?></td></tr>
        <?php endif; ?>
        <?php if ($sal['retenue_cnss']): ?>
        <tr><td colspan="2">Cotisation CNSS (salarié)</td><td><?= number_format($sal['retenue_cnss'],0,',',' ') ?></td></tr>
        <?php endif; ?>
        <?php if ($sal['retenue_maladie']): ?>
        <tr><td colspan="2">Assurance maladie</td><td><?= number_format($sal['retenue_maladie'],0,',',' ') ?></td></tr>
        <?php endif; ?>
        <?php if ($sal['autres_retenues']): ?>
        <tr><td colspan="2">Autres retenues</td><td><?= number_format($sal['autres_retenues'],0,',',' ') ?></td></tr>
        <?php endif; ?>
        <tr class="total-row"><td colspan="2">TOTAL RETENUES</td><td><?= number_format($sal['total_retenues'],0,',',' ') ?></td></tr>
    </tbody>
</table>

<table>
    <tbody>
        <tr class="net-row">
            <td colspan="2">NET À PAYER</td>
            <td><?= number_format($sal['net'],0,',',' ') ?> FCFA</td>
        </tr>
    </tbody>
</table>

<?php if ($sal['observations']): ?>
<p style="font-size:.82rem;color:#64748b;margin-top:10px"><em>Observations : <?= htmlspecialchars($sal['observations']) ?></em></p>
<?php endif; ?>

<div class="footer">
    <div class="sign-box">L'agent<br><br><br><br>(Signature)</div>
    <div class="sign-box">Le Chef de Service RH<br><br><br><br>(Cachet & Signature)</div>
    <div class="sign-box">Le Secrétaire Général<br><br><br><br>(Cachet & Signature)</div>
</div>

<script>window.onload = () => window.print();</script>
</body>
</html>
