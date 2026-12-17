<?php
require __DIR__ . '/includes/lib.php';
require_role(['Vendeur', 'Magasinier']);
csrf_check();
$pdo = db();
$canEdit = can(['Magasinier']);

/* Le stock n'est jamais modifié directement : on enregistre un approvisionnement,
   et le trigger de la base crée l'entrée en stock (traçable dans Mouvements). */
function stock_four_id($pdo) {
    $st = $pdo->prepare("SELECT ID_FOUR FROM FOURNISSEUR WHERE NOM_FOUR = 'Stock initial' LIMIT 1");
    $st->execute();
    $id = $st->fetchColumn();
    if ($id) { return (int)$id; }
    $pdo->prepare("INSERT INTO FOURNISSEUR (NOM_FOUR) VALUES ('Stock initial')")->execute();
    return (int)$pdo->lastInsertId();
}
function add_stock($pdo, $prod, $qte, $four, $bl) {
    $st = $pdo->prepare('SELECT PRIX_ACHAT FROM PRODUIT WHERE ID_PROD = ?');
    $st->execute([$prod]);
    $prix = $st->fetchColumn();
    if ($prix === false) { throw new RuntimeException('Produit introuvable.'); }
    if ($four <= 0) { $four = stock_four_id($pdo); }
    $pdo->prepare('INSERT INTO APPROVISIONNEMENT (DATE_APPRO, NUM_BL, ID_FOUR, ID_USER) VALUES (CURDATE(), ?, ?, ?)')
        ->execute([$bl, $four, user()['ID_USER']]);
    $idA = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO LIGNE_APPRO (ID_APPRO, ID_PROD, QTE_APPRO, PRIX_ACHAT_U) VALUES (?,?,?,?)')
        ->execute([$idA, $prod, $qte, $prix]);
    return $idA;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) { http_response_code(403); exit('Accès refusé.'); }
    $a = isset($_POST['action']) ? $_POST['action'] : '';
    try {
        if ($a === 'save') {
            $ref = trim($_POST['REF_PROD']); $des = trim($_POST['DES_PROD']);
            $pa = num($_POST['PRIX_ACHAT']); $pv = num($_POST['PRIX_VENTE']);
            $seuil = (int)$_POST['SEUIL_ALERTE']; $cat = (int)$_POST['ID_CAT'];
            if ($ref === '' || $des === '' || !$cat) { throw new RuntimeException('Référence, désignation et catégorie sont obligatoires.'); }
            if ($pa < 0 || $pv < 0 || $seuil < 0) { throw new RuntimeException('Prix et seuil doivent être positifs.'); }
            $id = (int)$_POST['id'];
            if ($id) {
                // QTE_STOCK n'est JAMAIS modifiée ici : seuls les mouvements la font évoluer
                $pdo->prepare('UPDATE PRODUIT SET REF_PROD=?, DES_PROD=?, PRIX_ACHAT=?, PRIX_VENTE=?, SEUIL_ALERTE=?, ID_CAT=? WHERE ID_PROD=?')
                    ->execute([$ref, $des, $pa, $pv, $seuil, $cat, $id]);
            } else {
                $qteInit = (int)(isset($_POST['QTE_INIT']) ? $_POST['QTE_INIT'] : 0);
                if ($qteInit < 0) { throw new RuntimeException('La quantité en stock ne peut pas être négative.'); }
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO PRODUIT (REF_PROD, DES_PROD, PRIX_ACHAT, PRIX_VENTE, SEUIL_ALERTE, ID_CAT) VALUES (?,?,?,?,?,?)')
                    ->execute([$ref, $des, $pa, $pv, $seuil, $cat]);
                $newId = (int)$pdo->lastInsertId();
                if ($qteInit > 0) { add_stock($pdo, $newId, $qteInit, 0, 'STOCK-INITIAL'); }
                $pdo->commit();
                flash('Produit enregistré' . ($qteInit > 0 ? ' avec un stock de ' . $qteInit . '.' : '. Son stock est à 0 : ajoutez une quantité avec « + Stock ».'));
                redirect('produits.php');
            }
            flash('Produit modifié.');
        } elseif ($a === 'add_stock') {
            $pid = (int)$_POST['id']; $qte = (int)$_POST['QTE']; $four = (int)(isset($_POST['ID_FOUR']) ? $_POST['ID_FOUR'] : 0);
            if ($pid <= 0 || $qte <= 0) { throw new RuntimeException('Quantité invalide : saisissez un nombre entier supérieur à 0.'); }
            $pdo->beginTransaction();
            add_stock($pdo, $pid, $qte, $four, 'AJOUT-MANUEL');
            $pdo->commit();
            flash('Stock augmenté de ' . $qte . '.');
        } elseif ($a === 'delete' && can(['Admin'])) {
            $pdo->prepare('DELETE FROM PRODUIT WHERE ID_PROD = ?')->execute([(int)$_POST['id']]);
            flash('Produit supprimé.');
        }
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash($e->getMessage(), 'err');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash($e->getCode() == '23000' ? 'Impossible : référence déjà utilisée, ou produit présent dans des ventes/approvisionnements.' : 'Erreur base de données.', 'err');
    }
    redirect('produits.php');
}

$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$cat = (int)(isset($_GET['cat']) ? $_GET['cat'] : 0);
$sql = 'SELECT * FROM v_stock_actuel WHERE 1=1'; $args = [];
if ($q !== '') { $sql .= ' AND (REF_PROD LIKE ? OR DES_PROD LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
if ($cat) { $sql .= ' AND ID_PROD IN (SELECT ID_PROD FROM PRODUIT WHERE ID_CAT = ?)'; $args[] = $cat; }
$sql .= ' ORDER BY DES_PROD';
$st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
$cats = $pdo->query('SELECT * FROM CATEGORIE ORDER BY NOM_CAT')->fetchAll();
$fours = $canEdit ? $pdo->query("SELECT ID_FOUR, NOM_FOUR FROM FOURNISSEUR WHERE NOM_FOUR <> 'Stock initial' ORDER BY NOM_FOUR")->fetchAll() : [];

$edit = null;
if ($canEdit && isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM PRODUIT WHERE ID_PROD = ?'); $s->execute([(int)$_GET['edit']]);
    $edit = $s->fetch() ?: null;
}
$title = 'Produits';
include __DIR__ . '/includes/header.php';
?>
<h1>Produits</h1>
<?php if ($canEdit): ?>
<form method="post" class="card form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit ? (int)$edit['ID_PROD'] : 0 ?>">
    <label>Référence *<input name="REF_PROD" maxlength="30" required value="<?= h($edit ? $edit['REF_PROD'] : '') ?>"></label>
    <label>Désignation *<input name="DES_PROD" maxlength="100" required value="<?= h($edit ? $edit['DES_PROD'] : '') ?>"></label>
    <label>Catégorie *<select name="ID_CAT" required><option value="">Choisir</option>
        <?php foreach ($cats as $c): ?><option value="<?= (int)$c['ID_CAT'] ?>" <?= ($edit && $edit['ID_CAT'] == $c['ID_CAT']) ? 'selected' : '' ?>><?= h($c['NOM_CAT']) ?></option><?php endforeach; ?></select></label>
    <label>Prix d'achat<input name="PRIX_ACHAT" inputmode="decimal" value="<?= h($edit ? $edit['PRIX_ACHAT'] : '0') ?>"></label>
    <label>Prix de vente<input name="PRIX_VENTE" inputmode="decimal" value="<?= h($edit ? $edit['PRIX_VENTE'] : '0') ?>"></label>
    <label>Seuil d'alerte<input type="number" min="0" name="SEUIL_ALERTE" value="<?= h($edit ? $edit['SEUIL_ALERTE'] : '5') ?>"></label>
    <?php if (!$edit): ?><label>Quantité en stock<input type="number" min="0" name="QTE_INIT" value="0"></label><?php endif; ?>
    <div class="actions"><button class="btn"><?= $edit ? 'Modifier' : 'Ajouter' ?></button>
        <?php if ($edit): ?><a class="btn light" href="produits.php">Annuler</a><?php endif; ?></div>
</form>
<?php endif; ?>
<form class="toolbar" method="get">
    <label>Recherche<input name="q" value="<?= h($q) ?>" placeholder="référence ou désignation"></label>
    <label>Catégorie<select name="cat"><option value="0">Toutes</option>
        <?php foreach ($cats as $c): ?><option value="<?= (int)$c['ID_CAT'] ?>" <?= $cat == $c['ID_CAT'] ? 'selected' : '' ?>><?= h($c['NOM_CAT']) ?></option><?php endforeach; ?></select></label>
    <button class="btn">Filtrer</button>
</form>
<div class="card table-wrap">
<table>
    <tr><th>Référence</th><th>Désignation</th><th>Catégorie</th><th class="right">Stock</th><th class="right">Seuil</th><th>État</th><?php if ($canEdit): ?><th></th><?php endif; ?></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td><?= h($r['REF_PROD']) ?></td><td><?= h($r['DES_PROD']) ?></td><td><?= h($r['NOM_CAT']) ?></td>
        <td class="right"><b><?= (int)$r['QTE_STOCK'] ?></b></td><td class="right"><?= (int)$r['SEUIL_ALERTE'] ?></td>
        <td><span class="pill <?= h(strtolower($r['ETAT_STOCK'])) ?>"><?= h($r['ETAT_STOCK']) ?></span></td>
        <?php if ($canEdit): ?><td class="right">
            <details class="stock"><summary>+ Stock</summary>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_stock"><input type="hidden" name="id" value="<?= (int)$r['ID_PROD'] ?>">
                    <input type="number" name="QTE" min="1" placeholder="Quantité" required>
                    <select name="ID_FOUR"><option value="0">Sans fournisseur</option>
                        <?php foreach ($fours as $f): ?><option value="<?= (int)$f['ID_FOUR'] ?>"><?= h($f['NOM_FOUR']) ?></option><?php endforeach; ?></select>
                    <button class="btn">Ajouter</button></form>
            </details>
            <a href="produits.php?edit=<?= (int)$r['ID_PROD'] ?>">Modifier</a>
            <?php if (can(['Admin'])): ?><form method="post" class="inline" onsubmit="return confirm('Supprimer ce produit ?');"><?= csrf_field() ?>
                <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['ID_PROD'] ?>"><button class="link danger">Supprimer</button></form><?php endif; ?></td><?php endif; ?></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">Aucun produit.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/includes/footer.php';
