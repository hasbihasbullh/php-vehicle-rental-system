<?php
$currentUser = $auth->user();
$initials = strtoupper(substr($currentUser['name'] ?? 'A', 0, 2));
$flash = getFlash();
$lang = currentLang();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? __('nav.dashboard')) ?> — <?= e(__('app.name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="public/css/style.css?v=6" rel="stylesheet">
</head>
<body>

<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

<div class="app-shell">
    <!-- Sidebar -->
    <aside class="app-sidebar" id="appSidebar">
        <a href="index.php?page=dashboard" class="sidebar-brand">
            <span class="sidebar-brand-icon">
                <i data-lucide="car" style="width:16px;height:16px;"></i>
            </span>
            <div>
                <span class="sidebar-brand-text"><?= e(__('app.name')) ?></span>
                <span class="sidebar-brand-sub"><?= e(__('app.subtitle')) ?></span>
            </div>
        </a>

        <nav class="sidebar-nav">
            <div class="sidebar-group">
                <div class="sidebar-group-label"><?= e(__('nav.group.overview')) ?></div>
                <a href="index.php?page=dashboard" class="sidebar-link <?= $page === 'dashboard' ? 'active' : '' ?>">
                    <i data-lucide="layout-dashboard"></i>
                    <span><?= e(__('nav.dashboard')) ?></span>
                </a>
            </div>

            <div class="sidebar-group">
                <div class="sidebar-group-label"><?= e(__('nav.group.master')) ?></div>
                <a href="index.php?page=vehicles" class="sidebar-link <?= $page === 'vehicles' ? 'active' : '' ?>">
                    <i data-lucide="car-front"></i>
                    <span><?= e(__('nav.vehicles')) ?></span>
                </a>
                <a href="index.php?page=customers" class="sidebar-link <?= $page === 'customers' ? 'active' : '' ?>">
                    <i data-lucide="users"></i>
                    <span><?= e(__('nav.customers')) ?></span>
                </a>
            </div>

            <div class="sidebar-group">
                <div class="sidebar-group-label"><?= e(__('nav.group.operations')) ?></div>
                <a href="index.php?page=rental-create" class="sidebar-link <?= $page === 'rental-create' ? 'active' : '' ?>">
                    <i data-lucide="key-round"></i>
                    <span><?= e(__('nav.rental_create')) ?></span>
                </a>
                <a href="index.php?page=rentals" class="sidebar-link <?= in_array($page, ['rentals', 'receipt'], true) ? 'active' : '' ?>">
                    <i data-lucide="clipboard-list"></i>
                    <span><?= e(__('nav.rentals')) ?></span>
                </a>
            </div>

            <div class="sidebar-group">
                <div class="sidebar-group-label"><?= e(__('nav.group.analytics')) ?></div>
                <a href="index.php?page=simulator" class="sidebar-link <?= $page === 'simulator' ? 'active' : '' ?>">
                    <i data-lucide="calculator"></i>
                    <span><?= e(__('nav.simulator')) ?></span>
                </a>
                <a href="index.php?page=reports" class="sidebar-link <?= $page === 'reports' ? 'active' : '' ?>">
                    <i data-lucide="file-bar-chart"></i>
                    <span><?= e(__('nav.reports')) ?></span>
                </a>
            </div>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="sidebar-user-info">
                    <span class="sidebar-avatar"><?= e($initials) ?></span>
                    <div style="min-width:0;">
                        <div class="sidebar-user-name"><?= e($currentUser['name'] ?? 'Admin') ?></div>
                        <div class="sidebar-user-role"><?= e($currentUser['role'] ?? 'admin') ?></div>
                    </div>
                </div>
                <a href="logout.php" class="btn-ui btn-ui-ghost btn-ui-icon" title="<?= e(__('nav.sign_out')) ?>">
                    <i data-lucide="log-out"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="app-main">
        <header class="app-topbar">
            <div class="topbar-left">
                <button type="button" class="btn-ui btn-ui-outline btn-ui-icon mobile-menu-btn" onclick="toggleSidebar()" aria-label="Toggle menu">
                    <i data-lucide="menu"></i>
                </button>
                <div class="topbar-breadcrumb">
                    <span><?= e(__('app.name')) ?></span>
                    <i data-lucide="chevron-right" style="width:14px;height:14px;"></i>
                    <span class="current"><?= e($pageTitle ?? __('nav.dashboard')) ?></span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <div class="lang-switcher" aria-label="Language switcher">
                    <a href="<?= e(langSwitchUrl('id')) ?>" class="<?= $lang === 'id' ? 'active' : '' ?>">ID</a>
                    <a href="<?= e(langSwitchUrl('en')) ?>" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
                </div>
                <span class="ui-badge ui-badge-neutral d-none d-sm-inline-flex">
                    <?= date('d M Y') ?>
                </span>
            </div>
        </header>

        <main class="app-content">
            <?php if ($flash): ?>
                <div class="ui-alert ui-alert-<?= e($flash['type']) ?>" role="alert">
                    <div class="ui-alert-content">
                        <?php if ($flash['type'] === 'success'): ?>
                            <i data-lucide="check-circle-2" style="width:16px;height:16px;flex-shrink:0;"></i>
                        <?php elseif ($flash['type'] === 'error'): ?>
                            <i data-lucide="alert-circle" style="width:16px;height:16px;flex-shrink:0;"></i>
                        <?php elseif ($flash['type'] === 'warning'): ?>
                            <i data-lucide="alert-triangle" style="width:16px;height:16px;flex-shrink:0;"></i>
                        <?php else: ?>
                            <i data-lucide="info" style="width:16px;height:16px;flex-shrink:0;"></i>
                        <?php endif; ?>
                        <span><?= e($flash['message']) ?></span>
                    </div>
                    <button type="button" class="btn-close" style="font-size:11px;" onclick="this.parentElement.remove()" aria-label="Close"></button>
                </div>
            <?php endif; ?>
