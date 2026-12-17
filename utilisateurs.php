<?php
require __DIR__ . '/includes/lib.php';
require_role(['Admin']);
csrf_check();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = isset($_POST['action']) ? $_POST['action'] : '';
    try {
        if ($a === 'create') {
            $nom = trim($_POST['NOM_USER']); $login = trim($_POST['LOGIN']); $mdp = $_POST['MDP']; $role = $_POST['ROLE'];
            if ($nom === '' || $login === '') { throw new RuntimeException('Nom et identifiant obligatoires.'); }
            if (strlen($mdp) < 8) { throw new RuntimeException('Mot de passe : 8 caractères minimum.'); }
            if (!in_array($role, ['Admin', 'Vendeur', 'Magasinier'], true)) { throw new RuntimeException('Rôle invalide.'); }
            $pdo->prepare('INSERT INTO UTILISATEUR (NOM_USER, LOGIN, MDP, ROLE) VALUES (?,?,?,?)')
                ->execute([$nom, $login, password_hash($mdp, PASSWORD_DEFAULT), $role]);
            flash('Utilisateur créé.');
        } elseif ($a === 'reset') {
            $mdp = $_POST['MDP'];
            if (strlen($mdp) < 8) { throw new RuntimeException('Mot de passe : 8 caractères minimum.'); }
            $pdo->prepare('UPDATE UTILISATEUR SET MDP = ? WHERE ID_USER = ?')->execute([password_hash($mdp, PASSWORD_DEFAULT), (int)$_POST['id']]);
            flash('Mot de passe modifié.');
        } elseif ($a === 'delete') {
            if ((int)$_POST['id'] === user()['ID_USER']) { throw new RuntimeException('Vous ne pouvez pas supprimer votre propre compte.'); }
            $pdo->prepare('DELETE FROM UTILISATEUR WHERE ID_USER = ?')->execute([(int)$_POST['id']]);
            flash('Utilisateur supprimé.');
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'err');
    } catch (PDOException $e) {
        flash($e->getCode() == '23000' ? 'Identifiant déjà pris, ou utilisateur déjà lié à des ventes/approvisionnements.' : 'Erreur base de données.', 'err');
    }
    redirect('utilisateurs.php');
}
$rows = $pdo->query('SELECT ID_USER, NOM_USER, LOGIN, ROLE FROM UTILISATEUR ORDER BY ID_USER')->fetchAll();
$title = 'Utilisateurs';
include __DIR__ . '/includes/header.php';
?>
<h1>Utilisateurs</h1>
<form method="post" class="card form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <label>Nom *<input name="NOM_USER" maxlength="30" required></label>
    <label>Identifiant *<input name="LOGIN" maxlength="30" required autocomplete="off"></label>
    <label>Mot de passe *<input type="password" name="MDP" minlength="8" required autocomplete="new-password"></label>
    <label>Rôle<select name="ROLE"><option>Vendeur</option><option>Magasinier</option><option>Admin</option></select></label>
    <div class="actions"><button class="btn">Créer</button></div>
</form>
<div class="card table-wrap"><table>
    <tr><th>Nom</th><th>Identifiant</th><th>Rôle</th><th>Nouveau mot de passe</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td><?= h($r['NOM_USER']) ?></td><td><?= h($r['LOGIN']) ?></td><td><?= h($r['ROLE']) ?></td>
        <td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= (int)$r['ID_USER'] ?>">
            <input type="password" name="MDP" minlength="8" placeholder="8 caractères min." autocomplete="new-password" style="max-width:190px"><button class="btn light">Changer</button></form></td>
        <td class="right"><?php if ($r['ID_USER'] != user()['ID_USER']): ?><form method="post" class="inline" onsubmit="return confirm('Supprimer cet utilisateur ?');"><?= csrf_field() ?>
            <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['ID_USER'] ?>"><button class="link danger">Supprimer</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/includes/footer.php';
