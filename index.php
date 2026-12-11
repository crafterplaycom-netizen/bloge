<?php
header('Link: </.well-known/api-catalog>; rel="api-catalog", </documentation.html>; rel="service-doc"');

if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/markdown') !== false) {
    header('Content-Type: text/markdown');
    header('x-markdown-tokens: true');
    echo "# Dominate The Match Day\n\nWith Elite Sports Data. High-performance REST API and WebSockets optimized for live scores, match stats, and ultimate precision.\n\n## Connect\n\nCheck out our API catalog at `/.well-known/api-catalog` to get started.";
    exit;
}

require_once __DIR__ . '/includes/config.php';
$user = bloge_current_user();
$apiCatalog = bloge_load_api_packages();
$allPackages = $PACKAGES;
$siteSettings = bloge_get_contact_settings();
$heroVideoUrl = trim((string) ($siteSettings['hero_video_url'] ?? 'assets/video/kora.mp4'));

// Group packages by type for filtering
$bloggerPackages = array_filter($allPackages, fn($p) => bloge_normalize_package_type($p['template_type'] ?? 'blogger') === 'blogger');
$wpPackages = array_filter($allPackages, fn($p) => bloge_normalize_package_type($p['template_type'] ?? 'blogger') === 'wordpress');

$totalDownloads = 0;
foreach($allPackages as $p) {
    $downloadsStr = (string)($p['downloads'] ?? '0');
    if (str_contains(strtolower($downloadsStr), 'k')) {
        $totalDownloads += (float)$downloadsStr * 1000;
    } else {
        $totalDownloads += (float)$downloadsStr;
    }
}
$totalDownloadsLabel = $totalDownloads > 1000 ? number_format($totalDownloads/1000, 1) . 'k+' : $totalDownloads . '+';
?>
<!DOCTYPE html>
<html lang="<?= bloge_current_locale() ?>" dir="<?= bloge_locale_direction() ?>" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
        $dynamicTitle = bloge_get_site_title();
        $dynamicDesc = bloge_get_site_description() ?: 'Get real-time, licensed football data with ' . SITE_NAME . '. We provide high-speed sports stats, live scores, and match analytics with millisecond precision.';
    ?>
    <title><?= bloge_escape($dynamicTitle) ?></title>
    <?php bloge_render_favicons(); ?>
    <meta name="description" content="<?= bloge_escape($dynamicDesc) ?>">
    <meta name="keywords" content="football API, live scores API, sports data, soccer API, licensed football API, real-time match data">
    <meta property="og:title" content="<?= bloge_escape($dynamicTitle) ?>">
    <meta property="og:description" content="<?= bloge_escape($dynamicDesc) ?>">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= bloge_escape($dynamicTitle) ?>">
    <meta name="twitter:description" content="<?= bloge_escape($dynamicDesc) ?>">
    <?php bloge_render_site_head_code(); ?>
    <script>
    if (navigator.modelContext && navigator.modelContext.provideContext) {
        navigator.modelContext.provideContext({
            tools: [
                {
                    name: "search_teams",
                    description: "Search for sports teams in our database",
                    inputSchema: {
                        type: "object",
                        properties: {
                            query: { type: "string", description: "The search query" }
                        },
                        required: ["query"]
                    },
                    execute: async (args) => {
                        console.log("Searching teams for", args.query);
                        return { success: true, message: "Use the REST API for detailed results." };
                    }
                }
            ]
        });
    }
    </script>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#000666",
                        "secondary": "#632ce5",
                        "surface": "#fbf8ff",
                        "accent": "#7c4dff",
                    },
                    fontFamily: {
                        "sans": ["Outfit", "Cairo", "sans-serif"],
                    }
                },
            },
        };
    </script>
    <link href="assets/css/animations.css" rel="stylesheet">
    <style>
        .hero-pattern {
            background-color: #fbf8ff;
            background-image: radial-gradient(#000666 0.5px, transparent 0.5px), radial-gradient(#000666 0.5px, #fbf8ff 0.5px);
            background-size: 20px 20px;
            background-position: 0 0,10px 10px;
            opacity: 0.03;
        }
        .gradient-text {
            background: linear-gradient(135deg, #000666 0%, #632ce5 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        @keyframes rotate-blob {
            0% { transform: rotate(0deg) scale(1); }
            100% { transform: rotate(360deg) scale(1.1); }
        }
        
        .animated-blob {
            --size: 700px;
            --speed: 25s;
            --easing: cubic-bezier(0.4, 0, 0.2, 1);
            width: var(--size);
            height: var(--size);
            filter: blur(calc(var(--size) / 4));
            background-image: linear-gradient(135deg, #7c4dff, #ff4081, #00e5ff);
            animation: rotate-blob var(--speed) var(--easing) alternate infinite;
            border-radius: 30% 70% 70% 30%/30% 30% 70% 70%;
            position: absolute;
            z-index: 1;
            opacity: 0.3;
            pointer-events: none;
        }
        
        @keyframes float {
            0% { transform: translateY(0px) rotate(var(--rot, 0deg)); }
            50% { transform: translateY(-10px) rotate(var(--rot, 0deg)); }
            100% { transform: translateY(0px) rotate(var(--rot, 0deg)); }
        }

        .animate-float {
            animation: float 4s ease-in-out infinite;
        }

        .dark-glow-bg {
            background-color: #02040a;
            position: relative;
            overflow: hidden;
        }
        
        .dark-glow-blob {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at center, rgba(110, 32, 255, 0.15) 0%, rgba(110, 32, 255, 0) 70%);
            filter: blur(120px);
            z-index: 0;
            pointer-events: none;
        }

        .card-shadow {
            box-shadow: 0 10px 30px -10px rgba(0, 6, 102, 0.08);
        }
        .card-shadow:hover {
            box-shadow: 0 20px 40px -15px rgba(0, 6, 102, 0.15);
        }

        #typing-text, #typing-text-2 {
            border-right: 4px solid #632ce5;
            padding-right: 8px;
            animation: blink 0.7s infinite;
        }

        @keyframes blink {
            0%, 100% { border-color: transparent; }
            50% { border-color: #632ce5; }
        }
    </style>
</head>
<body class="bg-surface font-sans text-slate-900 overflow-x-hidden">

    <!-- Navigation -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="relative pt-40 pb-32 overflow-hidden">
        <div class="hero-pattern absolute inset-0 z-0"></div>
        
        <!-- Hidden Source Video (Hiding via opacity/position to keep it 'active' for the browser) -->
        <video 
            id="hero-video-source"
            autoplay 
            muted 
            loop 
            playsinline 
            class="opacity-0 absolute pointer-events-none -z-50 w-1 h-1"
        >
            <source src="<?= bloge_escape($heroVideoUrl) ?>" type="video/mp4">
        </video>

        <!-- Canvas for rendering (Anti-Overlay Protection) -->
        <canvas 
            id="hero-canvas"
            class="absolute inset-0 w-full h-full object-cover grayscale opacity-20 pointer-events-none z-0"
        ></canvas>
        
        <!-- Interaction Shield -->
        <div class="absolute inset-0 z-[1] pointer-events-auto bg-transparent"></div>
        
        <script>
            (function() {
                const video = document.getElementById('hero-video-source');
                const canvas = document.getElementById('hero-canvas');
                if (!video || !canvas) return;

                const ctx = canvas.getContext('2d', { alpha: false });
                let isRendering = false;
                
                function updateCanvasSize() {
                    canvas.width = canvas.offsetWidth;
                    canvas.height = canvas.offsetHeight;
                }

                window.addEventListener('resize', updateCanvasSize);
                updateCanvasSize();

                function render() {
                    if (video.paused || video.ended) {
                        isRendering = false;
                        return;
                    }
                    
                    isRendering = true;
                    const vWidth = video.videoWidth;
                    const vHeight = video.videoHeight;
                    
                    if (vWidth && vHeight) {
                        const cWidth = canvas.width;
                        const cHeight = canvas.height;
                        const vRatio = vWidth / vHeight;
                        const cRatio = cWidth / cHeight;
                        
                        let sWidth, sHeight, sx, sy;
                        if (cRatio > vRatio) {
                            sWidth = vWidth;
                            sHeight = vWidth / cRatio;
                            sx = 0;
                            sy = (vHeight - sHeight) / 2;
                        } else {
                            sHeight = vHeight;
                            sWidth = vHeight * cRatio;
                            sx = (vWidth - sWidth) / 2;
                            sy = 0;
                        }
                        
                        ctx.drawImage(video, sx, sy, sWidth, sHeight, 0, 0, cWidth, cHeight);
                    }
                    requestAnimationFrame(render);
                }

                video.addEventListener('loadedmetadata', updateCanvasSize);
                video.addEventListener('play', () => {
                    if (!isRendering) render();
                });

                // Force play for some mobile browsers
                const startPlayback = () => {
                    video.play().then(() => {
                        if (!isRendering) render();
                    }).catch(() => {
                        // Retry on next interaction if needed
                    });
                };

                video.addEventListener('canplay', startPlayback);
                if (video.readyState >= 3) startPlayback();
            })();
        </script>
        
        <!-- Gradient Overlay for readability -->
        <div class="absolute inset-0 bg-gradient-to-b from-surface/80 via-transparent to-surface z-0 pointer-events-none"></div>



        <div class="max-w-7xl mx-auto px-6 relative z-10 text-center">
            <div class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 rounded-full text-xs font-bold text-primary shadow-sm mb-8">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>TRUSTED BY <?= $totalDownloadsLabel ?> DEVELOPERS</span>
            </div>
            
            <h1 class="text-5xl md:text-7xl font-extrabold text-slate-900 mb-6 leading-tight reveal">
                Dominate The <span class="gradient-text" id="typing-text">Match Day</span> <br>With Elite Sports Data
            </h1>
            
            <p class="text-lg md:text-xl text-slate-500 max-w-2xl mx-auto mb-12 font-medium reveal reveal-delay-100">
                High-performance REST API and WebSockets optimized for live scores, match stats, and ultimate precision. Build your professional sports app today.
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 reveal reveal-delay-200">
                <a href="#marketplace" class="w-full sm:w-auto px-8 py-4 bg-primary text-white rounded-2xl font-bold text-lg shadow-xl shadow-primary/20 hover:-translate-y-1 hover:shadow-2xl transition-all active:scale-95">
                    Browse API Catalog
                </a>
                <a href="#api" class="w-full sm:w-auto px-8 py-4 bg-white border border-slate-200 text-slate-700 rounded-2xl font-bold text-lg hover:bg-slate-50 transition-all active:scale-95">
                    Explore API Plans
                </a>
            </div>

            <div class="mt-20 grid grid-cols-2 md:grid-cols-4 gap-8 max-w-4xl mx-auto reveal reveal-delay-300">
                <div class="text-center">
                    <p class="text-3xl font-black text-primary count-up" data-count-to="<?= count($allPackages) ?>"><?= count($allPackages) ?></p>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">Endpoints</p>
                </div>
                <div class="text-center border-l border-slate-100">
                    <?php
                        $dlVal = $totalDownloads >= 1000 ? $totalDownloads/1000 : $totalDownloads;
                        $dlSuffix = $totalDownloads >= 1000 ? 'k+' : '+';
                        $dlDecimals = ($totalDownloads >= 1000 && ($totalDownloads % 1000 !== 0)) ? 1 : 0;
                    ?>
                    <p class="text-3xl font-black text-primary count-up" data-count-to="<?= $dlVal ?>" data-suffix="<?= $dlSuffix ?>" data-decimals="<?= $dlDecimals ?>"><?= $totalDownloadsLabel ?></p>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">Requests</p>
                </div>
                <div class="text-center border-l border-slate-100">
                    <p class="text-3xl font-black text-primary count-up" data-count-to="4.9" data-suffix="/5" data-decimals="1">4.9/5</p>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">Best Rated</p>
                </div>
                <div class="text-center border-l border-slate-100">
                    <p class="text-3xl font-black text-primary count-up" data-count-to="24" data-suffix="/7">24/7</p>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">Expert Help</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us / Core Benefits -->
    <section class="py-32 bg-white relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center max-w-4xl mx-auto mb-20 px-6 reveal">
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-primary/5 rounded-full mb-8">
                    <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                    <h2 class="text-[10px] font-black text-primary uppercase tracking-[0.3em]">The Architect Standard</h2>
                </div>
                <h3 class="text-5xl md:text-5xl font-black text-slate-900 mb-8 italic tracking-tight leading-[0.9]">
                    Masterfully <span class="text-primary not-italic">Engineered</span> <br>For Digital Growth.
                </h3>
                <p class="text-slate-500 font-medium text-lg leading-relaxed max-w-2xl mx-auto">
                    We don't just provide data. We deliver a high-performance sports API ecosystem designed to respond instantly and give your apps a competitive edge.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <!-- Left: Interactive Features -->
                <div class="lg:col-span-5 space-y-4">
                    <div class="p-8 rounded-[2rem] bg-surface border border-slate-100 hover:border-primary/20 hover:translate-x-2 transition-all duration-500 group cursor-default reveal-left">
                        <div class="flex gap-6">
                            <div class="w-14 h-14 rounded-2xl bg-white shadow-xl flex items-center justify-center text-primary shrink-0 group-hover:bg-primary group-hover:text-white transition-all duration-500">
                                <?= bloge_icon('bolt', 'w-7 h-7') ?>
                            </div>
                            <div>
                                <h4 class="text-xl font-black text-slate-900 mb-2">Match-Ready Performance</h4>
                                <p class="text-sm text-slate-500 font-medium leading-relaxed">Engineered for developers. Every endpoint is tuned for extreme speed to ensure match data loads instantly for thousands of requests.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-8 rounded-[2rem] bg-surface border border-slate-100 hover:border-secondary/20 hover:translate-x-2 transition-all duration-500 group cursor-default reveal-left reveal-delay-100">
                        <div class="flex gap-6">
                            <div class="w-14 h-14 rounded-2xl bg-white shadow-xl flex items-center justify-center text-secondary shrink-0 group-hover:bg-secondary group-hover:text-white transition-all duration-500">
                                <?= bloge_icon('shield-user', 'w-7 h-7') ?>
                            </div>
                            <div>
                                <h4 class="text-xl font-black text-slate-900 mb-2">Live SEO Architecture</h4>
                                <p class="text-sm text-slate-500 font-medium leading-relaxed">Rank for every match result. Structured sport data and semantic news HTML are baked into the core to beat the competition.</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-8 rounded-[2rem] bg-surface border border-slate-100 hover:border-accent/20 hover:translate-x-2 transition-all duration-500 group cursor-default reveal-left reveal-delay-200">
                        <div class="flex gap-6">
                            <div class="w-14 h-14 rounded-2xl bg-white shadow-xl flex items-center justify-center text-accent shrink-0 group-hover:bg-accent group-hover:text-white transition-all duration-500">
                                <?= bloge_icon('settings', 'w-7 h-7') ?>
                            </div>
                            <div>
                                <h4 class="text-xl font-black text-slate-900 mb-2">Integrate Without Limits</h4>
                                <p class="text-sm text-slate-500 font-medium leading-relaxed">Fetch data exactly how you need it. Our JSON payloads give you control over every variable to create a scalable sporting application.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Visual Mockup -->
                <div class="lg:col-span-7 relative reveal-right">
                    <div class="absolute -inset-10 bg-gradient-to-tr from-primary/5 via-secondary/5 to-accent/5 blur-3xl rounded-full"></div>
                    
                    <div class="relative">
                        <!-- Main Mockup -->
                        <div class="bg-slate-900 rounded-[2.5rem] p-3 shadow-2xl border border-white/5 transform lg:rotate-2 hover:rotate-0 transition-transform duration-700 overflow-hidden">
                            <div class="bg-white rounded-[2rem] overflow-hidden aspect-video relative">
                                 <img src="<?= bloge_escape($siteSettings['hero_side_image_url'] ?? 'assets/images/hayachout.png') ?>" alt="Sports Match Script Preview" class="w-full h-full object-cover">
                                
                                <!-- Floating UI elements -->
                                <div class="absolute inset-0 bg-black/10 flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity">
                                    <div class="px-6 py-3 bg-white/90 backdrop-blur-xl rounded-full shadow-2xl border border-white flex items-center gap-3">
                                        <div class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></div>
                                        <span class="text-sm font-black text-slate-900 uppercase tracking-widest">Live Customizing</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Secondary Floating Card -->
                        <div class="absolute -bottom-10 -start-10 md:-start-20 w-64 p-6 bg-white rounded-3xl shadow-2xl border border-slate-100 hidden md:block animate-float">
                            <div class="flex items-center gap-4 mb-4">
                                <div class="w-10 h-10 rounded-xl bg-primary/10 flex items-center justify-center text-primary">
                                    <?= bloge_icon('chart-line', 'w-6 h-6') ?>
                                </div>
                                <div>
                                    <p class="text-xs font-black text-slate-400 uppercase">Growth Sync</p>
                                    <p class="text-sm font-bold text-slate-900">+42% SEO Score</p>
                                </div>
                            </div>
                            <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                                <div class="bg-primary h-full w-[85%] rounded-full"></div>
                            </div>
                        </div>

                        <!-- Data Tag 1 -->
                        <div class="absolute top-10 -end-5 md:-end-10 p-3 bg-accent text-white rounded-xl shadow-xl rtl:-rotate-12 rotate-12 hidden md:block">
                            <?= bloge_icon('bolt', 'w-5 h-5') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How it Works -->
    <section class="py-24 bg-surface">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-16 reveal">
                <h2 class="text-sm font-black text-primary uppercase tracking-[0.2em] mb-4">Workflow</h2>
                <h3 class="text-4xl font-black text-slate-900">How to Architect Your Site</h3>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="relative text-center group reveal-scale">
                    <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-md border border-slate-100 group-hover:bg-primary group-hover:text-white transition-all duration-300">
                        <span class="text-xl font-black">01</span>
                    </div>
                    <h4 class="font-bold text-slate-900 mb-2">Select API Plan</h4>
                    <p class="text-xs text-slate-500 font-medium">Browse our API catalog and choose the data plan that fits your match coverage.</p>
                    <div class="hidden md:block absolute top-8 start-[calc(50%+40px)] w-full border-t-2 border-dashed border-slate-200"></div>
                </div>
                <div class="relative text-center group reveal-scale reveal-delay-100">
                    <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-md border border-slate-100 group-hover:bg-primary group-hover:text-white transition-all duration-300">
                        <span class="text-xl font-black">02</span>
                    </div>
                    <h4 class="font-bold text-slate-900 mb-2">Sync Sports Data</h4>
                    <p class="text-xs text-slate-500 font-medium">Link your domain and set up your personal API keys for live match tracking.</p>
                    <div class="hidden md:block absolute top-8 start-[calc(50%+40px)] w-full border-t-2 border-dashed border-slate-200"></div>
                </div>
                <div class="relative text-center group reveal-scale reveal-delay-200">
                    <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-md border border-slate-100 group-hover:bg-primary group-hover:text-white transition-all duration-300">
                        <span class="text-xl font-black">03</span>
                    </div>
                    <h4 class="font-bold text-slate-900 mb-2">Integrate Securely</h4>
                    <p class="text-xs text-slate-500 font-medium">Use our comprehensive documentation to securely integrate match data into your platform.</p>
                    <div class="hidden md:block absolute top-8 start-[calc(50%+40px)] w-full border-t-2 border-dashed border-slate-200"></div>
                </div>
                <div class="relative text-center group reveal-scale reveal-delay-300">
                    <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-md border border-slate-100 group-hover:bg-emerald-500 group-hover:text-white transition-all duration-300">
                        <?= bloge_icon('check-circle', 'w-8 h-8') ?>
                    </div>
                    <h4 class="font-bold text-slate-900 mb-2">Go Live</h4>
                    <p class="text-xs text-slate-500 font-medium">Go Live with real-time match data and launch your sports app to the world.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Marketplace Section -->
    <section id="marketplace" class="py-32 bg-white relative overflow-hidden">
        <!-- Subtle Pattern Background -->
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(#632ce5 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="max-w-7xl mx-auto px-6 relative z-10">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-12 mb-20">
                <div class="max-w-2xl reveal">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-primary/5 rounded-full mb-6">
                        <div class="w-1.5 h-1.5 rounded-full bg-primary animate-pulse"></div>
                        <span class="text-[10px] font-black text-primary uppercase tracking-[0.2em]">API Packages</span>
                    </div>
                    <h3 class="text-4xl md:text-5xl font-black text-slate-900 mb-6 italic tracking-tight leading-[0.9]">
                        The Premier <span class="gradient-text" id="typing-text-2">Data</span> <br>Sports Hub.
                    </h3>
                    <p class="text-slate-500 font-medium text-lg max-w-lg">
                        Browse our hand-picked selection of high-quality data endpoints, engineered for sports apps and live score sites.
                    </p>
                </div>
                
                <div class="relative bg-slate-50 p-2 rounded-2xl border border-slate-100 flex items-center justify-between reveal reveal-delay-100" id="filter-nav">
                    <!-- Sliding Indicator -->
                    <div id="filter-indicator" class="absolute h-[calc(100%-16px)] top-2 bg-primary rounded-2xl border border-slate-100 transition-all duration-500 ease-out z-0"></div>
                    
                    <button class="filter-btn relative z-10 px-8 py-3.5 rounded-2xl text-sm font-black transition-all text-white active-link" data-filter="all">All Plans</button>
                    <button class="filter-btn relative z-10 px-8 py-3.5 rounded-2xl text-sm font-black transition-all text-slate-400 hover:text-slate-600" data-filter="blogger">Blogger</button>
                    <button class="filter-btn relative z-10 px-8 py-3.5 rounded-2xl text-sm font-black transition-all text-slate-400 hover:text-slate-600" data-filter="wordpress">WordPress</button>
                </div>
            </div>

            <!-- Package Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8" id="package-grid">
                <?php foreach($allPackages as $index => $package): ?>
                <?php 
                    $type = bloge_normalize_package_type($package['template_type'] ?? 'blogger');
                    $isWp = $type === 'wordpress';
                    $delayIndex = ($index % 5) * 100;
                    $delayClass = $delayIndex > 0 ? "reveal-delay-$delayIndex" : "";
                ?>
                <div class="package-card group bg-white rounded-3xl border border-slate-100 overflow-hidden transition-all duration-500 hover:-translate-y-3 hover:shadow-[0_40px_80px_-20px_rgba(0,6,102,0.1)] will-change-transform transform-gpu relative reveal-scale <?= $delayClass ?>" data-type="<?= $type ?>">
                    <!-- Global Click Area -->
                    <a href="details.php?slug=<?= urlencode($package['slug']) ?>" class="absolute inset-0 z-20"></a>
                    
                    <div class="relative aspect-[16/10] overflow-hidden transform translate-z-0" style="isolation: isolate; backface-visibility: hidden; -webkit-mask-image: -webkit-radial-gradient(white, black);">
                        <img src="<?= bloge_escape($package['image'] ?? '') ?>" alt="<?= bloge_escape($package['name'] ?? '') ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-1000">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-slate-900/40 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500 flex items-end p-8">
                            <a href="details.php?slug=<?= urlencode($package['slug']) ?>" class="w-full py-4 bg-white text-slate-900 rounded-2xl text-center font-black text-sm shadow-2xl hover:bg-primary hover:text-white transition-all transform translate-y-4 group-hover:translate-y-0 duration-500">View Data Package</a>
                        </div>
                        <div class="absolute top-6 start-6 flex gap-2">
                             <span class="px-4 py-1.5 bg-white/95 backdrop-blur-md rounded-full text-[10px] font-black uppercase tracking-[0.15em] text-primary shadow-xl">
                                 <?= $isWp ? 'WordPress' : 'Blogger' ?>
                             </span>
                        </div>
                    </div>

                    <div class="p-6">
                        <div class="mb-4 text-left">
                            <h4 class="text-xl font-bold text-primary leading-tight group-hover:text-secondary transition-colors"><?= bloge_escape($package['name'] ?? '') ?></h4>
                            <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed"><?= bloge_escape($package['summary'] ?? '') ?></p>
                        </div>
                        
                        <div class="flex items-center justify-between pt-2">
                            <div class="text-left">
                                <span class="text-2xl font-black text-primary tracking-tighter">$<?= bloge_escape(ltrim((string)($package['price'] ?? '0'), '$')) ?></span>
                            </div>
                             <div class="flex items-center gap-1 text-amber-400">
                                <?php 
                                $ratingVal = (float)($package['rating'] ?? 5.0);
                                for($i=1; $i<=5; $i++): 
                                    $isFilled = $i <= round($ratingVal);
                                ?>
                                    <?= bloge_icon('star', 'w-4 h-4 ' . ($isFilled ? 'fill-current' : 'text-slate-200')) ?>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div id="no-results" class="hidden py-20 text-center">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300">
                    <?= bloge_icon('search', 'w-10 h-10') ?>
                </div>
                <p class="text-slate-500 font-bold">No API packages found matching your filter.</p>
            </div>
        </div>
    </section>

    <!-- API Section -->
    <section id="api" class="py-24 dark-glow-bg">
        <div class="dark-glow-blob" style="background: radial-gradient(circle at center, rgba(99, 44, 229, 0.12) 0%, rgba(99, 44, 229, 0) 60%);"></div>
        
        <div class="max-w-7xl mx-auto px-6 relative z-10">
            <div class="text-center max-w-2xl mx-auto mb-16 reveal">
                <h2 class="text-sm font-black text-accent uppercase tracking-[0.2em] mb-4">Core API Solutions</h2>
                <h3 class="text-4xl font-black text-white mb-6">Real-Time Match Data</h3>
                <p class="text-slate-400 font-medium">Integrate our high-speed sports stats and live match analytics directly into your mobile app or sports site with millisecond precision.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <?php foreach($apiCatalog as $index => $plan): ?>
                <?php 
                    $isFeatured = !empty($plan['is_featured']);
                    $theme = $plan['theme'] ?? 'pro';
                    $isPro = $theme === 'pro';
                    $isPremium = $theme === 'premium';
                    $delayClass = "reveal-delay-" . (($index + 1) * 100);
                ?>
                <div class="relative group h-full reveal-scale <?= $delayClass ?>">
                    <?php if($isFeatured): ?>
                        <div class="absolute -top-4 left-1/2 -translate-x-1/2 px-4 py-1 bg-accent text-white text-[10px] font-black uppercase tracking-[0.2em] rounded-full shadow-lg z-20">Most Popular</div>
                    <?php endif; ?>
                    
                    <div class="h-full bg-white/5 backdrop-blur-md rounded-[2.5rem] p-10 border transition-all duration-500 hover:-translate-y-2 <?= $isFeatured ? 'border-accent shadow-2xl shadow-accent/20' : 'border-white/10' ?> flex flex-col">
                        <div class="mb-8">
                            <span class="px-4 py-1.5 <?= $isPremium ? 'bg-primary text-white' : ($isFeatured ? 'bg-accent/20 text-accent' : 'bg-white/5 text-slate-400') ?> rounded-full text-[10px] font-black uppercase tracking-widest mb-6 inline-block">
                                <?= bloge_escape($plan['badge_text'] ?: $plan['name']) ?>
                            </span>
                            <h4 class="text-2xl font-black text-white mb-2"><?= bloge_escape($plan['name']) ?></h4>
                            <div class="flex items-end gap-1">
                                <span class="text-4xl font-black text-white">$<?= bloge_escape($plan['price']) ?></span>
                                <span class="text-slate-500 font-bold mb-1">/<?= bloge_escape($plan['billing_note']) ?></span>
                            </div>
                        </div>

                        <p class="text-sm text-slate-400 font-medium mb-8 leading-relaxed">
                            <?= bloge_escape($plan['description']) ?>
                        </p>

                        <ul class="space-y-4 mb-10 flex-1">
                            <?php foreach($plan['included_features'] as $feature): ?>
                            <li class="flex items-start gap-3">
                                <div class="w-5 h-5 rounded-full bg-emerald-500/10 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                                    <?= bloge_icon('check-circle', 'w-3 h-3') ?>
                                </div>
                                <span class="text-sm font-bold text-slate-300"><?= bloge_escape($feature) ?></span>
                            </li>
                            <?php endforeach; ?>
                            
                            <?php foreach($plan['excluded_features'] as $feature): ?>
                            <li class="flex items-start gap-3 opacity-20">
                                <div class="w-5 h-5 rounded-full bg-white/5 text-slate-500 flex items-center justify-center shrink-0 mt-0.5">
                                    <?= bloge_icon('close-circle', 'w-3 h-3') ?>
                                </div>
                                <span class="text-sm font-medium text-slate-500"><?= bloge_escape($feature) ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>

                        <?php 
                        $hasPlan = bloge_user_has_api_package($user, $plan['slug']);
                        $btnClass = $isFeatured ? 'bg-accent text-white hover:bg-opacity-90' : 'bg-slate-900 text-white hover:bg-primary';
                        ?>
                        <a href="<?= $hasPlan ? bloge_url('dashboard.php#api-activity') : bloge_api_package_action_url($plan) ?>" 
                           <?= $hasPlan ? '' : 'data-plan-slug="' . bloge_escape($plan['slug']) . '"' ?>
                           class="w-full py-4 rounded-2xl font-black text-sm text-center transition-all flex justify-center items-center gap-2 <?= $btnClass ?>">
                            <?php if ($hasPlan): ?>
                                <?= bloge_icon('magic-stick', 'w-5 h-5') ?>
                                Customize
                            <?php else: ?>
                                <?= bloge_escape($plan['cta_text'] ?: 'Get Started') ?>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>


    <!-- FAQ Section -->
    <section class="py-24 bg-surface">
        <div class="max-w-4xl mx-auto px-6">
            <div class="text-center mb-16 reveal">
                <h2 class="text-sm font-black text-primary uppercase tracking-[0.2em] mb-4">FAQ</h2>
                <h3 class="text-4xl font-black text-slate-900">Common Questions</h3>
            </div>

            <div class="space-y-4">
                <div class="bg-white rounded-3xl border border-slate-100 overflow-hidden shadow-sm">
                    <button class="faq-toggle w-full px-8 py-6 flex items-center justify-between group transition-all">
                        <span class="text-lg font-bold text-slate-800 group-hover:text-primary transition-colors">How do I get my API keys?</span>
                        <div class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center text-slate-400 group-hover:bg-primary group-hover:text-white transition-all">
                            <?= bloge_icon('plus', 'w-4 h-4') ?>
                        </div>
                    </button>
                    <div class="faq-content hidden px-8 pb-8 text-slate-500 font-medium">
                        Once you select an API plan, go to your Workspace > API Activity. You'll see all your active plans and can manage your synchronized API keys for your domain directly from your dashboard.
                    </div>
                </div>
                <div class="bg-white rounded-3xl border border-slate-100 overflow-hidden shadow-sm">
                    <button class="faq-toggle w-full px-8 py-6 flex items-center justify-between group transition-all">
                        <span class="text-lg font-bold text-slate-800 group-hover:text-primary transition-colors">Are the endpoints highly responsive?</span>
                        <div class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center text-slate-400 group-hover:bg-primary group-hover:text-white transition-all">
                            <?= bloge_icon('plus', 'w-4 h-4') ?>
                        </div>
                    </button>
                    <div class="faq-content hidden px-8 pb-8 text-slate-500 font-medium">
                        Absolutely. Every endpoint in our API catalog is load-balanced and designed to handle massive traffic spikes during high-intensity live matches.
                    </div>
                </div>
                <div class="bg-white rounded-3xl border border-slate-100 overflow-hidden shadow-sm">
                    <button class="faq-toggle w-full px-8 py-6 flex items-center justify-between group transition-all">
                        <span class="text-lg font-bold text-slate-800 group-hover:text-primary transition-colors">Can I use one API plan on multiple apps?</span>
                        <div class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center text-slate-400 group-hover:bg-primary group-hover:text-white transition-all">
                            <?= bloge_icon('plus', 'w-4 h-4') ?>
                        </div>
                    </button>
                    <div class="faq-content hidden px-8 pb-8 text-slate-500 font-medium">
                        Standard licenses are bound to single domains or apps based on request volume. For multiple high-traffic apps, we recommend our enterprise level or contacting support for expanded limits.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Final CTA -->
    <section class="py-32 dark-glow-bg">
        <div class="dark-glow-blob" style="width: 150%; height: 150%; background: radial-gradient(circle at center, rgba(110, 32, 255, 0.2) 0%, rgba(110, 32, 255, 0) 70%);"></div>
        
        <div class="max-w-4xl mx-auto px-6 relative z-10 text-center reveal">
            <h2 class="text-4xl md:text-6xl font-black text-white mb-8 leading-[1.1]">Ready to Build Something <br>Great Together?</h2>
            <p class="text-xl text-slate-400 font-medium mb-12">Start your journey today and join thousands of satisfied developers.</p>
            
            <div class="flex flex-col sm:flex-row items-center justify-center gap-6 reveal reveal-delay-100">
                <a href="register.php" class="w-full sm:w-auto px-10 py-5 bg-white text-primary rounded-2xl font-black text-lg hover:-translate-y-1 transition-all shadow-xl shadow-white/5">Start Your Developer Trial</a>
                <a href="#marketplace" class="w-full sm:w-auto px-10 py-5 bg-transparent border-2 border-white/20 text-white rounded-2xl font-black text-lg hover:border-white/40 transition-all">View All Endpoints</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Checkout Invoice Modal -->
    <div id="checkout-modal" class="fixed inset-0 z-[110] bg-black/60 backdrop-blur-sm hidden flex-col items-center justify-center transition-all duration-500">
        <div class="modal-content w-full max-w-lg bg-white rounded-3xl overflow-hidden shadow-2xl transform translate-y-10 opacity-0 transition-all duration-500 scale-100 flex flex-col h-[99vh]">
            <!-- Brand Header (Fixed) -->
            <div class="bg-primary p-6 text-white flex justify-between items-center shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center">
                        <?= bloge_icon('cart', 'w-6 h-6') ?>
                    </div>
                    <div>
                        <h3 class="font-bold text-lg leading-none">Complete Subscription</h3>
                        <p class="text-white/60 text-xs mt-1">Encrypted & Professional checkout</p>
                    </div>
                </div>
                <button id="close-checkout-btn" class="w-10 h-10 bg-white/10 hover:bg-white/20 rounded-full flex items-center justify-center transition-all">
                    <?= bloge_icon('cancel-close', 'w-5 h-5') ?>
                </button>
            </div>

            <div class="p-8 space-y-8 overflow-y-auto custom-scrollbar flex-1">
                <!-- Order Summary -->
                <div class="space-y-6">
                    <h4 class="text-slate-400 uppercase tracking-widest text-[10px] font-bold">Plan Details</h4>
                    <div class="flex items-start gap-4 p-4 bg-slate-50 rounded-2xl border border-slate-100">
                        <div class="w-16 h-16 bg-primary/10 rounded-xl flex items-center justify-center text-primary shrink-0">
                            <?= bloge_icon('key', 'w-8 h-8') ?>
                        </div>
                        <div class="flex-1">
                            <div id="modal-plan-name" class="text-primary font-bold leading-tight">Elite API Plan</div>
                            <div class="text-slate-500 text-xs mt-1">Pro Sports Data Access</div>
                            <div class="mt-2 text-primary font-black text-lg" id="modal-plan-price">$0</div>
                        </div>
                    </div>
                </div>

                <!-- Billing Details -->
                <div class="space-y-3 pt-4 border-t border-slate-100">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Subscription Fee</span>
                        <span class="text-primary font-semibold" id="modal-plan-price-summary">$0</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Processing & Setup</span>
                        <span class="text-emerald-500 font-bold">FREE</span>
                    </div>
                    <div class="pt-3 border-t-2 border-dashed border-slate-100 flex justify-between items-center">
                        <span class="text-primary font-bold">Total Due</span>
                        <span class="text-primary font-black text-2xl" id="modal-plan-total">$0</span>
                    </div>
                </div>

                <!-- Payment Status -->
                <div id="payment-status" class="hidden"></div>

                <!-- PayPal Container (Paid) -->
                <div id="paypal-buttons-wrapper" class="pt-2">
                    <div id="paypal-button-container"></div>
                    <p class="text-center text-[10px] text-slate-400 mt-4 leading-relaxed">
                        Subscription renews according to plan selected. Manage anytime in your dashboard.
                    </p>
                </div>

                <!-- Free Plan Activation (Free) -->
                <div id="free-activation-wrapper" class="pt-2 hidden">
                    <button id="activate-free-btn" class="w-full py-5 bg-primary text-white rounded-2xl font-black text-lg hover:bg-primary/90 transition-all flex justify-center items-center gap-3 shadow-xl shadow-primary/10">
                        <?= bloge_icon('check', 'w-6 h-6') ?>
                        Activate Now
                    </button>
                    <p class="text-center text-[10px] text-slate-400 mt-4 leading-relaxed">
                        Start your journey with our free tier. No credit card required.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
    </style>

    <!-- Scripts -->
    <script src="assets/js/animations.js"></script>
    <script src="assets/js/index.js?v=<?= time() ?>"></script>
    <script src="https://www.paypal.com/sdk/js?client-id=<?= bloge_paypal_setting('client_id') ?>&currency=USD"></script>
    <script>
    (function() {
        const checkoutModal = document.getElementById('checkout-modal');
        const modalContent = checkoutModal.querySelector('.modal-content');
        const closeBtn = document.getElementById('close-checkout-btn');
        const planNameEl = document.getElementById('modal-plan-name');
        const planPriceEl = document.getElementById('modal-plan-price');
        const planPriceSummaryEl = document.getElementById('modal-plan-price-summary');
        const planTotalEl = document.getElementById('modal-plan-total');
        const statusEl = document.getElementById('payment-status');
        const paypalContainer = document.getElementById('paypal-button-container');
        const paypalWrapper = document.getElementById('paypal-buttons-wrapper');
        const freeWrapper = document.getElementById('free-activation-wrapper');
        const freeBtn = document.getElementById('activate-free-btn');

        let currentPlan = null;

        function openModal(plan) {
            currentPlan = plan;
            planNameEl.textContent = plan.name;
            planPriceEl.textContent = '$' + plan.price;
            planPriceSummaryEl.textContent = '$' + plan.price;
            planTotalEl.textContent = '$' + plan.price;
            
            checkoutModal.classList.remove('hidden');
            checkoutModal.classList.add('flex');
            
            statusEl.classList.add('hidden');
            statusEl.innerHTML = '';

            const isFree = parseFloat(plan.price) === 0;
            if (isFree) {
                paypalWrapper.classList.add('hidden');
                freeWrapper.classList.remove('hidden');
            } else {
                paypalWrapper.classList.remove('hidden');
                freeWrapper.classList.add('hidden');
                paypalContainer.innerHTML = '';
                renderPaypalButtons();
            }

            setTimeout(() => {
                modalContent.classList.remove('translate-y-10', 'opacity-0');
            }, 10);
        }

        function handleCaptureSuccess(details) {
            if (details.success) {
                const successMessage = details.message && String(details.message).trim()
                    ? String(details.message).trim()
                    : 'Plan Activated! Redirecting...';
                statusEl.innerHTML = '<div class="p-4 bg-emerald-50 text-emerald-700 rounded-xl text-center font-bold">' + successMessage + '</div>';
                setTimeout(() => {
                    window.location.href = 'dashboard.php#api-activity';
                }, 1500);
            } else {
                statusEl.innerHTML = '<div class="p-4 bg-red-50 text-red-700 rounded-xl text-center font-bold">Error: ' + details.error + '</div>';
                freeBtn.disabled = false;
                freeBtn.classList.remove('opacity-50');
            }
        }

        freeBtn.addEventListener('click', () => {
            freeBtn.disabled = true;
            freeBtn.classList.add('opacity-50');
            statusEl.classList.remove('hidden');
            statusEl.innerHTML = '<div class="p-4 bg-blue-50 text-blue-700 rounded-xl text-center font-bold animate-pulse">Activating free plan...</div>';

            fetch('api/capture-paypal-order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    orderID: '',
                    packageSlug: currentPlan.slug,
                    packageType: 'api'
                })
            }).then(res => res.json())
            .then(handleCaptureSuccess)
            .catch(err => {
                statusEl.innerHTML = '<div class="p-4 bg-red-50 text-red-700 rounded-xl text-center font-bold">Network error. Please try again.</div>';
                freeBtn.disabled = false;
                freeBtn.classList.remove('opacity-50');
            });
        });

        function closeModal() {
            modalContent.classList.add('translate-y-10', 'opacity-0');
            setTimeout(() => {
                checkoutModal.classList.add('hidden');
                checkoutModal.classList.remove('flex');
            }, 500);
        }

        closeBtn.addEventListener('click', closeModal);
        checkoutModal.addEventListener('click', (e) => {
            if (e.target === checkoutModal) closeModal();
        });

        // Handle the "Get Started" buttons directly
        document.querySelectorAll('[data-plan-slug]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                <?php if (bloge_is_logged_in()): ?>
                    const planSlug = btn.getAttribute('data-plan-slug');
                    if (planSlug) {
                        e.preventDefault();
                        const planData = <?= json_encode($apiCatalog) ?>;
                        const plan = planData.find(p => p.slug === planSlug);
                        if (plan) openModal(plan);
                    }
                <?php else: ?>
                    e.preventDefault();
                    window.location.href = 'login.php?redirect=' + encodeURIComponent('index.php#api');
                <?php endif; ?>
            });
        });

        function renderPaypalButtons() {
            paypal.Buttons({
                createOrder: function(data, actions) {
                    return actions.order.create({
                        purchase_units: [{
                            amount: {
                                value: currentPlan.price
                            },
                            description: currentPlan.name + ' Subscription'
                        }]
                    });
                },
                onApprove: function(data, actions) {
                    statusEl.classList.remove('hidden');
                    statusEl.innerHTML = '<div class="p-4 bg-blue-50 text-blue-700 rounded-xl text-center font-bold animate-pulse">Processing payment...</div>';
                    
                    return fetch('api/capture-paypal-order.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            orderID: data.orderID,
                            packageSlug: currentPlan.slug,
                            packageType: 'api'
                        })
                    }).then(res => res.json())
                    .then(handleCaptureSuccess);
                },
                onError: function(err) {
                    statusEl.classList.remove('hidden');
                    statusEl.innerHTML = '<div class="p-4 bg-red-50 text-red-700 rounded-xl text-center font-bold">An error occurred with PayPal.</div>';
                }
            }).render('#paypal-button-container');
        }
    })();
    </script>
</body>
</html>
