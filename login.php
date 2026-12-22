<?php

ob_start();
session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/helpers/Functions.php';
require_once __DIR__ . '/classes/Auth.php';

initLanguage();

$db = (new Database())->connect();
$auth = new Auth($db);

if ($auth->check()) {
    redirect('index.php');
}

$error = '';
$usernameValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameValue = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verifyCsrf()) {
        $error = __('msg.csrf_invalid');
    } elseif ($auth->login($usernameValue, $password)) {
        setFlash('success', __('msg.welcome', ['name' => $auth->user()['name'] ?? 'Administrator']));
        redirect('index.php');
    } else {
        $error = __('msg.login_invalid');
    }
}

$lang = currentLang();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="UTF-8">
    <title><?= e(__('login.page_title')) ?> — <?= e(__('app.name')) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="public/css/style.css?v=1" rel="stylesheet">
</head>
<body class="auth-page">

<div class="auth-card">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
            <span class="sidebar-brand-icon">
                <i data-lucide="car" style="width:16px;height:16px;"></i>
            </span>
            <div>
                <div style="font-weight:600;font-size:15px;line-height:1.2;"><?= e(__('app.name')) ?></div>
                <div style="font-size:12px;color:var(--muted-foreground);"><?= e(__('app.subtitle')) ?></div>
            </div>
        </div>

        <div class="lang-switcher" aria-label="Language switcher">
            <a href="<?= e(langSwitchUrl('id')) ?>" class="<?= $lang === 'id' ? 'active' : '' ?>">ID</a>
            <a href="<?= e(langSwitchUrl('en')) ?>" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
        </div>
    </div>

    <h1 style="font-size:20px;margin:0 0 4px;"><?= e(__('login.heading')) ?></h1>
    <p style="font-size:13.5px;color:var(--muted-foreground);margin:0 0 20px;">
        <?= e(__('login.subtitle')) ?>
    </p>

    <?php if ($error): ?>
        <div class="ui-alert ui-alert-error py-2 px-3 mb-3">
            <div class="ui-alert-content">
                <i data-lucide="alert-circle" style="width:15px;height:15px;flex-shrink:0;"></i>
                <span><?= e($error) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <?= csrfField() ?>

        <div class="mb-3">
            <label for="username" class="form-label"><?= e(__('login.username')) ?></label>
            <input type="text"
                   id="username"
                   name="username"
                   value="<?= e($usernameValue) ?>"
                   class="form-control"
                   required
                   autofocus>
        </div>

        <div class="mb-4">
            <label for="password" class="form-label"><?= e(__('login.password')) ?></label>
            <input type="password"
                   id="password"
                   name="password"
                   class="form-control"
                   required>
        </div>

        <button type="submit" class="btn-ui btn-ui-primary w-100">
            <i data-lucide="log-in"></i>
            <span><?= e(__('login.submit')) ?></span>
        </button>

        <div class="text-center mt-3" style="font-size:12px;color:var(--muted-foreground);">
            <?= e(__('login.demo_hint')) ?>
        </div>
    </form>
</div>

<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<script>
    if (window.lucide) {
        lucide.createIcons();
    }
</script>
</body>
</html>
<?php ob_end_flush(); ?>
