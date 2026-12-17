<?php
require __DIR__ . '/includes/lib.php';
require_role(['Vendeur']);
csrf_check();
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cli = (int)(isset($_POST['ID_CLI']) ? $_POST['ID_CLI'] : 0);
    if (!$cli) { flash('Choisissez un client.', 'err'); redirect('vente_nouvelle.php'); }
    $pdo->prepare('INSERT INTO VENTE (DATE_VENTE, ID_CLI, ID_USER) VALUES (CURDATE(), ?, ?)')->execute([$cli, user()['ID_USER']]);
    redirect('vente.php?id=' . (int)$pdo->lastInsertId());
}
$clients = $pdo->query('SELECT ID_CLI, NOM_CLI, CONT_CLI FROM CLIENT ORDER BY NOM_CLI')->fetchAll();
$title = 'Nouvelle vente';
include __DIR__ . '/includes/header.php';
?>
<h1>Nouvelle vente</h1>
<form method="post" class="card form-grid">
    <?= csrf_field() ?>
    <label>Client *<select name="ID_CLI" required><option value="">Choisir un client</option>
        <?php foreach ($clients as $c): ?><option value="<?= (int)$c['ID_CLI'] ?>"><?= h($c['NOM_CLI']) ?><?= $c['CONT_CLI'] ? ' - ' . h($c['CONT_CLI']) : '' ?></option><?php endforeach; ?></select></label>
    <div class="actions"><button class="btn">Créer la vente</button><a class="btn light" href="clients.php">Nouveau client</a></div>
</form>
<?php include __DIR__ . '/includes/footer.php';
