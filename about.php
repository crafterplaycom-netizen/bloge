<?php
require_once 'includes/config.php';

// Prepare some stats for the about page
$allPackages = $PACKAGES;
$totalDownloads = 0;
foreach($allPackages as $p) {
    $downloadsStr = (string)($p['downloads'] ?? '0');
    if (str_contains(strtolower($downloadsStr), 'k')) {
        $totalDownloads += (float)$downloadsStr * 1000;
    } else {
        $totalDownloads += (float)$downloadsStr;
    }
}

// Format downloads for animation
$dlVal = $totalDownloads >= 1000 ? $totalDownloads/1000 : $totalDownloads;
$dlSuffix = $totalDownloads >= 1000 ? 'k+' : '+';
$dlDecimals = ($totalDownloads >= 1000 && ($totalDownloads % 1000 !== 0)) ? 1 : 0;
?>
<!DOCTYPE html>
<html lang="<?= bloge_current_locale() ?>" dir="<?= bloge_locale_direction() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - <?= SITE_NAME ?></title>
    <?php bloge_render_favicons(); ?>
    <?php bloge_render_site_head_code(); ?>
    <meta name="description" content="Learn about CRAFTER PLAY, the leading licensed football API provider. Built by sports enthusiasts for developers to deliver precision data and elite-level tools.">
    <meta name="keywords" content="about football API, CRAFTER PLAY team, sports data provider, live scores API about">
    <meta property="og:title" content="About Us - <?= SITE_NAME ?>">
    <meta property="og:description" content="Learn about CRAFTER PLAY, the leading licensed football API provider. Built by sports enthusiasts for developers to deliver precision data and elite-level tools.">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="About Us - <?= SITE_NAME ?>">
    <meta name="twitter:description" content="Learn about CRAFTER PLAY, the leading licensed football API provider. Built by sports enthusiasts for developers to deliver precision data and elite-level tools.">
    <link href="assets/css/animations.css" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#000666',
                        secondary: '#632ce5',
                        accent: '#3b82f6',
                        surface: '#fbf8ff'
                    },
                    fontFamily: {
                        sans: ['Outfit', 'Cairo', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <style>
        .gradient-text {
            background: linear-gradient(135deg, #000666 0%, #632ce5 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-pattern {
            background-image: radial-gradient(circle at 2px 2px, rgba(0, 6, 102, 0.05) 1px, transparent 0);
            background-size: 24px 24px;
        }
    </style>
</head>
<body class="bg-surface font-sans text-slate-900 overflow-x-hidden">

    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="relative pt-40 pb-32 overflow-hidden">
        <div class="hero-pattern absolute inset-0 z-0"></div>
        <div class="max-w-7xl mx-auto px-6 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 rounded-full text-xs font-bold text-primary shadow-sm mb-8 reveal">
                        <span class="w-2 h-2 rounded-full bg-primary"></span>
                        <span>OUR MISSION & STORY</span>
                    </div>
                    
                    <h1 class="text-5xl md:text-7xl font-extrabold text-slate-900 mb-8 leading-tight reveal">
                        We're Building the <span class="gradient-text">Future</span> of Sports Publishing.
                    </h1>
                    
                    <p class="text-lg md:text-xl text-slate-500 mb-12 font-medium leading-relaxed reveal reveal-delay-100">
                        At <?= SITE_NAME ?>, we believe that every sports publisher deserves elite-level tools. We focus on performance, speed, and real-time data to help you dominate your niche.
                    </p>
                </div>

                <div class="relative reveal-scale reveal-delay-200">
                    <div class="absolute -inset-4 bg-gradient-to-tr from-primary/10 to-secondary/10 blur-3xl rounded-full"></div>
                    <img 
                        src="assets/images/hayachout.png" 
                        alt="Hayachout Sports" 
                        class="relative z-10 w-full h-auto rounded-[2.5rem] shadow-2xl border border-white/20 transform hover:scale-[1.02] transition-transform duration-700"
                    >
                    <!-- Floating Badge -->
                    <div class="absolute -bottom-6 -left-6 bg-white p-6 rounded-3xl shadow-xl z-20 hidden md:block border border-slate-50 reveal-scale reveal-delay-400">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-emerald-500 rounded-2xl flex items-center justify-center text-white">
                                <?= bloge_icon('check-circle', 'w-6 h-6') ?>
                            </div>
                            <div>
                                <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-1">Status</p>
                                <p class="text-lg font-black text-slate-900 italic">Fully Optimized</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Content Section -->
    <section class="py-24 bg-white relative">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center">
                <div class="reveal-left">
                    <h2 class="text-4xl font-black text-slate-900 mb-8 italic">Who We Are</h2>
                    <p class="text-slate-600 font-medium text-lg leading-relaxed mb-6">
                        Founded by sports enthusiasts and expert developers, <?= SITE_NAME ?> was created to bridge the gap between simple blogging and high-performance sports journalism.
                    </p>
                    <p class="text-slate-600 font-medium text-lg leading-relaxed">
                        We specialize in building highly-available JSON REST APIs and WebSocket streams that are optimized for millisecond-level match updates and seamless integration.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-6 reveal-right">
                    <div class="p-8 rounded-[2rem] bg-surface border border-slate-100 reveal-scale">
                        <p class="text-4xl font-black text-primary mb-2 count-up" data-count-to="<?= count($allPackages) ?>"><?= count($allPackages) ?></p>
                        <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">API Endpoints</p>
                    </div>
                    <div class="p-8 rounded-[2rem] bg-surface border border-slate-100 reveal-scale reveal-delay-100">
                        <p class="text-4xl font-black text-secondary mb-2 count-up" data-count-to="<?= $dlVal ?>" data-suffix="<?= $dlSuffix ?>" data-decimals="<?= $dlDecimals ?>"><?= $totalDownloads ?></p>
                        <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">Daily Requests</p>
                    </div>
                    <div class="p-8 rounded-[2rem] bg-surface border border-slate-100 reveal-scale reveal-delay-200">
                        <p class="text-4xl font-black text-emerald-500 mb-2 count-up" data-count-to="99.9" data-suffix="%">99.9%</p>
                        <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">API Uptime</p>
                    </div>
                    <div class="p-8 rounded-[2rem] bg-surface border border-slate-100 reveal-scale reveal-delay-300">
                        <p class="text-4xl font-black text-slate-900 mb-2 count-up" data-count-to="24">24/7</p>
                        <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">Specialist Support</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Values Section -->
    <section class="py-24 bg-surface relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-20 reveal">
                <h3 class="text-4xl font-black text-slate-900 mb-6">Our Core Values</h3>
                <p class="text-slate-500 font-medium">These principles guide every endpoint we design and every line of code we write.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="p-10 bg-white rounded-[2.5rem] border border-slate-100 hover:shadow-xl transition-all duration-500 reveal-scale">
                    <div class="w-16 h-16 bg-blue-50 rounded-2xl flex items-center justify-center text-blue-600 mb-8">
                        <?= bloge_icon('bolt', 'w-8 h-8') ?>
                    </div>
                    <h4 class="text-2xl font-black text-slate-900 mb-4">Speed Above All</h4>
                    <p class="text-slate-500 font-medium leading-relaxed">In the world of sports, seconds matter. Our endpoints are built for extreme speed, ensuring your sports app never misses a goal.</p>
                </div>

                <div class="p-10 bg-white rounded-[2.5rem] border border-slate-100 hover:shadow-xl transition-all duration-500 reveal-scale reveal-delay-100">
                    <div class="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center text-emerald-600 mb-8">
                        <?= bloge_icon('database', 'w-8 h-8') ?>
                    </div>
                    <h4 class="text-2xl font-black text-slate-900 mb-4">Precision Data</h4>
                    <p class="text-slate-500 font-medium leading-relaxed">Our API solutions are designed for accuracy, delivering match data that you can trust for your live coverage.</p>
                </div>

                <div class="p-10 bg-white rounded-[2.5rem] border border-slate-100 hover:shadow-xl transition-all duration-500 reveal-scale reveal-delay-200">
                    <div class="w-16 h-16 bg-amber-50 rounded-2xl flex items-center justify-center text-amber-600 mb-8">
                        <?= bloge_icon('users', 'w-8 h-8') ?>
                    </div>
                    <h4 class="text-2xl font-black text-slate-900 mb-4">Partner Success</h4>
                    <p class="text-slate-500 font-medium leading-relaxed">We don't have customers; we have partners. Your growth is our primary measure of success.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-24 bg-white">
        <div class="max-w-5xl mx-auto px-6">
            <div class="bg-primary rounded-[3rem] p-12 md:p-20 text-center relative overflow-hidden reveal">
                <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 24px 24px;"></div>
                <div class="relative z-10">
                    <h3 class="text-4xl md:text-5xl font-black text-white mb-8">Join the Elite Sports Network</h3>
                    <p class="text-xl text-blue-100 mb-12 font-medium">Ready to take your sports app to the next level?</p>
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-6">
                        <a href="register.php" class="w-full sm:w-auto px-10 py-5 bg-white text-primary rounded-2xl font-black text-lg hover:-translate-y-1 transition-all shadow-xl">Create Free Account</a>
                        <a href="support.php" class="w-full sm:w-auto px-10 py-5 bg-primary border-2 border-white/20 text-white rounded-2xl font-black text-lg hover:border-white/40 transition-all">Talk to Sales</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/animations.js"></script>
</body>
</html>
