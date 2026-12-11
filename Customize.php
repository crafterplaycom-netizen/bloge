<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$slug = (string) ($_GET['slug'] ?? '');
$package = getPackageBySlug($slug);

if (!$package) {
    $package = $PACKAGES[0] ?? null;
    if ($package) {
        $slug = (string) $package['slug'];
    }
}

if (!$package) {
    http_response_code(404);
    echo '<h1>Package not found</h1>';
    exit;
}

$currentUser = bloge_current_user();
if ($currentUser === null) {
    bloge_set_flash('info', 'Please log in before configuring an endpoint.');
    bloge_redirect(bloge_url('login.php?redirect=' . rawurlencode('Customize.php?slug=' . $slug)));
}

if (!bloge_can_access_package($currentUser, (string) $package['slug'])) {
    bloge_set_flash('error', 'This package is not unlocked on your account yet.');
    bloge_redirect(bloge_url('details.php?slug=' . urlencode((string) $package['slug'])));
}

if (bloge_package_is_wordpress($package)) {
    bloge_set_flash('info', 'This endpoint requires SDK integration. Use the download action instead of the visual editor.');
    bloge_redirect(bloge_url('details.php?slug=' . urlencode((string) $package['slug'])));
}

$template = [
    'slug'     => (string) $package['slug'],
    'name'     => (string) $package['name'],
    'category' => (string) $package['category'],
    'status'   => 'Unlocked',
    'price'    => (string) $package['price'],
    'summary'  => (string) $package['summary'],
    'xml_path' => (string) $package['xml_path'],
];
$xmlPath = $template['xml_path'];
$isAdmin = bloge_is_admin($currentUser);
$userName = $currentUser['name'] ?? 'User';
$userEmail = $currentUser['email'] ?? '';
$userInitial = strtoupper(substr($userName, 0, 1));
$jsonInlineFlags = JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT;
$initialTemplateXml = '';
$workspaceRoot = realpath(__DIR__) ?: __DIR__;
$normalizedXmlRelativePath = ltrim(str_replace(['../', '..\\'], '', $xmlPath), '/\\');
$candidateXmlPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $normalizedXmlRelativePath);
$resolvedXmlPath = realpath($candidateXmlPath);

if ($resolvedXmlPath !== false && str_starts_with($resolvedXmlPath, $workspaceRoot) && is_file($resolvedXmlPath)) {
    $initialTemplateXml = (string) file_get_contents($resolvedXmlPath);
}

$defaultSidebarTab = $isAdmin ? 'colors' : 'upload';
?>
<!DOCTYPE html>
<html class="light" lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta name="robots" content="noindex, nofollow" />
    <title><?= bloge_escape($template['name']) ?> - Customization Dashboard</title>
    <?php bloge_render_favicons(); ?>
    <?php bloge_render_site_head_code(); ?>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&amp;family=Outfit:wght@300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet" />
    <link href="assets/css/pages/account.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/pages/account.css') ?>" rel="stylesheet" />
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "surface-container-high": "#eae7ef", "on-error": "#ffffff", "surface-dim": "#dbd9e1", "background": "#fbf8ff", "on-tertiary": "#ffffff", "surface-container-lowest": "#ffffff", "error": "#ba1a1a", "inverse-surface": "#303036", "primary-fixed": "#e0e0ff", "on-surface-variant": "#454652", "surface-container-highest": "#e4e1ea", "on-primary-fixed-variant": "#343d96", "on-error-container": "#93000a", "on-secondary-container": "#fcf6ff", "outline": "#767683", "on-primary-container": "#8690ee", "on-secondary-fixed": "#20005f", "primary": "#000666", "surface-bright": "#fbf8ff", "secondary": "#632ce5", "surface-variant": "#e4e1ea", "primary-container": "#1a237e", "on-primary-fixed": "#000767", "on-tertiary-fixed-variant": "#004b70", "error-container": "#ffdad6", "surface-tint": "#4c56af", "tertiary-container": "#00334e", "primary-fixed-dim": "#bdc2ff", "outline-variant": "#c6c5d4", "inverse-on-surface": "#f2eff8", "surface-container": "#efecf5", "surface": "#fbf8ff", "on-tertiary-container": "#00a0e9", "on-surface": "#1b1b21", "tertiary": "#001d2f", "inverse-primary": "#bdc2ff", "on-primary": "#ffffff", "tertiary-fixed": "#cae6ff", "tertiary-fixed-dim": "#8dcdff", "secondary-container": "#7c4dff", "on-background": "#1b1b21", "on-secondary": "#ffffff", "on-secondary-fixed-variant": "#4f00d0", "surface-container-low": "#f5f2fb", "on-tertiary-fixed": "#001e30", "secondary-fixed": "#e8deff", "secondary-fixed-dim": "#cdbdff"
                    },
                    borderRadius: { "DEFAULT": "0.5rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" },
                    fontFamily: { "sans": ["Outfit", "Cairo", "sans-serif"], "headline": ["Outfit", "Cairo", "sans-serif"], "body": ["Outfit", "Cairo", "sans-serif"], "label": ["Outfit", "Cairo", "sans-serif"] }
                },
            },
        };
    </script>
    <style>
        body { font-family: 'Outfit', sans-serif; }
        input[type="color"]::-webkit-color-swatch-wrapper { padding: 0; }
        input[type="color"]::-webkit-color-swatch { border: none; border-radius: 0; }
        input[type="color"]::-moz-color-swatch { border: none; border-radius: 0; }
    </style>
</head>

<body class="bg-surface text-on-surface font-body selection:bg-primary-fixed selection:text-on-primary-fixed">

    <aside id="app-sidebar" class="fixed left-0 top-0 h-full flex flex-col bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 w-64 z-[100] transform -translate-x-full lg:translate-x-0 transition-transform duration-300">
        <div class="h-16 flex items-center justify-between px-8 border-b border-slate-200 dark:border-slate-800 mb-6">
            <a href="<?= bloge_url('index.php') ?>" class="block">
                <?php $acctLogo = bloge_get_site_logo(); ?>
                <?php if (strpos($acctLogo, 'logo.png') !== false): ?>
                    <h1 class="text-lg font-black text-blue-900 dark:text-blue-100 uppercase tracking-tight">SaaS</h1>
                <?php else: ?>
                    <img src="<?= bloge_escape($acctLogo) ?>" alt="Logo" style="height: 28px; width: auto;" />
                <?php endif; ?>
            </a>
            <button id="sidebar-close-btn" class="lg:hidden p-1 text-slate-400 hover:text-red-500 transition-colors focus:outline-none rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav class="flex-1 space-y-1 px-4">
            <?php if (!$isAdmin): ?>
            <button class="sidebar-tab w-full flex items-center gap-3 px-4 py-3 <?= $defaultSidebarTab === 'upload' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50' ?> rounded-lg font-medium transition-all" data-tab="upload">
                <?= bloge_icon('cloud-download', 'w-5 h-5') ?>
                <?= bloge_i18n_get('Upload') ?>
            </button>
            <?php endif; ?>
            <button class="sidebar-tab w-full flex items-center gap-3 px-4 py-3 <?= $defaultSidebarTab === 'colors' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50' ?> rounded-lg font-medium transition-all" data-tab="colors">
                <?= bloge_icon('pallete', 'w-5 h-5') ?>
                <?= bloge_i18n_get('Colors') ?>
            </button>
            <button class="sidebar-tab w-full flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-50 rounded-lg font-medium transition-all" data-tab="logo">
                <?= bloge_icon('img', 'w-5 h-5') ?>
                <?= bloge_i18n_get('Logo') ?>
            </button>
            <button class="sidebar-tab w-full flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-50 rounded-lg font-medium transition-all" data-tab="seo">
                <?= bloge_icon('search', 'w-5 h-5') ?>
                <?= bloge_i18n_get('SEO') ?>
            </button>
            <button class="sidebar-tab w-full flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-50 rounded-lg font-medium transition-all" data-tab="ads">
                <?= bloge_icon($isAdmin ? 'key' : 'code', 'w-5 h-5') ?>
                <?= $isAdmin ? bloge_i18n_get('Key Settings') : bloge_i18n_get('Ad Codes') ?>
            </button>
        </nav>

        <div class="mt-auto border-t border-slate-100 pt-4 px-4 pb-4 space-y-3">
            <?= bloge_render_language_switcher('mobile') ?>
            <a href="details.php?slug=<?= urlencode($slug) ?>" class="flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-50 rounded-lg font-medium transition-all text-sm">
                <?= bloge_icon('left-2', 'w-4 h-4') ?>
                <?= bloge_i18n_get('Back to Details') ?>
            </a>
            <!-- Admin Panel link removed -->
        </div>

        <!-- Sidebar preview button removed -->
    </aside>

    <!-- Mobile Sidebar Overlay -->
    <div id="mobile-sidebar-overlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[90] opacity-0 pointer-events-none transition-opacity duration-300 lg:hidden"></div>

    <main class="lg:ml-64 min-h-screen flex flex-col bg-surface overflow-hidden w-full lg:w-auto max-w-full">
        <header class="flex justify-between items-center px-4 lg:px-8 h-16 w-full bg-[#fbf8ff]/80 backdrop-blur-sm border-b border-slate-200 sticky top-0 z-40">
            <!-- Mobile Logo & Menu -->
            <div class="flex items-center lg:hidden gap-3">
                <button id="mobile-menu-btn" class="p-2 text-slate-600 hover:text-blue-600 transition-colors rounded-lg focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <a href="<?= bloge_url('index.php') ?>" class="block">
                    <?php $acctLogo = bloge_get_site_logo(); ?>
                    <?php if (strpos($acctLogo, 'logo.png') !== false): ?>
                        <h1 class="text-lg font-black text-blue-900 uppercase tracking-tight">SaaS</h1>
                    <?php else: ?>
                        <img src="<?= bloge_escape($acctLogo) ?>" alt="Logo" style="height: 24px; width: auto;" />
                    <?php endif; ?>
                </a>
            </div>

            <!-- Search Bar -->
            <div class="hidden lg:block flex-1 max-w-[650px]">
                <div class="relative flex items-center">
                    <span class="absolute left-4 text-blue-900 flex items-center">
                        <?= bloge_icon('search', 'text-[20px] w-5 h-5 inline-block') ?>
                    </span>
                    <input type="text" placeholder="<?= bloge_i18n_get('Search customizations....') ?>" class="w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-full text-sm font-body text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 " />
                </div>
            </div>

            <!-- Right Actions -->
            <div class="hidden lg:flex items-center gap-4 ml-6">
                <?= bloge_render_language_switcher() ?>
                <!-- Home Button -->
                <a href="<?= bloge_url('index.php') ?>" class="flex items-center justify-center w-11 h-11 bg-white border border-slate-200 rounded-full text-slate-600 hover:bg-slate-50 transition-colors shrink-0 relative group overflow-hidden">
                    <?= bloge_icon('home', 'w-[22px] h-[22px] group-hover:scale-110 transition-transform') ?>
                </a>
                
                <!-- Notification Button -->
                <button class="flex items-center justify-center w-11 h-11 bg-white border border-slate-200 rounded-full text-slate-600 hover:bg-slate-50 transition-colors shrink-0 relative group overflow-hidden">
                    <?= bloge_icon('notification', 'w-[22px] h-[22px] group-hover:scale-110 transition-transform') ?>
                    <span class="absolute top-3 right-3 w-1.5 h-1.5 bg-red-500 rounded-full border border-white"></span>
                </button>

                <!-- Divider -->
                <div class="w-px h-8 bg-slate-200 mx-2"></div>

                <!-- User Profile -->
                <a href="<?= bloge_url('dashboard.php') ?>" class="flex items-center gap-3 cursor-pointer group shrink-0">
                    <div class="w-11 h-11 rounded-full border-2 border-white flex items-center justify-center bg-blue-900 text-white font-bold overflow-hidden text-sm relative">
                        <?= bloge_escape($userInitial) ?>
                    </div>
                    <div class="flex flex-col">
                        <span class="text-[14px] font-bold text-slate-800 group-hover:text-blue-700 transition-colors whitespace-nowrap leading-none"><?= bloge_escape($userName) ?></span>
                        <span class="text-[11px] text-slate-500 mt-1 truncate whitespace-nowrap leading-none"><?= bloge_escape($userEmail) ?></span>
                    </div>
                </a>
            </div>
        </header>

        <div class="flex flex-col lg:flex-row flex-1 overflow-hidden h-[calc(100vh-64px)]">
        <section class="w-full lg:w-[400px] h-auto lg:h-full overflow-y-auto p-4 lg:p-8 bg-surface border-b lg:border-b-0 lg:border-r border-slate-100 shrink-0">
            <!-- Template name and summary removed -->


            <form id="customizer-form">
                <?php if (!$isAdmin): ?>
                <div class="tab-content" id="tab-upload">
                    <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-6"><?= bloge_i18n_get('Config Upload') ?></h3>
                    <div class="space-y-6">
                        <div class="border-2 border-dashed border-slate-200 rounded-2xl bg-white/50 p-8 text-center transition-all hover:border-indigo-300 group">
                            <label for="template-file-input" class="cursor-pointer block">
                                <input id="template-file-input" type="file" accept=".xml,.json,text/xml,application/json" class="hidden">
                                <div class="mb-4 flex justify-center">
                                    <?= bloge_icon('cloud-download', 'w-10 h-10 text-slate-300 group-hover:text-indigo-500 transition-colors') ?>
                                </div>
                                <span class="block text-sm font-bold text-blue-900 mb-1"><?= bloge_i18n_get('Choose Config JSON File') ?></span>
                                <span class="block text-xs text-slate-400"><?= bloge_i18n_get('or load default from settings') ?></span>
                            </label>
                        </div>
                        <div class="grid gap-2">
                            <div class="flex items-center justify-between p-4 bg-white rounded-xl border border-slate-100 shadow-sm">
                                <span class="text-xs text-slate-500 font-medium"><?= bloge_i18n_get('File Name') ?></span>
                                <span class="text-xs font-black text-blue-900" id="template-file-name"><?= bloge_i18n_get('No file loaded') ?></span>
                            </div>
                            <div class="flex items-center justify-between p-4 bg-white rounded-xl border border-slate-100 shadow-sm">
                                <span class="text-xs text-slate-500 font-medium"><?= bloge_i18n_get('Status') ?></span>
                                <span class="text-xs font-black text-blue-900" id="template-mode-label"><?= bloge_i18n_get('Not loaded') ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="tab-content<?= $isAdmin ? '' : ' hidden' ?>" id="tab-colors">
                    <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-6"><?= bloge_i18n_get('Color Architecture') ?></h3>
                    <div class="space-y-6">
                        <div class="space-y-4">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Header Color') ?></label>
                            <div class="flex items-center gap-3 p-3 bg-slate-100/50 rounded-xl transition-all focus-within:bg-white focus-within:ring-2 focus-within:ring-indigo-500/10">
                                <input id="header-color-input" name="headerColor" type="color" value="#30204d" class="color-chip-input w-10 h-10 rounded-lg border-2 border-white shadow-sm cursor-pointer p-0 overflow-hidden">
                                <span class="text-sm font-mono text-slate-500 uppercase">#30204d</span>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Accent Color') ?></label>
                            <div class="flex items-center gap-3 p-3 bg-slate-100/50 rounded-xl transition-all focus-within:bg-white focus-within:ring-2 focus-within:ring-indigo-500/10">
                                <input id="accent-color-input" name="accentColor" type="color" value="#b42478" class="color-chip-input w-10 h-10 rounded-lg border-2 border-white shadow-sm cursor-pointer p-0 overflow-hidden">
                                <span class="text-sm font-mono text-slate-500 uppercase">#b42478</span>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Page Background') ?></label>
                            <div class="flex items-center gap-3 p-3 bg-slate-100/50 rounded-xl transition-all focus-within:bg-white focus-within:ring-2 focus-within:ring-indigo-500/10">
                                <input id="page-bg-color-input" name="pageBgColor" type="color" value="#eeeeee" class="color-chip-input w-10 h-10 rounded-lg border-2 border-white shadow-sm cursor-pointer p-0 overflow-hidden">
                                <span class="text-sm font-mono text-slate-500 uppercase">#eeeeee</span>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Card Surface') ?></label>
                            <div class="flex items-center gap-3 p-3 bg-slate-100/50 rounded-xl transition-all focus-within:bg-white focus-within:ring-2 focus-within:ring-indigo-500/10">
                                <input id="surface-bg-color-input" name="surfaceBgColor" type="color" value="#ffffff" class="color-chip-input w-10 h-10 rounded-lg border-2 border-white shadow-sm cursor-pointer p-0 overflow-hidden">
                                <span class="text-sm font-mono text-slate-500 uppercase">#ffffff</span>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Text Color') ?></label>
                            <div class="flex items-center gap-3 p-3 bg-slate-100/50 rounded-xl transition-all focus-within:bg-white focus-within:ring-2 focus-within:ring-indigo-500/10">
                                <input id="text-main-color-input" name="textMainColor" type="color" value="#333333" class="color-chip-input w-10 h-10 rounded-lg border-2 border-white shadow-sm cursor-pointer p-0 overflow-hidden">
                                <span class="text-sm font-mono text-slate-500 uppercase">#333333</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-content hidden" id="tab-logo">
                    <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-6"><?= bloge_i18n_get('Logo Settings') ?></h3>
                    <div class="space-y-6">
                        <div class="grid grid-cols-2 gap-2 bg-slate-200/50 p-1 rounded-xl">
                            <button id="logo-source-upload-btn" type="button" class="py-2.5 rounded-lg text-xs font-bold transition-all bg-white text-blue-900 shadow-sm" data-logo-source="upload">
                                <?= bloge_i18n_get('Upload Logo') ?>
                            </button>
                            <button id="logo-source-url-btn" type="button" class="py-2.5 rounded-lg text-xs font-bold transition-all text-slate-500 hover:text-blue-900" data-logo-source="url">
                                <?= bloge_i18n_get('Logo URL') ?>
                            </button>
                        </div>
                        <div id="logo-upload-panel" class="space-y-6">
                            <div class="border-2 border-dashed border-slate-200 rounded-2xl bg-white/50 p-8 text-center transition-all hover:border-indigo-300 group">
                                <label for="logo-file-input" class="cursor-pointer block">
                                    <input id="logo-file-input" type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden">
                                    <div class="mb-4 flex justify-center">
                                        <?= bloge_icon('cloud-download', 'w-10 h-10 text-slate-300 group-hover:text-indigo-500 transition-colors') ?>
                                    </div>
                                    <span class="block text-sm font-bold text-blue-900 mb-1" id="logo-upload-title"><?= bloge_i18n_get('Choose Logo File') ?></span>
                                    <span class="block text-xs text-slate-400" id="logo-upload-subtitle"><?= bloge_i18n_get('Upload PNG, JPG, WEBP, or GIF (max 3 MB)') ?></span>
                                </label>
                            </div>
                        </div>
                        <div id="logo-url-panel" class="space-y-6 hidden">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Logo URL') ?></label>
                                <input id="logo-url-input" name="logoUrl" type="url" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="https://example.com/logo.png">
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Logo Alt Text') ?></label>
                            <input id="logo-alt-input" name="logoAlt" type="text" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="<?= bloge_i18n_get('Site Name') ?>">
                        </div>
                    </div>
                </div>

                <div class="tab-content hidden" id="tab-seo">
                    <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-6"><?= bloge_i18n_get('SEO Settings') ?></h3>
                    <div class="space-y-6">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <label class="text-sm font-bold text-blue-900 block"><?= bloge_i18n_get('Page Language') ?></label>
                                <span class="text-[11px] font-medium text-slate-400"><?= bloge_i18n_get('AR / EN / AUTO') ?></span>
                            </div>
                            <input id="seo-language-mode-input" name="seoLanguageMode" type="hidden" value="auto">
                            <div class="grid grid-cols-3 gap-2 rounded-2xl bg-slate-100 p-1.5">
                                <button
                                    type="button"
                                    class="seo-language-switch rounded-xl px-3 py-2.5 text-sm font-bold transition-all"
                                    data-seo-language-switch="ar"
                                >
                                    العربية
                                </button>
                                <button
                                    type="button"
                                    class="seo-language-switch rounded-xl px-3 py-2.5 text-sm font-bold transition-all"
                                    data-seo-language-switch="en"
                                >
                                    English
                                </button>
                                <button
                                    type="button"
                                    class="seo-language-switch rounded-xl px-3 py-2.5 text-sm font-bold transition-all"
                                    data-seo-language-switch="auto"
                                >
                                    <?= bloge_i18n_get('Auto') ?>
                                </button>
                            </div>
                            <p class="text-xs text-slate-500 font-medium"><?= bloge_i18n_get('Choose the page language behavior for the exported XML template.') ?></p>
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Site Title') ?></label>
                            <input id="seo-title-input" name="seoTitle" type="text" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="<?= bloge_i18n_get('Site Name') ?>">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Site Description') ?></label>
                            <textarea id="seo-desc-input" name="seoDesc" rows="4" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body resize-y" placeholder="<?= bloge_i18n_get('Brief description of your site for search engines') ?>"></textarea>
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Custom Header Codes (Optional)') ?></label>
                            <textarea id="seo-header-input" name="seoHeader" rows="5" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body resize-y font-mono" placeholder="<meta name='author' content='...'>&#10;<script>...</script>"></textarea>
                        </div>
                    </div>
                </div>

                <div class="tab-content hidden" id="tab-ads">
                    <?php if ($isAdmin): ?>
                    <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-2"><?= bloge_i18n_get('Key Integration') ?></h3>
                    <p class="text-[11px] text-slate-500 mb-6 font-medium"><?= bloge_i18n_get('Manage API key values that should be written directly into the endpoint configuration.') ?></p>
                    <div class="space-y-6">
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('KEY') ?></label>
                            <input id="api-key-input" name="apiKey" type="text" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body--mono" placeholder="<?= bloge_i18n_get('Enter KEY') ?>">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Key Provider URL') ?></label>
                            <input id="key-provider-url-input" name="keyProviderUrl" type="url" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body" placeholder="https://api.example.com/v1">
                        </div>
                        <div class="grid gap-2">
                            <div class="flex items-center justify-between p-4 bg-white rounded-xl border border-slate-100 shadow-sm">
                                <span class="text-xs text-slate-500 font-medium"><?= bloge_i18n_get('File Name') ?></span>
                                <span class="text-xs font-black text-blue-900" id="template-file-name"><?= bloge_i18n_get('No file loaded') ?></span>
                            </div>
                            <div class="flex items-center justify-between p-4 bg-white rounded-xl border border-slate-100 shadow-sm">
                                <span class="text-xs text-slate-500 font-medium"><?= bloge_i18n_get('Status') ?></span>
                                <span class="text-xs font-black text-blue-900" id="template-mode-label"><?= bloge_i18n_get('Not loaded') ?></span>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <!-- Ad Code Injection header removed -->

                    <div class="space-y-6">
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('KEY') ?></label>
                            <input id="api-key-input" name="apiKey" type="text" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body--mono" placeholder="<?= bloge_i18n_get('Enter KEY') ?>">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Top Banner Ad') ?></label>
                            <textarea id="top-ad-input" name="topAd" rows="5" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body resize-y min-h-[110px] w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body--mono" placeholder="<?= bloge_i18n_get('Paste HTML / Image URL / JS link') ?>"></textarea>
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Bottom Banner Ad') ?></label>
                            <textarea id="bottom-ad-input" name="bottomAd" rows="5" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body resize-y min-h-[110px] w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body--mono" placeholder="<?= bloge_i18n_get('Paste HTML / Image URL / JS link') ?>"></textarea>
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Match Page Ad') ?></label>
                            <textarea id="match-ad-input" name="matchAd" rows="5" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body resize-y min-h-[110px] w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body--mono" placeholder="<?= bloge_i18n_get('Paste HTML / Image URL / JS link') ?>"></textarea>
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-blue-900 mb-2 block"><?= bloge_i18n_get('Inline Stream Ad') ?></label>
                            <textarea id="inline-ad-input" name="inlineAd" rows="5" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body resize-y min-h-[110px] w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all font-body--mono" placeholder="<?= bloge_i18n_get('Paste HTML / Image URL / JS link') ?>"></textarea>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="flex-1 h-full overflow-y-auto p-4 lg:p-8 bg-white relative flex flex-col items-center">
            <div class="absolute top-8 left-8 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-indigo-500 shadow-[0_0_10px_rgba(99,44,229,0.5)]"></span>
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest"><?= bloge_i18n_get('Live JSON Preview') ?></span>
            </div>

            <div class="absolute top-6 right-8 flex items-center gap-2">
                <button id="copy-template-btn" disabled class="flex items-center justify-center gap-2 px-4 py-2 bg-indigo-50 text-indigo-700 rounded-xl font-bold hover:bg-indigo-100 active:scale-[0.98] transition-all disabled:opacity-50 disabled:cursor-not-allowed shadow-sm border border-indigo-100">
                    <span class="text-xs"><?= bloge_i18n_get('Copy') ?></span>
                    <?= bloge_icon('copy', 'w-4 h-4') ?>
                </button>
                <button id="download-template-btn" disabled class="flex items-center justify-center gap-2 px-4 py-2 bg-blue-900 text-white rounded-xl font-bold hover:bg-blue-800 active:scale-[0.98] transition-all disabled:opacity-50 disabled:cursor-not-allowed shadow-sm">
                    <span class="text-xs"><?= bloge_i18n_get('Download') ?></span>
                    <?= bloge_icon('import', 'w-4 h-4') ?>
                </button>
            </div>


            <div class="w-full max-w-[1100px] mt-12 bg-white rounded-3xl border border-slate-100 overflow-hidden" id="theme-preview">
                <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex gap-2">
                        <div class="w-2.5 h-2.5 rounded-full bg-red-400/50"></div>
                        <div class="w-2.5 h-2.5 rounded-full bg-amber-400/50"></div>
                        <div class="w-2.5 h-2.5 rounded-full bg-emerald-400/50"></div>
                    </div>
                    <div class="flex items-center gap-3">
                        <!-- Status badge removed -->
                        <button id="open-preview-btn-fab" disabled class="flex items-center gap-2 px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-[10px] font-black text-slate-700 uppercase tracking-widest hover:bg-slate-50 transition-all disabled:opacity-50 disabled:cursor-not-allowed group">
                            <?= bloge_icon('eye', 'w-4 h-4 opacity-70') ?>
                            <?= bloge_i18n_get('LIVE PREVIEW') ?>
                        </button>
                    </div>
                </div>

                <div class="bg-white">
                    <div id="preview-viewport" class="w-full h-full">
                        <iframe id="xml-visual-preview-frame" class="w-full min-h-[700px] bg-white border-0" title="<?= bloge_i18n_get('JSON Live Data Preview') ?>"></iframe>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-100 bg-white/50 flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?= bloge_i18n_get('Rendered JSON Data') ?></span>
                        <!-- Badges removed -->
                    </div>
                </div>
            </div>


        </section>
        </div>
        <!-- Dashboard Footer -->
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </main>

    <script>
        document.querySelectorAll('.sidebar-tab').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.sidebar-tab').forEach(b => {
                    b.classList.remove('bg-blue-50', 'text-blue-700');
                    b.classList.add('text-slate-600');
                });
                btn.classList.add('bg-blue-50', 'text-blue-700');
                btn.classList.remove('text-slate-600');

                const tabId = btn.getAttribute('data-tab');
                document.querySelectorAll('.tab-content').forEach(tc => tc.classList.add('hidden'));
                document.getElementById('tab-' + tabId)?.classList.remove('hidden');

                // On mobile, close sidebar when clicking a tab
                if (window.innerWidth < 1024) {
                    toggleSidebar();
                }
            });
        });

        const sidebar = document.getElementById('app-sidebar');
        const overlay = document.getElementById('mobile-sidebar-overlay');
        const menuBtn = document.getElementById('mobile-menu-btn');
        const closeBtn = document.getElementById('sidebar-close-btn');

        function toggleSidebar() {
            if (!sidebar) return;
            const isOpen = !sidebar.classList.contains('-translate-x-full');
            if (isOpen) {
                sidebar.classList.add('-translate-x-full');
                overlay?.classList.add('opacity-0', 'pointer-events-none');
            } else {
                sidebar.classList.remove('-translate-x-full');
                overlay?.classList.remove('opacity-0', 'pointer-events-none');
            }
        }

        menuBtn?.addEventListener('click', toggleSidebar);
        closeBtn?.addEventListener('click', toggleSidebar);
        overlay?.addEventListener('click', toggleSidebar);

        document.querySelectorAll('input[type="color"]').forEach(input => {
            const hexSpan = input.parentElement.querySelector('span');
            if (hexSpan) {
                input.addEventListener('input', () => {
                    hexSpan.textContent = input.value;
                });
            }
        });

        const syncedBtns = document.querySelectorAll('#open-preview-btn-fab');
        const mainDlBtn = document.getElementById('download-template-btn');
        if (mainDlBtn) {
            new MutationObserver(() => {
                const isDisabled = mainDlBtn.disabled;
                syncedBtns.forEach(btn => {
                    btn.disabled = isDisabled;
                });
            }).observe(mainDlBtn, { attributes: true, attributeFilter: ['disabled'] });
        }
    </script>

    <script>
        window.BLOGE_DASHBOARD_CONFIG = {
            templateName: <?= json_encode($template['name'], $jsonInlineFlags) ?>,
            currentTemplatePath: <?= json_encode($xmlPath, $jsonInlineFlags) ?>,
            initialTemplateXml: <?= json_encode($initialTemplateXml, $jsonInlineFlags) ?>,
            previewRenderEndpoint: <?= json_encode(bloge_url('preview-render.php'), $jsonInlineFlags) ?>,
            previewPage: <?= json_encode(bloge_url('preview.php'), $jsonInlineFlags) ?>,
            logoUploadEndpoint: <?= json_encode(bloge_url('upload-logo.php'), $jsonInlineFlags) ?>,
            saveTemplateEndpoint: <?= json_encode(bloge_url('save-template.php'), $jsonInlineFlags) ?>,
            templateSlug: <?= json_encode($template['slug'], $jsonInlineFlags) ?>,
            csrfToken: <?= json_encode(bloge_csrf_token(), $jsonInlineFlags) ?>,
            detailPage: 'details.php?slug=<?= urlencode($slug) ?>',
            autoLoadCurrentTemplate: true,
            isAdmin: <?= $isAdmin ? 'true' : 'false' ?>
        };
    </script>
    <!-- Global Upload Progress Overlay -->
    <div id="upload-progress-overlay" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-300">
        <div class="bg-white dark:bg-slate-800 rounded-3xl p-8 shadow-2xl w-full max-w-sm mx-4 transform scale-95 transition-transform duration-300" id="upload-progress-card">
            <div class="flex flex-col items-center text-center">
                <div class="w-20 h-20 bg-indigo-50 dark:bg-indigo-500/10 rounded-full flex items-center justify-center mb-6 relative">
                    <div class="absolute inset-0 rounded-full border-4 border-indigo-100 dark:border-indigo-500/20"></div>
                    <div id="upload-progress-ring" class="absolute inset-0 rounded-full border-4 border-indigo-600 dark:border-indigo-400 border-t-transparent animate-spin opacity-0"></div>
                    <?= bloge_icon('cloud-download', 'w-10 h-10 text-indigo-600 dark:text-indigo-400 relative z-10') ?>
                </div>
                <h3 class="text-xl font-black text-slate-800 dark:text-white mb-2" id="upload-progress-title">جاري الرفع...</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 mb-8 line-clamp-1" id="upload-progress-filename">برجاء الانتظار</p>
                
                <div class="w-full bg-slate-100 dark:bg-slate-700 h-3 rounded-full overflow-hidden mb-4 relative">
                    <div id="upload-progress-bar" class="h-full bg-indigo-600 dark:bg-indigo-400 w-0 transition-all duration-300 ease-out shadow-[0_0_10px_rgba(99,44,229,0.3)]"></div>
                </div>
                
                <div class="flex justify-between w-full items-center">
                    <span class="text-sm font-black text-indigo-600 dark:text-indigo-400" id="upload-progress-percent">0%</span>
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-widest" id="upload-progress-status">يتم المعالجة</span>
                </div>
            </div>
        </div>
    </div>

<script src="assets/js/blogger-customizer.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/blogger-customizer.js') ?>"></script>
</body>

</html>
