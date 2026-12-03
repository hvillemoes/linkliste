<?php
require __DIR__ . '/lib.php';

csrf_check();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT id, name, url, title, comment, login, password_enc FROM links WHERE id = ?');
$stmt->execute([$id]);
$link = $stmt->fetch();

if (!$link) {
    http_response_code(404);
    exit('Link ikke fundet.');
}

$errors = [];

if (($_POST['action'] ?? '') === 'save') {
    $name     = trim($_POST['name'] ?? '');
    $url      = trim($_POST['url'] ?? '');
    $title    = trim($_POST['title'] ?? '');
    $comment  = trim($_POST['comment'] ?? '');
    $login    = trim($_POST['login'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || $url === '') {
        $errors[] = 'Navn og URL skal udfyldes.';
    } else {
        if ($password !== '') {
            db()->prepare('UPDATE links SET name = ?, url = ?, title = ?, comment = ?, login = ?, password_enc = ? WHERE id = ?')
                ->execute([$name, $url, $title, $comment, $login, encrypt_password($password), $id]);
        } else {
            db()->prepare('UPDATE links SET name = ?, url = ?, title = ?, comment = ?, login = ? WHERE id = ?')
                ->execute([$name, $url, $title, $comment, $login, $id]);
        }
        redirect('index.php');
    }
}

if (($_POST['action'] ?? '') === 'fetchtitle') {
    $title = fetch_title(trim($_POST['url'] ?? ''));
    $link['url'] = trim($_POST['url'] ?? '');
    $link['name'] = trim($_POST['name'] ?? '');
    $link['comment'] = trim($_POST['comment'] ?? '');
    $link['login'] = trim($_POST['login'] ?? '');
    $link['title'] = $title;
}
?>
<!DOCTYPE html>
<html lang="da">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ret link – <?= e(APP_TITLE) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<h1>Ret link</h1>

<?php foreach ($errors as $err): ?>
<p class="flash error"><?= e($err) ?></p>
<?php endforeach; ?>

<form method="post" class="edit-form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$link['id'] ?>">
    <input type="hidden" name="action" value="save">
    <label>Navn <input name="name" required maxlength="255" value="<?= e($link['name']) ?>"></label>
    <label>URL <input name="url" type="url" required maxlength="2000" value="<?= e($link['url']) ?>"></label>
    <label>Titel <input name="title" maxlength="<?= TITLE_MAX_LEN ?>" value="<?= e($link['title']) ?>"></label>
    <label>Kommentar <input name="comment" maxlength="1000" value="<?= e($link['comment']) ?>"></label>
    <label>Login <input name="login" maxlength="255" value="<?= e($link['login']) ?>" autocomplete="off"></label>
    <label>Adgangskode <input name="password" type="password" maxlength="1000" placeholder="<?= $link['password_enc'] !== '' ? '· uændret ·' : 'Valgfri' ?>" autocomplete="new-password"></label>
    <div class="btn-row">
        <button type="submit">Gem</button>
        <a class="btn" href="index.php">Annullér</a>
    </div>
</form>

<form method="post" class="inline">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$link['id'] ?>">
    <input type="hidden" name="action" value="fetchtitle">
    <input type="hidden" name="name" value="<?= e($link['name']) ?>">
    <input type="hidden" name="url" value="<?= e($link['url']) ?>">
    <input type="hidden" name="comment" value="<?= e($link['comment']) ?>">
    <input type="hidden" name="login" value="<?= e($link['login']) ?>">
    <button type="submit" class="secondary">↻ Hent titel fra forsiden</button>
</form>

<p class="hint">Adgangskoden gemmes krypteret og kan ikke vises her – lad feltet stå tomt for at beholde den nuværende. Brug 📋-knapperne på forsiden til at kopiere login/kode.</p>
</body>
</html>
