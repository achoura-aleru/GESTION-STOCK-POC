<?php
require __DIR__ . '/includes/lib.php';
require_role(['Vendeur', 'Magasinier']);
$rows = db()->query('SELECT * FROM v_produits_a_reapprovisionner ORDER BY QTE_STOCK, DES_PROD')->fetchAll();
$title = 'Alertes de réapprovisionnement';
include __DIR__ . '/includes/header.php';
?>
<h1>Produits à réapprovisionner</h1>
<p class="muted">Produits dont la quantité en stock est inférieure ou égale au seuil d'alerte. La quantité suggérée ramène le stock à deux fois le seuil.</p>
<div class="card table-wrap">
<table>
    <tr><th>Référence</th><th>Désignation</th><th>Catégorie</th><th class="right">Stock</th><th class="right">Seuil</th><th class="right">Qté suggérée</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td><?= h($r['REF_PROD']) ?></td><td><?= h($r['DES_PROD']) ?></td><td><?= h($r['NOM_CAT']) ?></td>
        <td class="right"><b><?= (int)$r['QTE_STOCK'] ?></b></td><td class="right"><?= (int)$r['SEUIL_ALERTE'] ?></td>
        <td class="right"><?= (int)$r['QTE_SUGGEREE'] ?></td>
        <td class="right"><?php if (can(['Magasinier'])): ?><a class="btn" href="appro_nouveau.php?prod=<?= (int)$r['ID_PROD'] ?>&qte=<?= (int)$r['QTE_SUGGEREE'] ?>">Réapprovisionner</a><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">Tout est en ordre : aucun produit sous le seuil.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/includes/footer.php';
