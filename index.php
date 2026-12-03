<?php
require __DIR__ . '/lib.php';

csrf_check();

$allowed   = ['name', 'url', 'title', 'comment', 'login', 'created_at'];
$sortField = ['name' => 'name', 'url' => 'url', 'title' => 'title', 'comment' => 'comment', 'login' => 'login', 'created_at' => 'created_at'];
[$sort, $dir] = sort_params($allowed);

$flash = '';

// --- Tilføj -----------------------------------------------------------
if (($_POST['action'] ?? '') === 'add') {
    $name     = trim($_POST['name'] ?? '');
    $url      = trim($_POST['url'] ?? '');
    $comment  = trim($_POST['comment'] ?? '');
    $title    = trim($_POST['title'] ?? '');
    $login    = trim($_POST['login'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($url !== '' && $title === '') {
        $title = fetch_title($url);
    }
    if ($name !== '' && $url !== '') {
        db()->prepare('INSERT INTO links (name, url, title, comment, login, password_enc) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$name, $url, $title, $comment, $login, encrypt_password($password)]);
        redirect('index.php?sort=' . urlencode($sort) . '&dir=' . $dir . '&added=1');
    }
    $flash = 'Navn og URL skal udfyldes.';
}

// --- Slet -------------------------------------------------------------
if (($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        db()->prepare('DELETE FROM links WHERE id = ?')->execute([$id]);
    }
    redirect('index.php?sort=' . urlencode($sort) . '&dir=' . $dir . '&deleted=1');
}

// --- Re-hent titel ----------------------------------------------------
if (($_POST['action'] ?? '') === 'refetch') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $q = db()->prepare('SELECT url FROM links WHERE id = ?');
        $q->execute([$id]);
        if ($u = $q->fetchColumn()) {
            db()->prepare('UPDATE links SET title = ? WHERE id = ?')
                ->execute([fetch_title((string)$u), $id]);
        }
    }
    redirect('index.php?sort=' . urlencode($sort) . '&dir=' . $dir . '&updated=1');
}

if (isset($_GET['added']))   { $flash = 'Link tilføjet.'; }
if (isset($_GET['deleted'])) { $flash = 'Link slettet.'; }
if (isset($_GET['updated'])) { $flash = 'Titel opdateret.'; }

$stmt = db()->prepare(
    'SELECT id, name, url, title, comment, login, password_enc, created_at FROM links
     ORDER BY ' . $sortField[$sort] . ' ' . strtoupper($dir) . ', id ASC'
);
$stmt->execute();
$links = $stmt->fetchAll();

$cols = [
    'name'       => 'Navn',
    'url'        => 'URL',
    'title'      => 'Titel',
    'comment'    => 'Kommentar',
    'login'      => 'Login',
];
?>
<!DOCTYPE html>
<html lang="da">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(APP_TITLE) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<h1><?= e(APP_TITLE) ?></h1>

<?php if ($flash !== ''): ?>
<p class="flash"><?= e($flash) ?></p>
<?php endif; ?>

<!-- Tilføj nyt link -->
<details class="add-box" <?= ($flash === 'Navn og URL skal udfyldes.') ? 'open' : '' ?>>
    <summary>＋ Tilføj link</summary>
    <form method="post" class="add-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <label>Navn <input name="name" required maxlength="255" placeholder="Fx dr.dk"></label>
        <label>URL <input name="url" type="url" required maxlength="2000" placeholder="https://..."></label>
        <label>Kommentar <input name="comment" maxlength="1000" placeholder="Valgfri"></label>
        <label>Login <input name="login" maxlength="255" placeholder="Valgfri" autocomplete="off"></label>
        <label>Adgangskode <input name="password" type="password" maxlength="1000" placeholder="Valgfri" autocomplete="new-password"></label>
        <button type="submit">Gem</button>
        <span class="hint">Titlen hentes automatisk fra linkets forside. Login/kode gemmes krypteret.</span>
    </form>
</details>

<!-- Listen -->
<table>
    <thead>
    <tr>
        <?php foreach ($cols as $key => $label): ?>
            <th><a class="sort" href="<?= e(sort_url($key, $sort, $dir)) ?>"><?= $label . sort_arrow($key, $sort, $dir) ?></a></th>
        <?php endforeach; ?>
        <th>Oprettet</th>
        <th>Kode</th>
        <th class="actions">Handlinger</th>
    </tr>
    </thead>
    <tbody>
    <?php if (!$links): ?>
        <tr><td colspan="8" class="empty">Ingen links endnu – tilføj det første ovenfor.</td></tr>
    <?php endif; ?>
    <?php foreach ($links as $row): ?>
        <tr>
            <td class="name"><?= e($row['name']) ?></td>
            <td class="url"><a href="<?= e($row['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($row['url']) ?></a></td>
            <td class="title"><?= e($row['title']) ?></td>
            <td class="comment"><?= e($row['comment']) ?></td>
            <td class="login"><?= e($row['login']) ?></td>
            <td class="created"><?= e(substr((string)$row['created_at'], 0, 10)) ?></td>
            <td class="cred">
                <?php if ($row['login'] !== ''): ?>
                <button type="button" class="copy" data-id="<?= (int)$row['id'] ?>" data-what="login" title="Kopiér login">📋 login</button>
                <?php endif; ?>
                <?php if ($row['password_enc'] !== ''): ?>
                <button type="button" class="copy" data-id="<?= (int)$row['id'] ?>" data-what="password" title="Kopiér adgangskode">🔑 kode</button>
                <?php endif; ?>
                <?php if ($row['login'] !== ''): ?>
                <button type="button" class="copy" data-id="<?= (int)$row['id'] ?>" data-what="url" title="Kopiér og åbn URL med login og kode: https://login:kode@vært">🔗 URL</button>
                <?php endif; ?>
            </td>
            <td class="actions">
                <form method="post" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="refetch">
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <button type="submit" title="Hent titel fra forsiden igen">↻</button>
                </form>
                <a class="btn" href="edit.php?id=<?= (int)$row['id'] ?>">Ret</a>
                <form method="post" class="inline" onsubmit="return confirm('Slet «<?= e($row['name']) ?>»?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                    <button type="submit" class="danger">Slet</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<p class="count"><?= count($links) ?> link<?= count($links) === 1 ? '' : 's' ?></p>
<script>
const CSRF = <?= json_encode(csrf_token()) ?>;
async function copyCred(id, what, btn) {
    const fd = new FormData();
    fd.append('id', id);
    fd.append('what', what);
    fd.append('csrf', CSRF);
    const win = what === 'url' ? window.open('', '_blank') : null;
    if (win) {
        win.document.title = 'Henter …';
        win.document.body.textContent = 'Henter URL …';
    }
    try {
        const r = await fetch('credential.php', { method: 'POST', body: fd });
        if (!r.ok) throw new Error('fejl');
        const value = await r.text();
        if (win) {
            win.location.replace(value);
        }
        try {
            await navigator.clipboard.writeText(value);
        } catch (e) {
            window.prompt('Kopiér værdien manuelt:', value);
            if (win) return;
        }
        const old = btn.textContent;
        btn.textContent = '✓ kopieret';
        setTimeout(() => { btn.textContent = old; }, 1200);
    } catch (e) {
        if (win) win.close();
        alert('Kunne ikke hente værdien.');
    }
}
document.querySelectorAll('button.copy').forEach(btn => {
    btn.addEventListener('click', () => copyCred(btn.dataset.id, btn.dataset.what, btn));
});
</script>
</body>
</html>
