<?php
require __DIR__ . '/includes/lib.php';
require_role(['Vendeur']);
$pdo = db();
$vente = (int)(isset($_GET['vente']) ? $_GET['vente'] : 0);
$st = $pdo->prepare('SELECT f.*, v.DATE_VENTE, v.STATUT_VENTE, c.NOM_CLI, c.CONT_CLI, c.ADR_CLI, u.NOM_USER
    FROM FACTURE f JOIN VENTE v ON v.ID_VENTE = f.ID_VENTE JOIN CLIENT c ON c.ID_CLI = v.ID_CLI JOIN UTILISATEUR u ON u.ID_USER = v.ID_USER
    WHERE f.ID_VENTE = ?');
$st->execute([$vente]); $f = $st->fetch();
if (!$f) { http_response_code(404); exit('Facture introuvable.'); }
$st = $pdo->prepare('SELECT l.*, p.REF_PROD, p.DES_PROD FROM LIGNE_VENTE l JOIN PRODUIT p ON p.ID_PROD = l.ID_PROD WHERE l.ID_VENTE = ?');
$st->execute([$vente]); $lignes = $st->fetchAll();
$title = 'Facture ' . $f['NUM_FACT'];
include __DIR__ . '/includes/header.php';
?>
<p class="noprint"><button class="btn" onclick="window.print()">Imprimer</button> <a class="btn light" href="vente.php?id=<?= (int)$vente ?>">Retour à la vente</a></p>
<div class="facture">
    <div class="head">
        <div><h1 style="margin:0">FACTURE</h1><b><?= h($f['NUM_FACT']) ?></b><br>Date : <?= h($f['DATE_FACT']) ?></div>
        <div style="text-align:right"><img class="logo" src="assets/logo.png" alt="Mediatec">Vente n° <?= (int)$vente ?><br>Établie par : <?= h($f['NOM_USER']) ?></div>
    </div>
    <p><b>Client :</b> <?= h($f['NOM_CLI']) ?><br><?= h($f['CONT_CLI']) ?><br><?= h($f['ADR_CLI']) ?></p>
    <table>
        <tr><th>Référence</th><th>Désignation</th><th class="right">Qté</th><th class="right">Prix unitaire</th><th class="right">Montant</th></tr>
        <?php foreach ($lignes as $l): ?>
        <tr><td><?= h($l['REF_PROD']) ?></td><td><?= h($l['DES_PROD']) ?></td><td class="right"><?= (int)$l['QTE_VENDUE'] ?></td>
            <td class="right"><?= h(money($l['PRIX_VENTE_U'])) ?></td><td class="right"><?= h(money($l['QTE_VENDUE'] * $l['PRIX_VENTE_U'])) ?></td></tr>
        <?php endforeach; ?>
    </table>
    <div class="total">TOTAL : <?= h(money($f['MONT_FACT'])) ?></div>
    <p>Statut de paiement : <b><?= h($f['STATUT_PAIE']) ?></b><?= $f['STATUT_VENTE'] === 'Annulée' ? ' &middot; <b style="color:#b02a37">VENTE ANNULÉE</b>' : '' ?></p>
    <div class="services">Matériels informatiques et bureautiques &middot; Services &amp; applications &middot; Vidéosurveillance &middot; Services informatiques &middot; Développement web mobile &middot; Télécommunications</div>
</div>
<?php include __DIR__ . '/includes/footer.php';
