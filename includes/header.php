<?php $u = user();
if (!function_exists('nav_link')) {
function nav_link($file, $label, $badge = 0) {
    $cls = (basename($_SERVER['SCRIPT_NAME']) === $file) ? ' class="active"' : '';
    echo '<a' . $cls . ' href="' . h($file) . '">' . h($label)
       . ($badge > 0 ? ' <span class="badge">' . (int)$badge . '</span>' : '') . '</a>';
}
}
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(isset($title) ? $title . ' - ' : '') . h(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="assets/favicon.png">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="top">
    <a class="brand" href="index.php"><img src="assets/logo.png" alt="Mediatec - Innovating for all"></a>
    <?php if ($u): ?>
    <nav>
        <?php
        nav_link('index.php', 'Tableau de bord');
        nav_link('produits.php', 'Produits');
        $nbAl = 0;
        try { $nbAl = (int)db()->query('SELECT COUNT(*) FROM v_produits_a_reapprovisionner')->fetchColumn(); } catch (Exception $e) {}
        nav_link('alertes.php', 'Alertes', $nbAl);
        if (can(['Vendeur']))     { nav_link('ventes.php', 'Ventes'); nav_link('clients.php', 'Clients'); nav_link('rapports.php', 'Rapports'); }
        if (can(['Magasinier']))  { nav_link('approvisionnements.php', 'Approvisionnements'); nav_link('fournisseurs.php', 'Fournisseurs'); nav_link('categories.php', 'Catégories'); nav_link('mouvements.php', 'Mouvements'); }
        if (can(['Admin']))       { nav_link('utilisateurs.php', 'Utilisateurs'); }
        ?>
    </nav>
    <div class="user"><?= h($u['NOM_USER']) ?> <small>(<?= h($u['ROLE']) ?>)</small> &middot; <a href="logout.php">Déconnexion</a></div>
    <?php endif; ?>
</header>
<main>
<?php if (!empty($_SESSION['flash'])): list($fm, $ft) = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <div class="flash <?= h($ft) ?>"><?= h($fm) ?></div>
<?php endif; ?>
