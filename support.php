<?php
require_once __DIR__ . '/includes/config.php';

if (!function_exists('bloge_i18n_get')) {
    require_once __DIR__ . '/includes/i18n.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        bloge_check_rate_limit('support', 5, 60);
        bloge_require_valid_csrf($_POST['csrf_token'] ?? null);
        
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $topic = trim((string)($_POST['topic'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));

        if ($name === '' || $email === '' || $topic === '' || $message === '') {
            throw new RuntimeException('All fields are required.');
        }

        if (mb_strlen($name) > 100) {
            throw new RuntimeException('Name must be 100 characters or less.');
        }

        if (mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid email address.');
        }

        if (mb_strlen($topic) > 200) {
            throw new RuntimeException('Topic must be 200 characters or less.');
        }

        if (mb_strlen($message) > 5000) {
            throw new RuntimeException('Message must be 5000 characters or less.');
        }

        bloge_record_rate_limit_attempt('support');

        $pdo = bloge_db();
        $stmt = $pdo->prepare('INSERT INTO support_messages (name, email, topic, message) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, $topic, $message]);

        bloge_set_flash('success', 'Your message has been sent successfully. We will get back to you soon!');
        header('Location: support.php');
        exit;
    } catch (Exception $e) {
        bloge_set_flash('error', $e->getMessage());
        header('Location: support.php');
        exit;
    }
}


$flash = bloge_pull_flash();
$user = bloge_current_user();
?>
<!DOCTYPE html>
<html class="light" lang="<?= bloge_current_locale() ?>" dir="<?= bloge_locale_direction() ?>">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Support Center | <?= SITE_NAME ?></title>
    <?php bloge_render_favicons(); ?>
    <?php bloge_render_site_head_code(); ?>
    <meta name="description" content="Get 24/7 specialist support for your CRAFTER PLAY football API. We are here to help you integrate live match data seamlessly.">
    <meta name="keywords" content="support, football API support, CRAFTER PLAY help">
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

    <main class="max-w-5xl mx-auto px-6 pt-32 pb-24">
        <!-- Flash Messages -->
        <?php include __DIR__ . '/includes/notification.php'; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-start">
            <header class="reveal-left">
                <?php $contactSettings = bloge_get_contact_settings(); ?>
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-indigo-50 text-indigo-600 rounded-full text-[10px] font-black uppercase tracking-widest mb-6">
                    Support Hub
                </div>
                <h1 class="text-5xl font-extrabold text-primary mb-6 tracking-tight leading-tight">We're here to <br>empower your growth.</h1>
                <p class="text-slate-500 text-lg font-medium mb-12">
                    Need technical help with a script? Or have questions about our API plans? Our dedicated expert support team is ready to assist.
                </p>

                <div class="flex items-center gap-10 mt-6">
                    <a href="mailto:<?= bloge_escape($contactSettings['gmail'] ?: INITIAL_ADMIN_EMAIL) ?>" class="transition-transform hover:scale-110" title="Email Us">
                        <?= bloge_icon('gmail', 'w-11 h-11', true) ?>
                    </a>

                    <a href="https://wa.me/<?= bloge_escape(preg_replace('/\D+/', '', $contactSettings['whatsapp_number'] ?: WHATSAPP_NUMBER)) ?>" target="_blank" class="transition-transform hover:scale-110" title="WhatsApp Message">
                        <?= bloge_icon('whatsapp', 'w-11 h-11', true) ?>
                    </a>

                    <a href="<?= bloge_escape($contactSettings['x'] ?: '#') ?>" target="_blank" class="transition-transform hover:scale-110" title="Twitter / X">
                        <?= bloge_icon('x', 'w-9 h-9', true) ?>
                    </a>

                    <a href="<?= bloge_escape($contactSettings['telegram'] ?: '#') ?>" target="_blank" class="transition-transform hover:scale-110" title="Telegram Channel">
                        <?= bloge_icon('telegram', 'w-11 h-11', true) ?>
                    </a>
                </div>
            </header>

            <div class="bg-white p-8 md:p-10 rounded-3xl border border-outline-variant/30 shadow-2xl shadow-primary/5 reveal-right">
                <h2 class="text-2xl font-bold text-primary mb-8">Send us a message</h2>
                <form action="support.php" method="POST" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= bloge_csrf_token() ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 ms-1 uppercase tracking-tight opacity-70">Your Name</label>
                            <input type="text" name="name" required placeholder="John Doe" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all font-medium" />
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-slate-700 ms-1 uppercase tracking-tight opacity-70">Email Address</label>
                            <input type="email" name="email" required placeholder="john@example.com" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all font-medium" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 ms-1 uppercase tracking-tight opacity-70">Product / Topic</label>
                        <select name="topic" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all font-medium rtl:bg-left rtl:pl-10">
                            <option value="Technical Issue (Endpoint)">Technical Issue (Endpoint)</option>
                            <option value="API Support">API Support</option>
                            <option value="Billing / Account">Billing / Account</option>
                            <option value="Other / General">Other / General</option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-medium text-slate-700 ms-1 uppercase tracking-tight opacity-70">Message Detail</label>
                        <textarea name="message" required rows="5" placeholder="How can we help you today?" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all font-medium resize-none"></textarea>
                    </div>

                    <button type="submit" class="w-full py-4 bg-primary text-white font-bold rounded-xl shadow-lg shadow-primary/10 hover:bg-blue-900 transition-all active:scale-[0.98]">
                        Deliver Message
                    </button>
                </form>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/animations.js"></script>
</body>
</html>
