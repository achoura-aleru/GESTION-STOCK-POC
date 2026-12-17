<?php
require __DIR__ . '/includes/lib.php';
require_login();
$pdo = db();
$nbProd   = (int)$pdo->query('SELECT COUNT(*) FROM PRODUIT')->fetchColumn();
$nbAlerte = (int)$pdo->query('SELECT COUNT(*) FROM v_produits_a_reapprovisionner')->fetchColumn();
$valStock = (float)$pdo->query('SELECT COALESCE(SUM(QTE_STOCK * PRIX_ACHAT), 0) FROM PRODUIT')->fetchColumn();
$jour = $pdo->query("SELECT COUNT(*) AS n, COALESCE(SUM(TOTAL_VENTE), 0) AS t FROM VENTE WHERE DATE_VENTE = CURDATE() AND STATUT_VENTE = 'Validée'")->fetch();
$alertes = $pdo->query('SELECT * FROM v_produits_a_reapprovisionner ORDER BY QTE_STOCK LIMIT 8')->fetchAll();
$mvts = $pdo->query('SELECT * FROM v_historique_mouvements ORDER BY ID_MVT DESC LIMIT 8')->fetchAll();
$title = 'Tableau de bord';
include __DIR__ . '/includes/header.php';
?>
<h1>Tableau de bord</h1>
<div class="stats">
    <div class="stat">Produits référencés<b><?= $nbProd ?></b></div>
    <div class="stat <?= $nbAlerte ? 'alert' : '' ?>">Produits à réapprovisionner<b><?= $nbAlerte ?></b></div>
    <div class="stat">Valeur du stock (prix d'achat)<b><?= h(money($valStock)) ?></b></div>
    <div class="stat">Ventes validées aujourd'hui<b><?= (int)$jour['n'] ?> &middot; <?= h(money($jour['t'])) ?></b></div>
</div>
<div class="card table-wrap">
    <h2 style="padding:14px 14px 0">Produits à réapprovisionner</h2>
    <table>
        <tr><th>Référence</th><th>Désignation</th><th class="right">Stock</th><th class="right">Seuil</th></tr>
        <?php foreach ($alertes as $a): ?>
        <tr><td><?= h($a['REF_PROD']) ?></td><td><?= h($a['DES_PROD']) ?></td>
            <td class="right"><b><?= (int)$a['QTE_STOCK'] ?></b></td><td class="right"><?= (int)$a['SEUIL_ALERTE'] ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$alertes): ?><tr><td colspan="4" class="muted">Aucun produit sous le seuil d'alerte.</td></tr><?php endif; ?>
    </table>
</div>
<div class="card table-wrap">
    <h2 style="padding:14px 14px 0">Derniers mouvements de stock</h2>
    <table>
        <tr><th>Date</th><th>Type</th><th>Produit</th><th class="right">Qté</th><th>Origine</th></tr>
        <?php foreach ($mvts as $m): ?>
        <tr><td><?= h($m['DATE_MVT']) ?></td>
            <td><span class="pill <?= $m['TYPE_MVT'] === 'Sortie' ? 'sortie' : 'entree' ?>"><?= h($m['TYPE_MVT']) ?></span></td>
            <td><?= h($m['DES_PROD']) ?></td><td class="right"><?= (int)$m['QTE_MVT'] ?></td><td><?= h($m['ORIGINE']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$mvts): ?><tr><td colspan="5" class="muted">Aucun mouvement pour le moment.</td></tr><?php endif; ?>
    </table>
</div>
<?php include __DIR__ . '/includes/footer.php';
