<?php
require __DIR__ . '/includes/lib.php';
require_role(['Vendeur']);
$pdo = db();

/* ---------- Choix de la période ---------- */
function valid_date($d) {
    return is_string($d) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}
function fr_date($d) { return substr($d, 8, 2) . '/' . substr($d, 5, 2) . '/' . substr($d, 0, 4); }

$MOIS = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$today = new DateTime('today');
$moisParam = isset($_GET['mois']) ? $_GET['mois'] : '';
$du = isset($_GET['du']) ? $_GET['du'] : '';
$au = isset($_GET['au']) ? $_GET['au'] : '';

if (preg_match('/^(\d{4})-(\d{2})$/', $moisParam, $m) && (int)$m[2] >= 1 && (int)$m[2] <= 12) {
    $du = $moisParam . '-01';
    $au = date('Y-m-t', strtotime($du));
} elseif (valid_date($du) && valid_date($au)) {
    if ($du > $au) { $t = $du; $du = $au; $au = $t; }
} else {
    $du = $today->format('Y-m-01');
    $au = $today->format('Y-m-t');
}
$sameMonth = (substr($du, 0, 7) === substr($au, 0, 7)) && substr($du, 8, 2) === '01' && $au === date('Y-m-t', strtotime($du));
$label = $sameMonth ? ucfirst($MOIS[(int)substr($du, 5, 2)]) . ' ' . substr($du, 0, 4) : 'du ' . fr_date($du) . ' au ' . fr_date($au);

$y = (int)$today->format('Y');
$prev = new DateTime('first day of last month');
$quick = [
    'Ce mois'          => [$today->format('Y-m-01'), $today->format('Y-m-t')],
    'Mois précédent'   => [$prev->format('Y-m-01'), $prev->format('Y-m-t')],
    'Cette année'      => ["$y-01-01", "$y-12-31"],
    'Année précédente' => [($y - 1) . '-01-01', ($y - 1) . '-12-31'],
];

/* ---------- Données ---------- */
$q = function ($sql) use ($pdo, $du, $au) {
    $st = $pdo->prepare($sql);
    $st->execute([$du, $au]);
    return $st;
};
$kpi = $q("SELECT COUNT(*) AS n, COALESCE(SUM(TOTAL_VENTE), 0) AS t FROM VENTE WHERE STATUT_VENTE = 'Validée' AND DATE_VENTE BETWEEN ? AND ?")->fetch();
$qte = (int)$q("SELECT COALESCE(SUM(l.QTE_VENDUE), 0) FROM LIGNE_VENTE l JOIN VENTE v ON v.ID_VENTE = l.ID_VENTE WHERE v.STATUT_VENTE = 'Validée' AND v.DATE_VENTE BETWEEN ? AND ?")->fetchColumn();
$annul = (int)$q("SELECT COUNT(*) FROM VENTE WHERE STATUT_VENTE = 'Annulée' AND DATE_VENTE BETWEEN ? AND ?")->fetchColumn();

$parProduit = $q("SELECT p.REF_PROD, p.DES_PROD, c.NOM_CAT, SUM(l.QTE_VENDUE) AS q, SUM(l.QTE_VENDUE * l.PRIX_VENTE_U) AS t
    FROM LIGNE_VENTE l JOIN VENTE v ON v.ID_VENTE = l.ID_VENTE JOIN PRODUIT p ON p.ID_PROD = l.ID_PROD JOIN CATEGORIE c ON c.ID_CAT = p.ID_CAT
    WHERE v.STATUT_VENTE = 'Validée' AND v.DATE_VENTE BETWEEN ? AND ?
    GROUP BY p.ID_PROD, p.REF_PROD, p.DES_PROD, c.NOM_CAT ORDER BY t DESC")->fetchAll();

$parCategorie = $q("SELECT c.NOM_CAT, SUM(l.QTE_VENDUE) AS q, SUM(l.QTE_VENDUE * l.PRIX_VENTE_U) AS t
    FROM LIGNE_VENTE l JOIN VENTE v ON v.ID_VENTE = l.ID_VENTE JOIN PRODUIT p ON p.ID_PROD = l.ID_PROD JOIN CATEGORIE c ON c.ID_CAT = p.ID_CAT
    WHERE v.STATUT_VENTE = 'Validée' AND v.DATE_VENTE BETWEEN ? AND ?
    GROUP BY c.ID_CAT, c.NOM_CAT ORDER BY t DESC")->fetchAll();

$parClient = $q("SELECT c.NOM_CLI, COUNT(*) AS n, SUM(v.TOTAL_VENTE) AS t
    FROM VENTE v JOIN CLIENT c ON c.ID_CLI = v.ID_CLI
    WHERE v.STATUT_VENTE = 'Validée' AND v.DATE_VENTE BETWEEN ? AND ?
    GROUP BY c.ID_CLI, c.NOM_CLI ORDER BY t DESC")->fetchAll();

$parVendeur = $q("SELECT u.NOM_USER, COUNT(*) AS n, SUM(v.TOTAL_VENTE) AS t
    FROM VENTE v JOIN UTILISATEUR u ON u.ID_USER = v.ID_USER
    WHERE v.STATUT_VENTE = 'Validée' AND v.DATE_VENTE BETWEEN ? AND ?
    GROUP BY u.ID_USER, u.NOM_USER ORDER BY t DESC")->fetchAll();

$jours = (int)(new DateTime($du))->diff(new DateTime($au))->days + 1;
$parMois = $jours > 62;
if ($parMois) {
    $evol = $q("SELECT DATE_FORMAT(DATE_VENTE, '%Y-%m') AS d, COUNT(*) AS n, SUM(TOTAL_VENTE) AS t FROM VENTE
        WHERE STATUT_VENTE = 'Validée' AND DATE_VENTE BETWEEN ? AND ? GROUP BY d ORDER BY d")->fetchAll();
} else {
    $evol = $q("SELECT DATE_VENTE AS d, COUNT(*) AS n, SUM(TOTAL_VENTE) AS t FROM VENTE
        WHERE STATUT_VENTE = 'Validée' AND DATE_VENTE BETWEEN ? AND ? GROUP BY d ORDER BY d")->fetchAll();
}
$maxEvol = 0; foreach ($evol as $e) { if ($e['t'] > $maxEvol) { $maxEvol = $e['t']; } }

/* ---------- Export Excel (CSV) ---------- */
$export = isset($_GET['export']) ? $_GET['export'] : '';
if ($export === 'produits' || $export === 'ventes') {
    ini_set('display_errors', '0');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ventes_' . $export . '_' . $du . '_' . $au . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $nf = function ($v) { return number_format((float)$v, 2, ',', ''); };
    if ($export === 'produits') {
        fputcsv($out, ['Référence', 'Désignation', 'Catégorie', 'Quantité vendue', 'Chiffre d\'affaires'], ';', '"', '\\');
        foreach ($parProduit as $r) {
            fputcsv($out, [$r['REF_PROD'], $r['DES_PROD'], $r['NOM_CAT'], $r['q'], $nf($r['t'])], ';', '"', '\\');
        }
    } else {
        fputcsv($out, ['N° vente', 'Date', 'Client', 'Vendeur', 'N° facture', 'Total'], ';', '"', '\\');
        $st = $pdo->prepare("SELECT v.ID_VENTE, v.DATE_VENTE, c.NOM_CLI, u.NOM_USER, f.NUM_FACT, v.TOTAL_VENTE
            FROM VENTE v JOIN CLIENT c ON c.ID_CLI = v.ID_CLI JOIN UTILISATEUR u ON u.ID_USER = v.ID_USER
            LEFT JOIN FACTURE f ON f.ID_VENTE = v.ID_VENTE
            WHERE v.STATUT_VENTE = 'Validée' AND v.DATE_VENTE BETWEEN ? AND ? ORDER BY v.DATE_VENTE, v.ID_VENTE");
        $st->execute([$du, $au]);
        foreach ($st->fetchAll() as $r) {
            fputcsv($out, [$r['ID_VENTE'], fr_date($r['DATE_VENTE']), $r['NOM_CLI'], $r['NOM_USER'], $r['NUM_FACT'], $nf($r['TOTAL_VENTE'])], ';', '"', '\\');
        }
    }
    fclose($out);
    exit;
}

$moyen = $kpi['n'] > 0 ? $kpi['t'] / $kpi['n'] : 0;
$totalCA = (float)$kpi['t'];
$qs = 'du=' . urlencode($du) . '&au=' . urlencode($au);
$title = 'Rapports de ventes';
include __DIR__ . '/includes/header.php';
?>
<h1>Rapports de ventes</h1>

<div class="card noprint">
    <div class="toolbar" style="margin-bottom:8px">
        <?php foreach ($quick as $nom => $p): ?>
            <a class="btn light" href="rapports.php?du=<?= h($p[0]) ?>&au=<?= h($p[1]) ?>"><?= h($nom) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="toolbar" style="margin-bottom:0">
        <form method="get" class="toolbar" style="margin:0">
            <label>Choisir un mois<input type="month" name="mois" value="<?= $sameMonth ? h(substr($du, 0, 7)) : '' ?>" required></label>
            <button class="btn">Afficher</button>
        </form>
        <form method="get" class="toolbar" style="margin:0">
            <label>Du<input type="date" name="du" value="<?= h($du) ?>" required></label>
            <label>Au<input type="date" name="au" value="<?= h($au) ?>" required></label>
            <button class="btn">Afficher la période</button>
        </form>
    </div>
</div>

<h2 style="font-size:19px">Période : <?= h($label) ?></h2>
<div class="stats">
    <div class="stat">Chiffre d'affaires<b><?= h(money($kpi['t'])) ?></b></div>
    <div class="stat">Ventes validées<b><?= (int)$kpi['n'] ?></b></div>
    <div class="stat">Panier moyen<b><?= h(money($moyen)) ?></b></div>
    <div class="stat">Articles vendus<b><?= $qte ?></b></div>
    <div class="stat">Ventes annulées<b><?= $annul ?></b></div>
</div>

<p class="noprint">
    <a class="btn ok" href="rapports.php?export=produits&<?= $qs ?>">Exporter Excel : ventes par produit</a>
    <a class="btn ok" href="rapports.php?export=ventes&<?= $qs ?>">Exporter Excel : liste des ventes</a>
    <button type="button" class="btn light" onclick="window.print()">Imprimer</button>
</p>

<div class="card table-wrap">
    <h2 style="padding:14px 14px 0">Évolution <?= $parMois ? 'par mois' : 'par jour' ?></h2>
    <table>
        <tr><th><?= $parMois ? 'Mois' : 'Date' ?></th><th class="right">Ventes</th><th class="right">Total</th><th style="width:35%"></th></tr>
        <?php foreach ($evol as $e): ?>
        <tr><td><?= $parMois ? h($MOIS[(int)substr($e['d'], 5, 2)] . ' ' . substr($e['d'], 0, 4)) : h(fr_date($e['d'])) ?></td>
            <td class="right"><?= (int)$e['n'] ?></td><td class="right"><?= h(money($e['t'])) ?></td>
            <td><div class="bar" style="width:<?= $maxEvol > 0 ? max(2, round($e['t'] / $maxEvol * 100)) : 0 ?>%"></div></td></tr>
        <?php endforeach; ?>
        <?php if (!$evol): ?><tr><td colspan="4" class="muted">Aucune vente validée sur cette période.</td></tr><?php endif; ?>
    </table>
</div>

<div class="card table-wrap">
    <h2 style="padding:14px 14px 0">Ce qui a été vendu, par produit</h2>
    <table>
        <tr><th>Référence</th><th>Désignation</th><th>Catégorie</th><th class="right">Quantité</th><th class="right">Chiffre d'affaires</th><th class="right">Part</th></tr>
        <?php foreach ($parProduit as $r): ?>
        <tr><td><?= h($r['REF_PROD']) ?></td><td><?= h($r['DES_PROD']) ?></td><td><?= h($r['NOM_CAT']) ?></td>
            <td class="right"><b><?= (int)$r['q'] ?></b></td><td class="right"><?= h(money($r['t'])) ?></td>
            <td class="right"><?= $totalCA > 0 ? h(round($r['t'] / $totalCA * 100)) . ' %' : '' ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$parProduit): ?><tr><td colspan="6" class="muted">Aucune vente validée sur cette période.</td></tr><?php endif; ?>
    </table>
</div>

<div class="card table-wrap">
    <h2 style="padding:14px 14px 0">Par catégorie</h2>
    <table>
        <tr><th>Catégorie</th><th class="right">Quantité</th><th class="right">Chiffre d'affaires</th></tr>
        <?php foreach ($parCategorie as $r): ?>
        <tr><td><?= h($r['NOM_CAT']) ?></td><td class="right"><?= (int)$r['q'] ?></td><td class="right"><?= h(money($r['t'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$parCategorie): ?><tr><td colspan="3" class="muted">Aucune vente validée sur cette période.</td></tr><?php endif; ?>
    </table>
</div>

<div class="card table-wrap">
    <h2 style="padding:14px 14px 0">Par client</h2>
    <table>
        <tr><th>Client</th><th class="right">Ventes</th><th class="right">Total</th></tr>
        <?php foreach ($parClient as $r): ?>
        <tr><td><?= h($r['NOM_CLI']) ?></td><td class="right"><?= (int)$r['n'] ?></td><td class="right"><?= h(money($r['t'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$parClient): ?><tr><td colspan="3" class="muted">Aucune vente validée sur cette période.</td></tr><?php endif; ?>
    </table>
</div>

<div class="card table-wrap">
    <h2 style="padding:14px 14px 0">Par vendeur</h2>
    <table>
        <tr><th>Vendeur</th><th class="right">Ventes</th><th class="right">Total</th></tr>
        <?php foreach ($parVendeur as $r): ?>
        <tr><td><?= h($r['NOM_USER']) ?></td><td class="right"><?= (int)$r['n'] ?></td><td class="right"><?= h(money($r['t'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$parVendeur): ?><tr><td colspan="3" class="muted">Aucune vente validée sur cette période.</td></tr><?php endif; ?>
    </table>
</div>
<p class="muted">Seules les ventes <b>validées</b> sont comptées. Les ventes en cours et annulées sont exclues des montants.</p>
<?php include __DIR__ . '/includes/footer.php';
