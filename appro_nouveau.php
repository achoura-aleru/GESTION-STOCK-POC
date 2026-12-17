<?php
require __DIR__ . '/includes/lib.php';
require_role(['Magasinier']);
csrf_check();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $date = isset($_POST['DATE_APPRO']) ? $_POST['DATE_APPRO'] : '';
        $bl = trim(isset($_POST['NUM_BL']) ? $_POST['NUM_BL'] : '');
        $four = (int)(isset($_POST['ID_FOUR']) ? $_POST['ID_FOUR'] : 0);
        if (!$four || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { throw new RuntimeException('Fournisseur et date obligatoires.'); }
        // regroupe les lignes par produit (clé primaire composée en base)
        $lignes = [];
        $prods = isset($_POST['prod']) ? $_POST['prod'] : [];
        foreach ($prods as $i => $p) {
            $p = (int)$p; $q = (int)(isset($_POST['qte'][$i]) ? $_POST['qte'][$i] : 0); $pr = num(isset($_POST['prix'][$i]) ? $_POST['prix'][$i] : 0);
            if ($p > 0 && $q > 0) {
                if ($pr < 0) { throw new RuntimeException('Un prix est négatif.'); }
                if (isset($lignes[$p])) { $lignes[$p]['q'] += $q; $lignes[$p]['p'] = $pr; } else { $lignes[$p] = ['q' => $q, 'p' => $pr]; }
            }
        }
        if (!$lignes) { throw new RuntimeException('Ajoutez au moins un produit avec une quantité.'); }

        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO APPROVISIONNEMENT (DATE_APPRO, NUM_BL, ID_FOUR, ID_USER) VALUES (?,?,?,?)')
            ->execute([$date, $bl === '' ? null : $bl, $four, user()['ID_USER']]);
        $id = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO LIGNE_APPRO (ID_APPRO, ID_PROD, QTE_APPRO, PRIX_ACHAT_U) VALUES (?,?,?,?)');
        foreach ($lignes as $pid => $l) { $ins->execute([$id, $pid, $l['q'], $l['p']]); } // le trigger crée l'entrée en stock
        $pdo->commit();
        flash('Approvisionnement enregistré : le stock a été mis à jour automatiquement.');
        redirect('approvisionnements.php?id=' . $id);
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash($e->getMessage(), 'err');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash('Erreur base de données : ' . sql_msg($e), 'err');
    }
    redirect('appro_nouveau.php');
}

$fours = $pdo->query('SELECT ID_FOUR, NOM_FOUR FROM FOURNISSEUR ORDER BY NOM_FOUR')->fetchAll();
$prods = $pdo->query('SELECT ID_PROD, REF_PROD, DES_PROD, PRIX_ACHAT, QTE_STOCK FROM PRODUIT ORDER BY DES_PROD')->fetchAll();
$pre = (int)(isset($_GET['prod']) ? $_GET['prod'] : 0);
$preQ = max(1, (int)(isset($_GET['qte']) ? $_GET['qte'] : 1));
$title = 'Nouvel approvisionnement';
include __DIR__ . '/includes/header.php';

function appro_row($prods, $pre = 0, $q = '') {
    ob_start(); ?>
    <tr class="ligne">
        <td><select name="prod[]"><option value="">Choisir un produit</option>
            <?php foreach ($prods as $p): ?><option value="<?= (int)$p['ID_PROD'] ?>" data-prix="<?= h($p['PRIX_ACHAT']) ?>" <?= $pre == $p['ID_PROD'] ? 'selected' : '' ?>>
                <?= h($p['REF_PROD']) ?> - <?= h($p['DES_PROD']) ?> (stock : <?= (int)$p['QTE_STOCK'] ?>)</option><?php endforeach; ?></select></td>
        <td><input type="number" min="1" name="qte[]" value="<?= h($q) ?>"></td>
        <td><input name="prix[]" inputmode="decimal" value="<?php foreach ($prods as $p) { if ($pre == $p['ID_PROD']) { echo h($p['PRIX_ACHAT']); } } ?>"></td>
        <td><button type="button" class="link danger" onclick="supprLigne(this)">Retirer</button></td>
    </tr>
    <?php return ob_get_clean();
}
?>
<h1>Nouvel approvisionnement</h1>
<form method="post">
    <?= csrf_field() ?>
    <div class="card form-grid">
        <label>Fournisseur *<select name="ID_FOUR" required><option value="">Choisir</option>
            <?php foreach ($fours as $f): ?><option value="<?= (int)$f['ID_FOUR'] ?>"><?= h($f['NOM_FOUR']) ?></option><?php endforeach; ?></select></label>
        <label>Date de réception *<input type="date" name="DATE_APPRO" value="<?= date('Y-m-d') ?>" required></label>
        <label>N° bon de livraison<input name="NUM_BL" maxlength="20"></label>
    </div>
    <div class="card table-wrap"><table id="lignes">
        <tr><th>Produit</th><th style="width:130px">Quantité reçue</th><th style="width:150px">Prix d'achat unitaire</th><th></th></tr>
        <?= appro_row($prods, $pre, $pre ? $preQ : '') ?>
    </table></div>
    <p><button type="button" class="btn light" onclick="ajoutLigne()">+ Ajouter un produit</button></p>
    <p><button class="btn ok">Enregistrer l'approvisionnement</button> <a class="btn light" href="approvisionnements.php">Annuler</a></p>
</form>
<template id="modele"><?= appro_row($prods) ?></template>
<script>
function ajoutLigne(){ document.getElementById('lignes').insertAdjacentHTML('beforeend', document.getElementById('modele').innerHTML); }
function supprLigne(b){ var t=document.getElementById('lignes'); if(t.rows.length>2){ b.closest('tr').remove(); } }
document.addEventListener('change', function(e){
    if(e.target.name==='prod[]'){
        var o=e.target.selectedOptions[0], r=e.target.closest('tr');
        if(o && o.dataset.prix!==undefined){ r.querySelector('input[name="prix[]"]').value=o.dataset.prix; }
    }
});
</script>
<?php include __DIR__ . '/includes/footer.php';
