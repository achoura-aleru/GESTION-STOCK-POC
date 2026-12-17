<?php
require __DIR__ . '/includes/lib.php';
if (user()) { redirect('index.php'); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim(isset($_POST['login']) ? $_POST['login'] : '');
    $mdp = isset($_POST['mdp']) ? $_POST['mdp'] : '';
    try {
        $st = db()->prepare('SELECT * FROM UTILISATEUR WHERE LOGIN = ?');
        $st->execute([$login]);
        $u = $st->fetch();
        if ($u && password_verify($mdp, $u['MDP'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['ID_USER' => (int)$u['ID_USER'], 'NOM_USER' => $u['NOM_USER'], 'ROLE' => $u['ROLE']];
            redirect('index.php');
        }
        usleep(400000);
        $err = 'Identifiant ou mot de passe incorrect.';
    } catch (PDOException $e) {
        $err = 'Connexion à la base impossible. Vérifiez config.php.';
    }
}
$title = 'Connexion';
include __DIR__ . '/includes/header.php';
?>
<div class="login-box card">
    <div class="brand-big"><img src="assets/logo.png" alt="Mediatec - Innovating for all"></div>
    <h1 style="text-align:center;font-size:18px">Gestion des stocks</h1>
    <?php if ($err): ?><div class="flash err"><?= h($err) ?></div><?php endif; ?>
    <form method="post" style="display:grid;gap:12px">
        <?= csrf_field() ?>
        <label>Identifiant<input name="login" required autofocus></label>
        <label>Mot de passe<input type="password" name="mdp" required></label>
        <button class="btn">Se connecter</button>
    </form>
    <p class="muted" style="font-size:12px">Première installation ? Ouvrez <a href="setup.php">setup.php</a>.</p>
</div>
<?php include __DIR__ . '/includes/footer.php';
