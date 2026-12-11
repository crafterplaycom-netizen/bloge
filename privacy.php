<?php
require_once __DIR__ . '/includes/config.php';
?>
<!DOCTYPE html>
<html class="light" lang="<?= bloge_current_locale() ?>" dir="<?= bloge_locale_direction() ?>">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Privacy Policy | <?= SITE_NAME ?></title>
    <?php bloge_render_favicons(); ?>
    <?php bloge_render_site_head_code(); ?>
    <meta name="description" content="Review the privacy policy for CRAFTER PLAY to understand how we protect your personal and API usage data.">
    <meta name="robots" content="index, follow">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="assets/css/animations.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&amp;family=Outfit:wght@300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet" />
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#000666",
                        "secondary": "#632ce5",
                        "surface": "#fbf8ff",
                        "on-surface": "#1b1b21",
                        "outline-variant": "#c6c5d4",
                    },
                    fontFamily: { "sans": ["Outfit", "Cairo", "sans-serif"] }
                },
            },
        }
    </script>
</head>
<body class="bg-surface text-on-surface font-sans">
    <?php include 'includes/header.php'; ?>

    <main class="max-w-4xl mx-auto px-6 pt-32 pb-24">
        <header class="mb-12 reveal">
            <h1 class="text-4xl font-extrabold text-primary mb-4 tracking-tight">Privacy Policy</h1>
            <p class="text-slate-500 font-medium">How we handle your information with transparency and respect.</p>
        </header>

        <section class="prose prose-slate max-w-none space-y-10 reveal-delay-200 reveal">
            <?php $contactSettings = bloge_get_contact_settings(); ?>
            <div>
                <h2 class="text-2xl font-bold text-primary mb-4">What We Collect</h2>
                <p class="text-slate-600 leading-relaxed font-medium">
                    We collect minimal personal data necessary to provide our services: your name, email address (for account management), and technical logs related to API usage for security monitoring.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="p-6 bg-white rounded-xl border border-outline-variant/30 shadow-sm reveal-scale">
                    <h3 class="font-bold text-primary mb-2">Cookies</h3>
                    <p class="text-sm text-slate-500 font-medium">We use essential cookies for session management and preference storage only.</p>
                </div>
                <div class="p-6 bg-white rounded-xl border border-outline-variant/30 shadow-sm reveal-scale reveal-delay-100">
                    <h3 class="font-bold text-primary mb-2">Third-Party Data</h3>
                    <p class="text-sm text-slate-500 font-medium">We do not sell your personal data to any third parties for advertising or profiling.</p>
                </div>
            </div>

            <div>
                <h2 class="text-2xl font-bold text-primary mb-4">Data Retention</h2>
                <p class="text-slate-600 leading-relaxed font-medium">
                    Your account data is stored as long as your account is active. You can request account deletion at any time via our support system or account dashboard.
                </p>
            </div>

            <div>
                <h2 class="text-2xl font-bold text-primary mb-4">Contact Privacy Team</h2>
                <p class="text-slate-600 leading-relaxed font-medium">
                    If you have any questions about your privacy rights (GDPR/CCPA), please reach out to our team at <span class="text-primary font-bold"><?= bloge_escape($contactSettings['gmail'] ?: INITIAL_ADMIN_EMAIL) ?></span>.
                </p>
            </div>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/animations.js"></script>
</body>
</html>
