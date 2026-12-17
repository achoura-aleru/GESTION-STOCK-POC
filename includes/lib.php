<?php
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------- Base de données ---------- */
function db() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

/* Extrait le message d'une erreur SIGNAL (ex. "Stock insuffisant ...") */
function sql_msg($e) {
    if (preg_match('/: 1644 (.+)$/s', $e->getMessage(), $m)) {
        return trim($m[1]);
    }
    return 'Erreur base de données.';
}

/* ---------- Affichage ---------- */
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return number_format((float)$n, 0, ',', ' ') . ' ' . DEVISE; }
function redirect($url) { header('Location: ' . $url); exit; }
function flash($msg, $type = 'ok') { $_SESSION['flash'] = [$msg, $type]; }

/* ---------- Authentification et rôles ---------- */
function user() { return isset($_SESSION['user']) ? $_SESSION['user'] : null; }

function require_login() {
    if (!user()) { redirect('login.php'); }
}

/* Admin a accès à tout ; les autres doivent avoir un des rôles listés */
function can($roles) {
    $u = user();
    return $u && ($u['ROLE'] === 'Admin' || in_array($u['ROLE'], $roles, true));
}

function require_role($roles) {
    require_login();
    if (!can($roles)) {
        http_response_code(403);
        exit('Accès refusé : votre rôle ne permet pas cette opération.');
    }
}

/* ---------- Protection CSRF ---------- */
function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
        if (!$ok) { http_response_code(400); exit('Session expirée ou jeton invalide. Rechargez la page.'); }
    }
}

/* Nombre décimal saisi avec virgule ou point */
function num($v) { return (float)str_replace([' ', ','], ['', '.'], (string)$v); }

/* ---------- Pages CRUD simples (catégories, fournisseurs, clients) ---------- */
function crud_page($cfg) {
    require_role($cfg['roles']);
    csrf_check();
    $pdo = db(); $t = $cfg['table']; $pk = $cfg['pk']; $fields = $cfg['fields'];
    $self = basename($_SERVER['SCRIPT_NAME']);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $a = isset($_POST['action']) ? $_POST['action'] : '';
        try {
            if ($a === 'save') {
                $vals = [];
                foreach ($fields as $f => $m) {
                    $v = trim(isset($_POST[$f]) ? $_POST[$f] : '');
                    if ($m[1] && $v === '') { throw new RuntimeException($m[0] . ' obligatoire.'); }
                    if (mb_strlen($v) > $m[2]) { throw new RuntimeException($m[0] . ' trop long (' . $m[2] . ' caractères max).'); }
                    $vals[$f] = ($v === '') ? null : $v;
                }
                $id = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
                if ($id) {
                    $set = implode(', ', array_map(function ($f) { return "$f = :$f"; }, array_keys($vals)));
                    $vals['__id'] = $id;
                    $pdo->prepare("UPDATE $t SET $set WHERE $pk = :__id")->execute($vals);
                } else {
                    $cols = implode(', ', array_keys($vals));
                    $ph = implode(', ', array_map(function ($f) { return ":$f"; }, array_keys($vals)));
                    $pdo->prepare("INSERT INTO $t ($cols) VALUES ($ph)")->execute($vals);
                }
                flash('Enregistré.');
            } elseif ($a === 'delete' && can(['Admin'])) {
                $pdo->prepare("DELETE FROM $t WHERE $pk = ?")->execute([(int)$_POST['id']]);
                flash('Supprimé.');
            }
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'err');
        } catch (PDOException $e) {
            flash($e->getCode() == '23000'
                ? 'Opération impossible : élément déjà utilisé ailleurs ou doublon.'
                : 'Erreur base de données.', 'err');
        }
        redirect($self);
    }

    $edit = null;
    if (isset($_GET['edit'])) {
        $s = $pdo->prepare("SELECT * FROM $t WHERE $pk = ?");
        $s->execute([(int)$_GET['edit']]);
        $edit = $s->fetch() ?: null;
    }
    $rows = $pdo->query("SELECT * FROM $t ORDER BY $pk DESC")->fetchAll();
    $title = $cfg['title'];
    include __DIR__ . '/header.php';
    ?>
    <h1><?= h($cfg['title']) ?></h1>
    <form method="post" class="card form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= $edit ? (int)$edit[$pk] : 0 ?>">
        <?php foreach ($fields as $f => $m): ?>
            <label><?= h($m[0]) ?><?= $m[1] ? ' *' : '' ?>
                <input name="<?= h($f) ?>" maxlength="<?= (int)$m[2] ?>" value="<?= h($edit ? $edit[$f] : '') ?>" <?= $m[1] ? 'required' : '' ?>>
            </label>
        <?php endforeach; ?>
        <div class="actions">
            <button class="btn"><?= $edit ? 'Modifier' : 'Ajouter' ?></button>
            <?php if ($edit): ?><a class="btn light" href="<?= h($self) ?>">Annuler</a><?php endif; ?>
        </div>
    </form>
    <div class="card table-wrap">
    <table>
        <tr><?php foreach ($fields as $f => $m): ?><th><?= h($m[0]) ?></th><?php endforeach; ?><th></th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <?php foreach ($fields as $f => $m): ?><td><?= h($r[$f]) ?></td><?php endforeach; ?>
            <td class="right">
                <a href="<?= h($self) ?>?edit=<?= (int)$r[$pk] ?>">Modifier</a>
                <?php if (can(['Admin'])): ?>
                <form method="post" class="inline" onsubmit="return confirm('Supprimer cet élément ?');">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r[$pk] ?>">
                    <button class="link danger">Supprimer</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="<?= count($fields) + 1 ?>" class="muted">Aucun enregistrement.</td></tr><?php endif; ?>
    </table>
    </div>
    <?php
    include __DIR__ . '/footer.php';
}
