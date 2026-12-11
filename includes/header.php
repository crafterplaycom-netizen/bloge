<?php
$site_logo = bloge_get_site_logo();
$user = $user ?? bloge_current_user();
$is_index = basename($_SERVER['PHP_SELF']) === 'index.php';
?>
<style>
    .glass-header {
        background: rgba(255, 255, 255, 0.7) !important;
        backdrop-filter: blur(20px) !important;
        -webkit-backdrop-filter: blur(20px) !important;
        border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.03);
    }
    
    /* Critical styles to prevent language switcher flicker */
    .bloge-language-switcher-control {
        min-width: 120px;
        height: 42px;
        border-radius: 0.75rem;
        border: 1px solid rgba(148, 163, 184, 0.15);
        background: transparent;
    }
    .bloge-language-switcher {
        appearance: none;
        -webkit-appearance: none;
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
        opacity: 0; /* Hide until fully styled by the runtime CSS */
        animation: switcher-fade-in 0.3s forwards;
    }
    @keyframes switcher-fade-in {
        to { opacity: 1; }
    }
</style>

<header class="fixed top-0 left-0 right-0 z-[100] transition-all duration-300 <?= !$is_index ? 'glass-header' : '' ?>" id="main-header">
    <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
        <a href="<?= bloge_url('index') ?>" class="flex items-center gap-2 group">
            <?php if ($site_logo): ?>
                <img src="<?= bloge_escape($site_logo) ?>" alt="<?= SITE_NAME ?>" class="h-10 w-auto transition-transform group-hover:scale-105">
            <?php else: ?>
                <div class="w-10 h-10 bg-primary rounded-xl flex items-center justify-center text-white border border-white/10 transition-transform group-hover:scale-110">
                    <?= bloge_icon('code', 'w-6 h-6') ?>
                </div>
                <span class="text-xl font-black text-primary tracking-tight uppercase"><?= SITE_NAME ?></span>
            <?php endif; ?>
        </a>

        <nav class="hidden md:flex items-center gap-10">
            <a href="<?= bloge_url('index#marketplace') ?>" class="text-[13px] font-bold text-slate-500 hover:text-primary transition-all hover:translate-y-[-1px]"><?= bloge_i18n_get('Marketplace') ?></a>
            <a href="<?= bloge_url('index#api') ?>" class="text-[13px] font-bold text-slate-500 hover:text-primary transition-all hover:translate-y-[-1px]"><?= bloge_i18n_get('API Solutions') ?></a>
            <a href="<?= bloge_url('documentation.html') ?>" class="text-[13px] font-bold text-slate-500 hover:text-primary transition-all hover:translate-y-[-1px]"><?= bloge_i18n_get('Documentation') ?></a>
            <a href="<?= bloge_url('about') ?>" class="text-[13px] font-bold text-slate-500 hover:text-primary transition-all hover:translate-y-[-1px]"><?= bloge_i18n_get('About') ?></a>
        </nav>

        <div class="hidden md:flex items-center gap-6">
            <?= bloge_render_language_switcher() ?>
            <div class="h-6 w-[1px] bg-slate-200/60 mx-1"></div>
            <?php if ($user): ?>
                <a href="<?= bloge_url(bloge_is_admin($user) ? 'admin' : 'dashboard') ?>" class="group flex items-center gap-2.5 px-5 h-[42px] bg-primary text-white rounded-xl text-[13px] font-bold hover:shadow-lg hover:shadow-primary/25 transition-all active:scale-95 border border-white/10">
                    <?= bloge_icon('chart-line', 'w-3.5 h-3.5') ?>
                    <span><?= bloge_i18n_get('Workspace') ?></span>
                </a>
            <?php else: ?>
                <a href="<?= bloge_url('login') ?>" class="text-[13px] font-bold text-slate-600 hover:text-primary transition-colors"><?= bloge_i18n_get('Login') ?></a>
                <a href="<?= bloge_url('register') ?>" class="px-6 h-[42px] inline-flex items-center justify-center bg-primary text-white rounded-xl text-[13px] font-bold hover:shadow-lg hover:shadow-primary/25 transition-all active:scale-95 border border-white/10"><?= bloge_i18n_get('Join Now') ?></a>
            <?php endif; ?>
        </div>
        
        <!-- Mobile Menu Button -->
        <button id="mobile-menu-btn" class="md:hidden p-2 text-slate-600 hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary/10 rounded-lg">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>
</header>

<!-- Mobile Sidebar Overlay -->
<div id="mobile-sidebar-overlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[110] opacity-0 pointer-events-none transition-opacity duration-300"></div>

<!-- Mobile Sidebar -->
<aside id="mobile-sidebar" class="fixed top-0 right-0 h-full w-72 bg-white z-[120] transform translate-x-full transition-transform duration-300 shadow-2xl flex flex-col">
    <div class="p-6 flex items-center justify-between border-b border-slate-100">
        <span class="font-black text-xl text-primary uppercase"><?= SITE_NAME ?></span>
        <button id="mobile-sidebar-close" class="p-2 text-slate-400 hover:text-red-500 transition-colors focus:outline-none focus:ring-2 focus:ring-red-500/20 rounded-lg">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
    
    <div class="p-6 flex-1 overflow-y-auto flex flex-col gap-6">
        <nav class="flex flex-col gap-4">
            <a href="<?= bloge_url('index#marketplace') ?>" class="mobile-nav-link text-lg font-bold text-slate-700 hover:text-primary transition-colors"><?= bloge_i18n_get('Marketplace') ?></a>
            <a href="<?= bloge_url('index#api') ?>" class="mobile-nav-link text-lg font-bold text-slate-700 hover:text-primary transition-colors"><?= bloge_i18n_get('API Solutions') ?></a>
            <a href="<?= bloge_url('documentation.html') ?>" class="mobile-nav-link text-lg font-bold text-slate-700 hover:text-primary transition-colors"><?= bloge_i18n_get('Documentation') ?></a>
            <a href="<?= bloge_url('about') ?>" class="mobile-nav-link text-lg font-bold text-slate-700 hover:text-primary transition-colors"><?= bloge_i18n_get('About') ?></a>
        </nav>
        
        <div class="mt-auto flex flex-col gap-4 pt-6 border-t border-slate-100">
            <?= bloge_render_language_switcher('mobile') ?>
            <?php if ($user): ?>
                <a href="<?= bloge_url(bloge_is_admin($user) ? 'admin' : 'dashboard') ?>" class="flex items-center justify-center gap-3 px-5 py-3 bg-primary text-white rounded-xl text-base font-bold hover:bg-opacity-90 transition-all border border-transparent shadow-lg shadow-primary/20">
                    <?= bloge_icon('chart-line', 'w-5 h-5') ?>
                    <span><?= bloge_i18n_get('Workspace') ?></span>
                </a>
            <?php else: ?>
                <a href="<?= bloge_url('login') ?>" class="text-base font-bold text-center text-slate-600 hover:text-primary py-3 transition-colors"><?= bloge_i18n_get('Login') ?></a>
                <a href="<?= bloge_url('register') ?>" class="px-6 py-3 text-center bg-primary text-white rounded-xl text-base font-bold hover:bg-opacity-90 transition-all shadow-lg shadow-primary/20"><?= bloge_i18n_get('Join Now') ?></a>
            <?php endif; ?>
        </div>
    </div>
</aside>

<script>
    (function() {
        const header = document.getElementById('main-header');
        const isIndex = <?= $is_index ? 'true' : 'false' ?>;
        
        window.addEventListener('scroll', () => {
            if (window.scrollY > 20) {
                header.classList.add('glass-header');
            } else {
                if (isIndex) {
                    header.classList.remove('glass-header');
                }
            }
        });

        // Mobile Sidebar Logic
        const menuBtn = document.getElementById('mobile-menu-btn');
        const closeBtn = document.getElementById('mobile-sidebar-close');
        const sidebar = document.getElementById('mobile-sidebar');
        const overlay = document.getElementById('mobile-sidebar-overlay');
        const mobileLinks = document.querySelectorAll('.mobile-nav-link');

        function openSidebar() {
            if(!sidebar) return;
            sidebar.classList.remove('translate-x-full');
            overlay.classList.remove('opacity-0', 'pointer-events-none');
            document.body.style.overflow = 'hidden'; 
        }

        function closeSidebar() {
            if(!sidebar) return;
            sidebar.classList.add('translate-x-full');
            overlay.classList.add('opacity-0', 'pointer-events-none');
            document.body.style.overflow = '';
        }

        menuBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);
        overlay?.addEventListener('click', closeSidebar);

        mobileLinks.forEach(link => {
            link.addEventListener('click', closeSidebar);
        });
    })();
</script>
