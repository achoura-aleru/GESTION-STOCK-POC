<?php
require __DIR__ . '/includes/lib.php';
require_role(['Vendeur']);
csrf_check();
$pdo = db();
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

$st = $pdo->prepare('SELECT v.*, c.NOM_CLI, c.CONT_CLI, u.NOM_USER FROM VENTE v JOIN CLIENT c ON c.ID_CLI = v.ID_CLI
                     JOIN UTILISATEUR u ON u.ID_USER = v.ID_USER WHERE v.ID_VENTE = ?');
$st->execute([$id]); $v = $st->fetch();
if (!$v) { http_response_code(404); exit('Vente introuvable.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = isset($_POST['action']) ? $_POST['action'] : '';
    try {
        if ($a === 'add_line') {
            $p = (int)$_POST['ID_PROD']; $q = (int)$_POST['QTE']; $pr = num($_POST['PRIX']);
            if ($p <= 0 || $q <= 0 || $pr < 0) { throw new RuntimeException('Produit, quantité et prix valides obligatoires.'); }
            $pdo->prepare('INSERT INTO LIGNE_VENTE (ID_VENTE, ID_PROD, QTE_VENDUE, PRIX_VENTE_U) VALUES (?,?,?,?)
                           ON DUPLICATE KEY UPDATE QTE_VENDUE = QTE_VENDUE + VALUES(QTE_VENDUE), PRIX_VENTE_U = VALUES(PRIX_VENTE_U)')
                ->execute([$id, $p, $q, $pr]);
            flash('Ligne ajoutée.');
        } elseif ($a === 'del_line' && $v['STATUT_VENTE'] === 'En cours') {
            $pdo->prepare('DELETE FROM LIGNE_VENTE WHERE ID_VENTE = ? AND ID_PROD = ?')->execute([$id, (int)$_POST['ID_PROD']]);
            flash('Ligne retirée.');
        } elseif ($a === 'valider') {
            $pdo->prepare('CALL sp_valider_vente(?)')->execute([$id]);
            flash('Vente validée : le stock a été mis à jour et la facture émise.');
        } elseif ($a === 'annuler') {
            if ($v['STATUT_VENTE'] === 'Validée' && !can(['Admin'])) { throw new RuntimeException('Seul un administrateur peut annuler une vente validée.'); }
            $pdo->prepare('CALL sp_annuler_vente(?)')->execute([$id]);
            flash('Vente annulée.' . ($v['STATUT_VENTE'] === 'Validée' ? ' Les quantités ont été remises en stock.' : ''));
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'err');
    } catch (PDOException $e) {
        flash(sql_msg($e), 'err');
    }
    redirect('vente.php?id=' . $id);
}

$st = $pdo->prepare('SELECT l.*, p.REF_PROD, p.DES_PROD, p.QTE_STOCK FROM LIGNE_VENTE l JOIN PRODUIT p ON p.ID_PROD = l.ID_PROD WHERE l.ID_VENTE = ?');
$st->execute([$id]); $lignes = $st->fetchAll();
$total = 0; foreach ($lignes as $l) { $total += $l['QTE_VENDUE'] * $l['PRIX_VENTE_U']; }
$enCours = ($v['STATUT_VENTE'] === 'En cours');
$prods = $enCours ? $pdo->query('SELECT ID_PROD, REF_PROD, DES_PROD, PRIX_VENTE, QTE_STOCK FROM PRODUIT WHERE QTE_STOCK > 0 ORDER BY DES_PROD')->fetchAll() : [];
$fact = $pdo->prepare('SELECT NUM_FACT FROM FACTURE WHERE ID_VENTE = ?'); $fact->execute([$id]); $numFact = $fact->fetchColumn();
$cls = $v['STATUT_VENTE'] === 'Validée' ? 'valide' : ($v['STATUT_VENTE'] === 'Annulée' ? 'annulee' : 'encours');
$title = 'Vente n° ' . $id;
include __DIR__ . '/includes/header.php';
?>
<h1>Vente n° <?= (int)$id ?> <span class="pill <?= $cls ?>"><?= h($v['STATUT_VENTE']) ?></span></h1>
<div class="card">
    Date : <b><?= h($v['DATE_VENTE']) ?></b> &middot; Client : <b><?= h($v['NOM_CLI']) ?></b> <?= $v['CONT_CLI'] ? '(' . h($v['CONT_CLI']) . ')' : '' ?> &middot; Vendeur : <?= h($v['NOM_USER']) ?>
    <?php if ($numFact): ?><br>Facture : <b><?= h($numFact) ?></b> &middot; <a href="facture.php?vente=<?= (int)$id ?>">Voir / imprimer</a><?php endif; ?>
</div>

<?php if ($enCours): ?>
<form method="post" class="card form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_line">
    <label>Produit<select name="ID_PROD" id="prodSel" required><option value="">Choisir (stock disponible &gt; 0)</option>
        <?php foreach ($prods as $p): ?><option value="<?= (int)$p['ID_PROD'] ?>" data-prix="<?= h($p['PRIX_VENTE']) ?>" data-stock="<?= (int)$p['QTE_STOCK'] ?>">
            <?= h($p['REF_PROD']) ?> - <?= h($p['DES_PROD']) ?> (stock : <?= (int)$p['QTE_STOCK'] ?>)</option><?php endforeach; ?></select></label>
    <label>Quantité<input type="number" min="1" name="QTE" id="qteIn" value="1" required></label>
    <label>Prix unitaire<input name="PRIX" id="prixIn" inputmode="decimal" required></label>
    <div class="actions"><button class="btn">Ajouter</button></div>
</form>
<script>
document.getElementById('prodSel').addEventListener('change', function(){
    var o=this.selectedOptions[0];
    if(o && o.dataset.prix!==undefined){ document.getElementById('prixIn').value=o.dataset.prix; document.getElementById('qteIn').max=o.dataset.stock; }
});
</script>
<?php endif; ?>

<div class="card table-wrap"><table>
    <tr><th>Produit</th><th class="right">Quantité</th><th class="right">Prix unitaire</th><th class="right">Sous-total</th><?php if ($enCours): ?><th class="right">Stock actuel</th><th></th><?php endif; ?></tr>
    <?php foreach ($lignes as $l): $ko = $enCours && $l['QTE_VENDUE'] > $l['QTE_STOCK']; ?>
    <tr><td><?= h($l['REF_PROD']) ?> - <?= h($l['DES_PROD']) ?></td><td class="right"><?= (int)$l['QTE_VENDUE'] ?></td>
        <td class="right"><?= h(money($l['PRIX_VENTE_U'])) ?></td><td class="right"><?= h(money($l['QTE_VENDUE'] * $l['PRIX_VENTE_U'])) ?></td>
        <?php if ($enCours): ?><td class="right"><span class="pill <?= $ko ? 'rupture' : 'normal' ?>"><?= (int)$l['QTE_STOCK'] ?></span></td>
        <td class="right"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="del_line"><input type="hidden" name="ID_PROD" value="<?= (int)$l['ID_PROD'] ?>"><button class="link danger">Retirer</button></form></td><?php endif; ?></tr>
    <?php endforeach; ?>
    <?php if (!$lignes): ?><tr><td colspan="6" class="muted">Aucun produit dans cette vente.</td></tr><?php endif; ?>
</table></div>
<div class="total">Total : <?= h(money($total)) ?></div>

<div class="actions noprint" style="margin-top:14px">
    <?php if ($enCours && $lignes): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="valider"><button class="btn ok">Valider la vente et émettre la facture</button></form>
    <?php endif; ?>
    <?php if ($v['STATUT_VENTE'] !== 'Annulée' && ($enCours || can(['Admin']))): ?>
    <form method="post" onsubmit="return confirm('Annuler cette vente ?');"><?= csrf_field() ?><input type="hidden" name="action" value="annuler"><button class="btn danger">Annuler la vente</button></form>
    <?php endif; ?>
    <a class="btn light" href="ventes.php">Retour</a>
</div>
<?php include __DIR__ . '/includes/footer.php';
