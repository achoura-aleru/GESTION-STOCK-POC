<?php
require __DIR__ . '/includes/lib.php';
require_role(['Magasinier']);
$pdo = db();
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

if ($id) {
    $st = $pdo->prepare('SELECT a.*, f.NOM_FOUR, u.NOM_USER FROM APPROVISIONNEMENT a
                         JOIN FOURNISSEUR f ON f.ID_FOUR = a.ID_FOUR JOIN UTILISATEUR u ON u.ID_USER = a.ID_USER WHERE a.ID_APPRO = ?');
    $st->execute([$id]); $a = $st->fetch();
    if (!$a) { http_response_code(404); exit('Approvisionnement introuvable.'); }
    $st = $pdo->prepare('SELECT l.*, p.REF_PROD, p.DES_PROD FROM LIGNE_APPRO l JOIN PRODUIT p ON p.ID_PROD = l.ID_PROD WHERE l.ID_APPRO = ?');
    $st->execute([$id]); $lignes = $st->fetchAll();
    $total = 0; foreach ($lignes as $l) { $total += $l['QTE_APPRO'] * $l['PRIX_ACHAT_U']; }
    $title = 'Approvisionnement n° ' . $id;
    include __DIR__ . '/includes/header.php';
    ?>
    <h1>Approvisionnement n° <?= (int)$id ?></h1>
    <div class="card">
        Date : <b><?= h($a['DATE_APPRO']) ?></b> &middot; Bon de livraison : <b><?= h($a['NUM_BL']) ?></b><br>
        Fournisseur : <b><?= h($a['NOM_FOUR']) ?></b> &middot; Saisi par : <?= h($a['NOM_USER']) ?>
    </div>
    <div class="card table-wrap"><table>
        <tr><th>Produit</th><th class="right">Quantité reçue</th><th class="right">Prix d'achat</th><th class="right">Sous-total</th></tr>
        <?php foreach ($lignes as $l): ?>
        <tr><td><?= h($l['REF_PROD']) ?> - <?= h($l['DES_PROD']) ?></td><td class="right"><?= (int)$l['QTE_APPRO'] ?></td>
            <td class="right"><?= h(money($l['PRIX_ACHAT_U'])) ?></td><td class="right"><?= h(money($l['QTE_APPRO'] * $l['PRIX_ACHAT_U'])) ?></td></tr>
        <?php endforeach; ?></table></div>
    <div class="total">Total : <?= h(money($total)) ?></div>
    <p><a href="approvisionnements.php">&larr; Retour à la liste</a></p>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$rows = $pdo->query('SELECT a.ID_APPRO, a.DATE_APPRO, a.NUM_BL, f.NOM_FOUR, u.NOM_USER,
        (SELECT COALESCE(SUM(l.QTE_APPRO * l.PRIX_ACHAT_U), 0) FROM LIGNE_APPRO l WHERE l.ID_APPRO = a.ID_APPRO) AS TOTAL
    FROM APPROVISIONNEMENT a JOIN FOURNISSEUR f ON f.ID_FOUR = a.ID_FOUR JOIN UTILISATEUR u ON u.ID_USER = a.ID_USER
    ORDER BY a.ID_APPRO DESC LIMIT 100')->fetchAll();
$title = 'Approvisionnements';
include __DIR__ . '/includes/header.php';
?>
<h1>Approvisionnements</h1>
<p><a class="btn" href="appro_nouveau.php">+ Nouvel approvisionnement</a></p>
<div class="card table-wrap"><table>
    <tr><th>N°</th><th>Date</th><th>Bon de livraison</th><th>Fournisseur</th><th>Saisi par</th><th class="right">Total</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td><?= (int)$r['ID_APPRO'] ?></td><td><?= h($r['DATE_APPRO']) ?></td><td><?= h($r['NUM_BL']) ?></td><td><?= h($r['NOM_FOUR']) ?></td>
        <td><?= h($r['NOM_USER']) ?></td><td class="right"><?= h(money($r['TOTAL'])) ?></td>
        <td class="right"><a href="approvisionnements.php?id=<?= (int)$r['ID_APPRO'] ?>">Détail</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">Aucun approvisionnement.</td></tr><?php endif; ?>
</table></div>
<?php include __DIR__ . '/includes/footer.php';
