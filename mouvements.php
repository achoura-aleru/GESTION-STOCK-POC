<?php
require __DIR__ . '/includes/lib.php';
require_role(['Magasinier']);
$type = isset($_GET['type']) ? $_GET['type'] : '';
$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$sql = 'SELECT * FROM v_historique_mouvements WHERE 1=1';
$args = [];
if (in_array($type, ['Entrée', 'Sortie'], true)) { $sql .= ' AND TYPE_MVT = ?'; $args[] = $type; }
if ($q !== '') { $sql .= ' AND (REF_PROD LIKE ? OR DES_PROD LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
$sql .= ' ORDER BY ID_MVT DESC LIMIT 300';
$st = db()->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
$title = 'Mouvements de stock';
include __DIR__ . '/includes/header.php';
?>
<h1>Mouvements de stock</h1>
<form class="toolbar" method="get">
    <label>Produit<input name="q" value="<?= h($q) ?>" placeholder="référence ou désignation"></label>
    <label>Type<select name="type"><option value="">Tous</option>
        <option value="Entrée" <?= $type === 'Entrée' ? 'selected' : '' ?>>Entrées</option>
        <option value="Sortie" <?= $type === 'Sortie' ? 'selected' : '' ?>>Sorties</option></select></label>
    <button class="btn">Filtrer</button>
</form>
<div class="card table-wrap">
<table>
    <tr><th>N°</th><th>Date</th><th>Type</th><th>Produit</th><th class="right">Quantité</th><th>Origine</th></tr>
    <?php foreach ($rows as $m): ?>
    <tr><td><?= (int)$m['ID_MVT'] ?></td><td><?= h($m['DATE_MVT']) ?></td>
        <td><span class="pill <?= $m['TYPE_MVT'] === 'Sortie' ? 'sortie' : 'entree' ?>"><?= h($m['TYPE_MVT']) ?></span></td>
        <td><?= h($m['REF_PROD']) ?> - <?= h($m['DES_PROD']) ?></td><td class="right"><?= (int)$m['QTE_MVT'] ?></td><td><?= h($m['ORIGINE']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted">Aucun mouvement.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/includes/footer.php';
