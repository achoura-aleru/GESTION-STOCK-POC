<?php
require __DIR__ . '/includes/lib.php';
require_role(['Vendeur']);
$statut = isset($_GET['statut']) ? $_GET['statut'] : '';
$sql = 'SELECT v.ID_VENTE, v.DATE_VENTE, v.STATUT_VENTE, v.TOTAL_VENTE, c.NOM_CLI, u.NOM_USER, f.NUM_FACT
        FROM VENTE v JOIN CLIENT c ON c.ID_CLI = v.ID_CLI JOIN UTILISATEUR u ON u.ID_USER = v.ID_USER
        LEFT JOIN FACTURE f ON f.ID_VENTE = v.ID_VENTE WHERE 1=1';
$args = [];
if (in_array($statut, ['En cours', 'Validée', 'Annulée'], true)) { $sql .= ' AND v.STATUT_VENTE = ?'; $args[] = $statut; }
$sql .= ' ORDER BY v.ID_VENTE DESC LIMIT 200';
$st = db()->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
function css_statut($s) { return $s === 'Validée' ? 'valide' : ($s === 'Annulée' ? 'annulee' : 'encours'); }
$title = 'Ventes';
include __DIR__ . '/includes/header.php';
?>
<h1>Ventes</h1>
<form class="toolbar" method="get">
    <label>Statut<select name="statut"><option value="">Tous</option>
        <?php foreach (['En cours', 'Validée', 'Annulée'] as $s): ?><option <?= $statut === $s ? 'selected' : '' ?>><?= h($s) ?></option><?php endforeach; ?></select></label>
    <button class="btn light">Filtrer</button>
    <a class="btn" href="vente_nouvelle.php">+ Nouvelle vente</a>
</form>
<div class="card table-wrap"><table>
    <tr><th>N°</th><th>Date</th><th>Client</th><th>Vendeur</th><th>Statut</th><th>Facture</th><th class="right">Total</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td><?= (int)$r['ID_VENTE'] ?></td><td><?= h($r['DATE_VENTE']) ?></td><td><?= h($r['NOM_CLI']) ?></td><td><?= h($r['NOM_USER']) ?></td>
        <td><span class="pill <?= css_statut($r['STATUT_VENTE']) ?>"><?= h($r['STATUT_VENTE']) ?></span></td>
        <td><?= h($r['NUM_FACT']) ?></td><td class="right"><?= h(money($r['TOTAL_VENTE'])) ?></td>
        <td class="right"><a href="vente.php?id=<?= (int)$r['ID_VENTE'] ?>">Ouvrir</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="muted">Aucune vente.</td></tr><?php endif; ?>
</table></div>
<?php include __DIR__ . '/includes/footer.php';
