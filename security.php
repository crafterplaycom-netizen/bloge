<?php
require_once __DIR__ . '/includes/config.php';
?>
<!DOCTYPE html>
<html class="light" lang="<?= bloge_current_locale() ?>" dir="<?= bloge_locale_direction() ?>">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Security | <?= SITE_NAME ?></title>
    <meta name="description" content="Learn about the security measures CRAFTER PLAY implements to keep your data and API access safe.">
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
            <h1 class="text-4xl font-extrabold text-primary mb-4 tracking-tight">Security Policy</h1>
            <p class="text-slate-500 font-medium">How we protect your data and maintain platform integrity.</p>
        </header>

        <section class="prose prose-slate max-w-none space-y-8">
            <?php $contactSettings = bloge_get_contact_settings(); ?>
            <div class="p-8 bg-white rounded-2xl border border-outline-variant/30 shadow-sm">
                <h2 class="text-xl font-bold text-primary mb-4 flex items-center gap-2">
                    <?= bloge_icon('shield-user', 'w-5 h-5') ?>
                    Data Protection
                </h2>
                <p class="text-slate-600 leading-relaxed font-medium">
                    At <?= SITE_NAME ?>, the security of your account and personal information is our top priority. We use industry-standard encryption protocols (SSL/TLS) to ensure that all data transmitted between your browser and our servers remains private and integral.
                </p>
            </div>

            <div class="p-8 bg-white rounded-2xl border border-outline-variant/30 shadow-sm">
                <h2 class="text-xl font-bold text-primary mb-4 flex items-center gap-2">
                    <?= bloge_icon('key', 'w-5 h-5') ?>
                    Secure API Access
                </h2>
                <p class="text-slate-600 leading-relaxed font-medium">
                    Our API infrastructure is built on zero-trust principles. Every request is authenticated using cryptographically secure keys. We monitor for suspicious activity and automatically rate-limit or block IPs that show malicious behavior.
                </p>
            </div>

            <div class="p-8 bg-white rounded-2xl border border-outline-variant/30 shadow-sm">
                <h2 class="text-xl font-bold text-primary mb-4 flex items-center gap-2">
                    <?= bloge_icon('check-circle', 'w-5 h-5') ?>
                    Vulnerability Reporting
                </h2>
                <p class="text-slate-600 leading-relaxed font-medium">
                    We welcome reports from security researchers. If you believe you've found a security vulnerability on our platform, please contact us at <span class="text-primary font-bold"><?= bloge_escape($contactSettings['gmail'] ?: INITIAL_ADMIN_EMAIL) ?></span>.
                </p>
            </div>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
