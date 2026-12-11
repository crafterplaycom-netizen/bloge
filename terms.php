<?php
require_once __DIR__ . '/includes/config.php';
?>
<!DOCTYPE html>
<html class="light" lang="<?= bloge_current_locale() ?>" dir="<?= bloge_locale_direction() ?>">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Terms of Service | <?= SITE_NAME ?></title>
    <?php bloge_render_favicons(); ?>
    <?php bloge_render_site_head_code(); ?>
    <meta name="description" content="Read the precise terms and conditions for using the CRAFTER PLAY licensed football API platform.">
    <meta name="robots" content="index, follow">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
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
        <header class="mb-12">
            <h1 class="text-4xl font-extrabold text-primary mb-4 tracking-tight">Terms of Service</h1>
            <p class="text-slate-500 font-medium">Last updated: <?= date('F d, Y') ?></p>
        </header>

        <section class="prose prose-slate max-w-none space-y-10">
            <div>
                <h2 class="text-2xl font-bold text-primary mb-4">1. Acceptance of Terms</h2>
                <p class="text-slate-600 leading-relaxed font-medium">
                    By accessing or using the <?= SITE_NAME ?> platform, you agree to be bound by these Terms of Service. If you do not agree with any part of these terms, you may not access our services.
                </p>
            </div>

            <div>
                <h2 class="text-2xl font-bold text-primary mb-4">2. License to Use</h2>
                <p class="text-slate-600 leading-relaxed font-medium">
                    We grant you a non-exclusive, non-transferable, revocable license to use our API endpoints and data services for your professional or personal projects, subject to the specific usage limits of your purchased plan.
                </p>
            </div>

            <div>
                <h2 class="text-2xl font-bold text-primary mb-4">3. Prohibited Conduct</h2>
                <p class="text-slate-600 leading-relaxed font-medium">
                    You agree not to:
                </p>
                <ul class="list-disc pl-6 mt-4 space-y-2 text-slate-600 font-medium">
                    <li>Resell, redistribute, or sublicense our source code without explicit permission.</li>
                    <li>Attempt to reverse-engineer our API infrastructure.</li>
                    <li>Use our services for any illegal activities or data scraping.</li>
                </ul>
            </div>

            <div class="p-8 bg-blue-50/50 rounded-2xl border border-blue-100">
                <h2 class="text-xl font-bold text-blue-900 mb-2">Notice on Digital Goods</h2>
                <p class="text-blue-700/80 text-sm font-medium">
                    Due to the nature of SaaS data services, once a purchase is made and data has been accessed or fetched through our endpoints, refunds are generally not provided unless there is a confirmed technical defect in the core API.
                </p>
            </div>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
