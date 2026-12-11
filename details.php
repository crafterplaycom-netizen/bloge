<?php
require_once 'includes/config.php';

$slug = $_GET['slug'] ?? '';
$package = bloge_find_package_by_slug($slug);

if (!$package) {
    header('Location: index.php');
    exit;
}

$user = bloge_current_user();
$whatsappLink = bloge_build_whatsapp_purchase_link($package, $user);

// Dynamic meta tags
$pageTitle = $package['name'] . " - Premium API Endpoints";
$pageDesc = $package['summary'];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | <?= SITE_NAME ?></title>
    <?php bloge_render_favicons(); ?>
    <?php bloge_render_site_head_code(); ?>
    <meta name="description" content="<?= $pageDesc ?>">
    <meta name="keywords" content="<?= $pageTitle ?>, football API, sports data, live scores, CRAFTER PLAY">
    <meta property="og:title" content="<?= $pageTitle ?> | <?= SITE_NAME ?>">
    <meta property="og:description" content="<?= $pageDesc ?>">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $pageTitle ?> | <?= SITE_NAME ?>">
    <meta name="twitter:description" content="<?= $pageDesc ?>">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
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
    <link rel="stylesheet" href="assets/css/animations.css">
    <script src="https://www.paypal.com/sdk/js?client-id=<?= bloge_paypal_setting('client_id') ?>&currency=USD"></script>
    <style>
        .gradient-text {
            background: linear-gradient(135deg, #000666 0%, #632ce5 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Custom Thin Scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-theme {
            background: #000666;
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="bg-surface font-sans text-slate-900 overflow-x-hidden">

<?php require_once 'includes/header.php'; ?>

<main class="pt-32 pb-20 px-6 md:px-12 lg:px-24 max-w-7xl mx-auto">
    <!-- Main Layout Grid -->
    <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        
        <!-- Left Column: Title + Image + Content -->
        <div class="md:col-span-8 space-y-6">
            <!-- Breadcrumb + Title -->
            <div class="space-y-3">
                <div class="flex items-center gap-2 text-slate-500 font-bold text-xs uppercase tracking-[0.2em] reveal">
                    <span><?= bloge_i18n_get('Endpoints') ?></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                    <span><?= bloge_package_is_blogger($package) ? bloge_i18n_get('Blogger') : bloge_i18n_get('WordPress') ?></span>
                </div>
                
                <div class="flex flex-wrap items-center justify-between gap-4 reveal reveal-delay-100">
                    <h1 class="text-3xl md:text-5xl font-extrabold text-primary tracking-tight leading-none">
                        <?= $package['name'] ?>
                    </h1>
                    <span class="text-xl font-bold text-secondary bg-secondary/10 px-3 py-1 rounded-lg">
                        $<?= ltrim((string)($package['price']), '$') ?>
                    </span>
                </div>

            </div>

            <!-- Main Hero Image -->
            <div class="group relative aspect-[16/9] rounded-2xl overflow-hidden bg-white shadow-xl ring-1 ring-slate-100 reveal-scale reveal-delay-200 cursor-zoom-in">
                <img src="<?= $package['image_path'] ?>" id="main-featured-image" alt="<?= $package['name'] ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                
                <!-- Navigation Arrows -->
                <div class="absolute inset-0 flex items-center justify-between px-4 opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none">
                    <button id="prev-gallery-image" class="w-12 h-12 rounded-full bg-white/90 backdrop-blur-md shadow-lg flex items-center justify-center text-primary hover:bg-primary hover:text-white transition-all active:scale-90 pointer-events-auto">
                        <?= bloge_icon('left-2', 'w-6 h-6') ?>
                    </button>
                    <button id="next-gallery-image" class="w-12 h-12 rounded-full bg-white/90 backdrop-blur-md shadow-lg flex items-center justify-center text-primary hover:bg-primary hover:text-white transition-all active:scale-90 pointer-events-auto">
                        <?= bloge_icon('right-2', 'w-6 h-6') ?>
                    </button>
                </div>

                <div class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent pointer-events-none"></div>
            </div>

            <!-- Thumbnail Grid (Dynamic) -->
            <?php 
                $gallery = $package['gallery_images'] ?? [];
                $totalGallery = count($gallery);
                $displayLimit = 3;
                $remaining = $totalGallery - $displayLimit;
            ?>
            <div class="grid grid-cols-4 gap-4 reveal reveal-delay-300">
                <div class="aspect-square rounded-xl overflow-hidden border-2 border-primary cursor-pointer" data-gallery-thumb>
                    <img src="<?= $package['image_path'] ?>" class="w-full h-full object-cover">
                </div>
                <?php foreach (array_slice($gallery, 0, $displayLimit) as $index => $galleryImg): ?>
                    <?php $isLast = ($index === $displayLimit - 1 && $remaining > 0); ?>
                    <div class="aspect-square rounded-xl overflow-hidden border border-slate-200 cursor-pointer hover:border-primary transition-colors relative" data-gallery-thumb>
                        <img src="<?= bloge_escape($galleryImg) ?>" class="w-full h-full object-cover <?= $isLast ? 'opacity-30 blur-[2px]' : '' ?>">
                        <?php if ($isLast): ?>
                            <div class="absolute inset-0 flex items-center justify-center text-primary font-black text-xl shadow-inner">+<?= $remaining ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                
                <?php if ($totalGallery === 0): ?>
                    <div class="aspect-square rounded-xl overflow-hidden border border-slate-200 cursor-pointer bg-slate-50 flex items-center justify-center opacity-30">
                        <?= bloge_icon('image', 'w-8 h-8 text-slate-300') ?>
                    </div>
                    <div class="aspect-square rounded-xl overflow-hidden border border-slate-200 cursor-pointer bg-slate-50 flex items-center justify-center opacity-30">
                        <?= bloge_icon('image', 'w-8 h-8 text-slate-300') ?>
                    </div>
                    <div class="aspect-square rounded-xl overflow-hidden border border-slate-200 cursor-pointer bg-slate-50 flex items-center justify-center opacity-30">
                        <?= bloge_icon('image', 'w-8 h-8 text-slate-300') ?>
                    </div>
                <?php elseif ($totalGallery === 1): ?>
                    <div class="aspect-square rounded-xl overflow-hidden border border-slate-200 cursor-pointer bg-slate-50 flex items-center justify-center opacity-30">
                        <?= bloge_icon('image', 'w-8 h-8 text-slate-300') ?>
                    </div>
                    <div class="aspect-square rounded-xl overflow-hidden border border-slate-200 cursor-pointer bg-slate-50 flex items-center justify-center opacity-30">
                        <?= bloge_icon('image', 'w-8 h-8 text-slate-300') ?>
                    </div>
                <?php elseif ($totalGallery === 2): ?>
                    <div class="aspect-square rounded-xl overflow-hidden border border-slate-200 cursor-pointer bg-slate-50 flex items-center justify-center opacity-30">
                        <?= bloge_icon('image', 'w-8 h-8 text-slate-300') ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Detailed Description Section -->
            <div class="space-y-8 reveal">
                <div class="border-b border-slate-200 pb-6">
                    <h2 class="text-3xl font-bold text-primary"><?= bloge_i18n_get('Engineered for Precision') ?></h2>
                </div>

                <!-- Short Summary -->
                <p class="text-lg text-slate-600 leading-relaxed italic">
                    <?= $package['summary'] ?>
                </p>

                
                <div class="prose prose-slate max-w-none text-slate-600 leading-relaxed space-y-6">
                    <div class="grid md:grid-cols-2 gap-8 pt-4">
                        <div class="space-y-4">
                            <h4 class="font-bold text-primary flex items-center gap-2">
                                <div class="text-secondary"><?= bloge_icon('check-circle', 'w-5 h-5') ?></div>
                                <?= bloge_i18n_get('Performance Metrics') ?>
                            </h4>
                            <p class="text-sm"><?= bloge_i18n_get('Real-time validation against high-speed standards with granular reporting and automated optimization.') ?></p>
                        </div>
                        <div class="space-y-4">
                            <h4 class="font-bold text-primary flex items-center gap-2">
                                <div class="text-secondary"><?= bloge_icon('bolt', 'w-5 h-5') ?></div>
                                <?= bloge_i18n_get('Ultra-Fast Loading') ?>
                            </h4>
                            <p class="text-sm"><?= bloge_i18n_get('Pre-optimized for XSLT 3.0 transformations, allowing seamless data conversion between modern formats.') ?></p>
                        </div>
                        <div class="space-y-4">
                            <h4 class="font-bold text-primary flex items-center gap-2">
                                <div class="text-secondary"><?= bloge_icon('code', 'w-5 h-5') ?></div>
                                <?= bloge_i18n_get('Custom Widgets') ?>
                            </h4>
                            <p class="text-sm"><?= bloge_i18n_get('Advanced widget management to prevent element collisions in massive multi-source data environments.') ?></p>
                        </div>
                        <div class="space-y-4">
                            <h4 class="font-bold text-primary flex items-center gap-2">
                                <div class="text-secondary"><?= bloge_icon('chart-line', 'w-5 h-5') ?></div>
                                <?= bloge_i18n_get('SEO Insights') ?>
                            </h4>
                            <p class="text-sm"><?= bloge_i18n_get('Includes built-in instrumentation for monitoring indexing and ranking across search engines.') ?></p>
                        </div>
                    </div>
                </div>
            </div>


        </div>

        <!-- Right Column: Meta (Sticky) -->
        <div class="md:col-span-4 sticky top-32 space-y-8 reveal-scale reveal-delay-100">
            <div class="bg-white p-8 rounded-2xl space-y-6 border border-slate-100 shadow-xl shadow-slate-200/50">
                <h3 class="font-bold text-xl text-primary"><?= bloge_i18n_get('Plan Details') ?></h3>
                
                <div class="space-y-4">
                    <div class="flex justify-between items-center py-3 border-b border-slate-100">
                        <span class="text-slate-500 text-sm"><?= bloge_i18n_get('Category') ?></span>
                        <span class="text-primary font-semibold"><?= bloge_i18n_get($package['category']) ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3 border-b border-slate-100">
                        <span class="text-slate-500 text-sm"><?= bloge_i18n_get('Last Update') ?></span>
                        <span class="text-primary font-semibold"><?= bloge_i18n_get($package['updated']) ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3 border-b border-slate-100">
                        <span class="text-slate-500 text-sm"><?= bloge_i18n_get('Complexity') ?></span>
                        <div class="flex gap-1">
                            <span class="w-4 h-1 bg-secondary rounded-full"></span>
                            <span class="w-4 h-1 bg-secondary rounded-full"></span>
                            <span class="w-4 h-1 bg-secondary rounded-full"></span>
                            <span class="w-4 h-1 bg-slate-200 rounded-full"></span>
                        </div>
                    </div>
                    <div class="flex justify-between items-center py-3">
                        <span class="text-slate-500 text-sm"><?= bloge_i18n_get('License') ?></span>
                        <span class="text-primary font-semibold"><?= bloge_i18n_get('Commercial Pro') ?></span>
                    </div>
                </div>

                <div class="pt-4 space-y-3">
                    <?php if (bloge_user_has_package($user, $package['slug'])): ?>
                        <a href="<?= bloge_package_is_blogger($package) ? 'Customize.php?slug=' . urlencode($package['slug']) : 'dashboard.php' ?>" class="w-full py-4 bg-primary text-white rounded-xl font-bold hover:bg-primary/90 transition-all active:scale-[0.98] flex justify-center items-center gap-3 border-2 border-primary">
                            <?= bloge_icon('magic-stick', 'w-5 h-5') ?>
                            <?= bloge_i18n_get('Configure Plan') ?>
                        </a>
                    <?php else: ?>
                        <button id="open-checkout-btn" class="w-full py-4 bg-primary text-white rounded-xl font-bold hover:bg-primary/90 transition-all active:scale-[0.98] flex justify-center items-center gap-2 border-2 border-primary">
                            <?= bloge_icon('cart', 'w-5 h-5') ?>
                            <?= bloge_i18n_get('Buy Now') ?>
                        </button>
                    <?php endif; ?>

                    <a href="<?= bloge_get_preview_url($package) ?>" target="_blank" class="w-full py-4 bg-white border-2 border-primary text-primary rounded-xl font-bold hover:bg-primary/5 transition-all active:scale-[0.98] flex justify-center items-center gap-2">
                        <?= bloge_icon('eye', 'w-5 h-5') ?>
                        <?= bloge_i18n_get('Preview') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

</main>

<!-- Lightbox Modal -->
<div id="lightbox-modal" class="fixed inset-0 z-[100] bg-black/95 backdrop-blur-sm hidden flex-col items-center justify-center p-4 md:p-10 transition-all duration-300">
    <!-- Close Button -->
    <button id="close-lightbox" class="absolute top-6 right-6 w-12 h-12 bg-white/10 hover:bg-white/20 text-white rounded-full flex items-center justify-center transition-all">
        <?= bloge_icon('cancel-close', 'w-6 h-6') ?>
    </button>
    
    <!-- Navigation (Optional but professional) -->
    <button id="lightbox-prev" class="absolute left-4 md:left-10 w-14 h-14 bg-white/5 hover:bg-white/10 text-white rounded-full flex items-center justify-center transition-all">
        <?= bloge_icon('left-2', 'w-8 h-8') ?>
    </button>
    <button id="lightbox-next" class="absolute right-4 md:right-10 w-14 h-14 bg-white/5 hover:bg-white/10 text-white rounded-full flex items-center justify-center transition-all">
        <?= bloge_icon('right-2', 'w-8 h-8') ?>
    </button>

    <!-- Main Image Container -->
    <div class="max-w-5xl w-full h-full flex items-center justify-center">
        <img id="lightbox-image" src="" alt="View Full Image" class="max-w-full max-h-full object-contain rounded-lg shadow-2xl scale-95 transition-transform duration-300">
    </div>
</div>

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
                    <h3 class="font-bold text-lg leading-none">Secure Checkout</h3>
                    <p class="text-white/60 text-xs mt-1">Transaction is encrypted & secure</p>
                </div>
            </div>
            <button id="close-checkout-btn" class="w-10 h-10 bg-white/10 hover:bg-white/20 rounded-full flex items-center justify-center transition-all">
                <?= bloge_icon('cancel-close', 'w-5 h-5') ?>
            </button>
        </div>

        <div class="p-10 space-y-10 overflow-y-auto custom-scrollbar flex-1">
            <!-- Order Summary -->
            <div class="space-y-6">
                <h4 class="text-slate-400 uppercase tracking-widest text-[10px] font-bold">Order Summary</h4>
                <div class="flex items-start gap-4 p-4 bg-slate-50 rounded-2xl border border-slate-100">
                    <img src="<?= $package['image_path'] ?>" class="w-20 h-20 object-cover rounded-xl shadow-sm">
                    <div class="flex-1">
                        <div class="text-primary font-bold leading-tight"><?= $package['name'] ?></div>
                        <div class="text-slate-500 text-xs mt-1"><?= $package['category'] ?> API Plan</div>
                        <div class="mt-2 text-primary font-black text-lg"><?= $package['price'] ?></div>
                    </div>
                </div>
            </div>

            <!-- Billing Details -->
            <div class="space-y-3 pt-4 border-t border-slate-100">
                <div class="flex justify-between text-sm">
                    <span class="text-slate-500">Subtotal</span>
                    <span class="text-primary font-semibold"><?= $package['price'] ?></span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-slate-500">Processing Fee</span>
                    <span class="text-emerald-500 font-bold">FREE</span>
                </div>
                <div class="pt-3 border-t-2 border-dashed border-slate-100 flex justify-between items-center">
                    <span class="text-primary font-bold">Total Amount</span>
                    <span class="text-primary font-black text-2xl"><?= $package['price'] ?></span>
                </div>
            </div>

            <!-- Payment Status (Hidden initially) -->
            <div id="payment-status" class="hidden"></div>

            <!-- PayPal Container -->
            <div class="pt-2">
                <div id="paypal-button-container"></div>
                <p class="text-center text-[10px] text-slate-400 mt-4 leading-relaxed">
                    By completing your purchase, you agree to our <a href="#" class="underline">Terms of Service</a> and <a href="#" class="underline">Refund Policy</a>.
                </p>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/animations.js"></script>
<script>
(function() {
    const allImages = [
        "<?= $package['image_path'] ?>",
        <?php foreach ($package['gallery_images'] as $img): ?>
        "<?= bloge_escape($img) ?>",
        <?php endforeach; ?>
    ];
    let currentIndex = 0;
    const mainImg = document.getElementById('main-featured-image');
    const thumbs = document.querySelectorAll('[data-gallery-thumb]');
    const modal = document.getElementById('lightbox-modal');
    const modalImg = document.getElementById('lightbox-image');

    function updateGallery(index) {
        currentIndex = (index + allImages.length) % allImages.length;
        mainImg.src = allImages[currentIndex];
        modalImg.src = allImages[currentIndex];
        
        // Update thumbnail borders
        thumbs.forEach((t, i) => {
            if (i === currentIndex) {
                t.classList.remove('border', 'border-slate-200');
                t.classList.add('border-2', 'border-primary');
            } else {
                t.classList.remove('border-2', 'border-primary');
                t.classList.add('border', 'border-slate-200');
            }
        });
    }

    // Open Lightbox
    mainImg.addEventListener('click', () => {
        modalImg.src = mainImg.src;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => modalImg.classList.remove('scale-95'), 10);
    });

    // Close Lightbox
    function closeLightbox() {
        modalImg.classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 200);
    }

    document.getElementById('close-lightbox')?.addEventListener('click', closeLightbox);
    modal.addEventListener('click', (e) => {
        if (e.target === modal || e.target.parentElement === modal) closeLightbox();
    });

    // Thumbnails click
    thumbs.forEach((thumb, index) => {
        thumb.addEventListener('click', () => updateGallery(index));
    });

    // Arrow navigation
    const prevAction = (e) => { e.preventDefault(); e.stopPropagation(); updateGallery(currentIndex - 1); };
    const nextAction = (e) => { e.preventDefault(); e.stopPropagation(); updateGallery(currentIndex + 1); };

    document.getElementById('prev-gallery-image')?.addEventListener('click', prevAction);
    document.getElementById('next-gallery-image')?.addEventListener('click', nextAction);
    document.getElementById('lightbox-prev')?.addEventListener('click', prevAction);
    document.getElementById('lightbox-next')?.addEventListener('click', nextAction);

    // Keyboard support
    document.addEventListener('keydown', (e) => {
        if (modal.classList.contains('hidden')) return;
        if (e.key === 'ArrowLeft') updateGallery(currentIndex - 1);
        if (e.key === 'ArrowRight') updateGallery(currentIndex + 1);
        if (e.key === 'Escape') closeLightbox();
    });

    // PayPal Integration
    const checkoutModal = document.getElementById('checkout-modal');
    const openCheckoutBtn = document.getElementById('open-checkout-btn');
    const closeCheckoutBtn = document.getElementById('close-checkout-btn');

    if (openCheckoutBtn) {
        openCheckoutBtn.addEventListener('click', () => {
            <?php if (bloge_is_logged_in()): ?>
                checkoutModal.classList.remove('hidden');
                checkoutModal.classList.add('flex');
                setTimeout(() => checkoutModal.querySelector('.modal-content').classList.remove('translate-y-10', 'opacity-0'), 10);
            <?php else: ?>
                window.location.href = 'login.php?redirect=' + encodeURIComponent('details.php?slug=<?= $package['slug'] ?>');
            <?php endif; ?>
        });
    }

    const closeCheckout = () => {
        checkoutModal.querySelector('.modal-content').classList.add('translate-y-10', 'opacity-0');
        setTimeout(() => {
            checkoutModal.classList.add('hidden');
            checkoutModal.classList.remove('flex');
        }, 300);
    };

    closeCheckoutBtn?.addEventListener('click', closeCheckout);
    checkoutModal?.addEventListener('click', (e) => {
        if (e.target === checkoutModal) closeCheckout();
    });

    if (document.getElementById('paypal-button-container')) {
        paypal.Buttons({
            style: {
                layout: 'vertical',
                color: 'gold',
                shape: 'pill',
                label: 'paypal'
            },
            createOrder: function(data, actions) {
                return actions.order.create({
                    purchase_units: [{
                        amount: {
                            value: '<?= (float) filter_var($package['price'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?>',
                            currency_code: 'USD'
                        },
                        description: '<?= bloge_escape($package['name']) ?>'
                    }]
                });
            },
            onApprove: function(data, actions) {
                const statusEl = document.getElementById('payment-status');
                statusEl.classList.remove('hidden');
                statusEl.className = 'text-center text-sm font-medium py-3 px-4 rounded-xl bg-blue-50 text-blue-600 mb-6';
                statusEl.textContent = 'Verifying payment...';

                return fetch('api/capture-paypal-order.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        orderID: data.orderID,
                        packageSlug: '<?= $package['slug'] ?>'
                    })
                }).then(res => res.json()).then(result => {
                    if (result.success) {
                        const successMessage = result.message || 'Payment successful! Your order is complete.';
                        statusEl.className = 'text-center text-sm font-medium py-3 px-4 rounded-xl bg-emerald-50 text-emerald-600 mb-6';
                        statusEl.textContent = successMessage;
                        setTimeout(() => window.location.reload(), 2000);
                    } else {
                        statusEl.className = 'text-center text-sm font-medium py-3 px-4 rounded-xl bg-red-50 text-red-600 mb-6';
                        statusEl.textContent = 'Verification error: ' + (result.error || 'Unknown error');
                    }
                }).catch(err => {
                    statusEl.className = 'text-center text-sm font-medium py-3 px-4 rounded-xl bg-red-50 text-red-600 mb-6';
                    statusEl.textContent = 'Network error during verification.';
                });
            },
            onError: function(err) {
                const statusEl = document.getElementById('payment-status');
                statusEl.classList.remove('hidden');
                statusEl.className = 'text-center text-sm font-medium py-3 px-4 rounded-xl bg-red-50 text-red-600 mb-6';
                statusEl.textContent = 'PayPal connection error.';
            }
        }).render('#paypal-button-container');
    }
})();
</script>
<?php require_once 'includes/footer.php'; ?>
</body>
</html>
