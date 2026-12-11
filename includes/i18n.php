<?php
declare(strict_types=1);

const BLOGE_I18N_COOKIE_NAME = 'bloge_lang';
const BLOGE_I18N_DEFAULT_LOCALE = 'en';

function bloge_i18n_get(string $text, ?string $locale = null): string
{
    $locale = bloge_i18n_normalize_locale($locale ?? bloge_current_locale());
    $catalog = bloge_i18n_catalog($locale);

    $exact = $catalog['exact'] ?? [];
    if (isset($exact[$text])) {
        return (string) $exact[$text];
    }

    $patterns = $catalog['patterns'] ?? [];
    foreach ($patterns as $pattern) {
        $regex = $pattern['regex'] ?? '';
        $replacement = $pattern['replacement'] ?? '';
        if ($regex === '') continue;
        try {
            if (preg_match($regex, $text)) {
                return (string) preg_replace($regex, $replacement, $text);
            }
        } catch (Throwable $e) {}
    }

    return $text;
}

function bloge_i18n_supported_locales(): array
{
    return ['en', 'ar'];
}

function bloge_i18n_normalize_locale(?string $locale): string
{
    $normalized = strtolower(trim((string) $locale));

    if ($normalized === '') {
        return BLOGE_I18N_DEFAULT_LOCALE;
    }

    if (str_starts_with($normalized, 'ar')) {
        return 'ar';
    }

    return 'en';
}

function bloge_i18n_detect_locale_from_header(string $header): string
{
    if (trim($header) === '') {
        return BLOGE_I18N_DEFAULT_LOCALE;
    }

    $parts = explode(',', $header);
    foreach ($parts as $part) {
        $locale = bloge_i18n_normalize_locale(strtok(trim($part), ';'));
        if (in_array($locale, bloge_i18n_supported_locales(), true)) {
            return $locale;
        }
    }

    return BLOGE_I18N_DEFAULT_LOCALE;
}

function bloge_i18n_cookie_path(): string
{
    $path = rtrim((string) BASE_URL, '/');

    return $path !== '' ? $path : '/';
}

function bloge_i18n_persist_locale(string $locale): void
{
    if (headers_sent()) {
        return;
    }

    $normalized = bloge_i18n_normalize_locale($locale);

    setcookie(
        BLOGE_I18N_COOKIE_NAME,
        $normalized,
        [
            'expires' => time() + 31536000,
            'path' => bloge_i18n_cookie_path(),
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => false,
            'samesite' => 'Lax',
        ]
    );

    $_COOKIE[BLOGE_I18N_COOKIE_NAME] = $normalized;
}

function bloge_current_locale(): string
{
    static $locale = null;

    if ($locale !== null) {
        return $locale;
    }

    $requestedLocale = $_GET['lang'] ?? null;
    if ($requestedLocale !== null && trim((string) $requestedLocale) !== '') {
        $locale = bloge_i18n_normalize_locale((string) $requestedLocale);
        return $locale;
    }

    $cookieLocale = $_COOKIE[BLOGE_I18N_COOKIE_NAME] ?? null;
    if ($cookieLocale !== null && trim((string) $cookieLocale) !== '') {
        $locale = bloge_i18n_normalize_locale((string) $cookieLocale);
        return $locale;
    }

    $locale = bloge_i18n_detect_locale_from_header((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));

    return $locale;
}

function bloge_locale_direction(?string $locale = null): string
{
    return bloge_i18n_normalize_locale($locale ?? bloge_current_locale()) === 'ar' ? 'rtl' : 'ltr';
}

function bloge_i18n_language_file(string $locale): string
{
    return dirname(__DIR__) . '/lang/' . bloge_i18n_normalize_locale($locale) . '.php';
}

function bloge_i18n_catalog(string $locale): array
{
    static $catalogs = [];

    $normalized = bloge_i18n_normalize_locale($locale);
    if (isset($catalogs[$normalized])) {
        return $catalogs[$normalized];
    }

    $catalog = [];
    $path = bloge_i18n_language_file($normalized);
    if (is_file($path)) {
        $loaded = require $path;
        if (is_array($loaded)) {
            $catalog = $loaded;
        }
    }

    $catalogs[$normalized] = [
        'label' => (string) ($catalog['label'] ?? strtoupper($normalized)),
        'dir' => (string) ($catalog['dir'] ?? ($normalized === 'ar' ? 'rtl' : 'ltr')),
        'exact' => is_array($catalog['exact'] ?? null) ? $catalog['exact'] : [],
        'patterns' => is_array($catalog['patterns'] ?? null) ? $catalog['patterns'] : [],
        'lists' => is_array($catalog['lists'] ?? null) ? $catalog['lists'] : [],
    ];

    return $catalogs[$normalized];
}

function bloge_i18n_payload(): array
{
    $payload = [
        'currentLocale' => bloge_current_locale(),
        'defaultLocale' => BLOGE_I18N_DEFAULT_LOCALE,
        'cookieName' => BLOGE_I18N_COOKIE_NAME,
        'cookiePath' => bloge_i18n_cookie_path(),
        'supportedLocales' => bloge_i18n_supported_locales(),
        'locales' => [],
    ];

    foreach (bloge_i18n_supported_locales() as $locale) {
        $payload['locales'][$locale] = bloge_i18n_catalog($locale);
    }

    return $payload;
}

function bloge_i18n_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function bloge_i18n_script_url(): string
{
    $base = rtrim((string) BASE_URL, '/');
    $assetPath = '/assets/js/i18n.js';
    $filePath = dirname(__DIR__) . $assetPath;
    $version = is_file($filePath) ? (string) filemtime($filePath) : '1';

    return ($base === '' ? '' : $base) . $assetPath . '?v=' . $version;
}

function bloge_i18n_runtime_styles(): string
{
    return <<<'CSS'
<style id="bloge-i18n-runtime">
    html[data-locale="ar"] body {
        font-family: "Cairo", "Outfit", sans-serif;
    }

    html[data-locale="ar"] input:not([type="email"]):not([type="url"]):not([type="tel"]):not([type="number"]),
    html[data-locale="ar"] textarea,
    html[data-locale="ar"] select {
        text-align: right;
    }

    html[data-locale="ar"] input[type="email"],
    html[data-locale="ar"] input[type="url"],
    html[data-locale="ar"] input[type="tel"] {
        direction: ltr;
        text-align: left;
    }

    html[data-locale="ar"] #toast-capsule {
        right: auto !important;
        left: 1.5rem !important;
    }

    .bloge-language-switcher-shell {
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
    }

    .bloge-language-switcher-shell--mobile {
        display: flex;
        width: 100%;
        margin-top: 0.5rem;
    }

    .bloge-language-switcher-control {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        min-width: 120px;
        height: 42px;
        padding-inline: 0.85rem;
        border: 1px solid rgba(148, 163, 184, 0.15);
        border-radius: 0.75rem;
        background: transparent;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .bloge-language-switcher-control:hover {
        background: rgba(148, 163, 184, 0.05);
        border-color: rgba(148, 163, 184, 0.3);
    }

    .bloge-language-switcher-shell--mobile .bloge-language-switcher-control {
        width: 100%;
        height: 48px;
        background: white;
        border-color: rgba(148, 163, 184, 0.1);
    }

    .bloge-language-switcher-icon,
    .bloge-language-switcher-caret {
        display: inline-flex;
        color: #64748b;
        flex: 0 0 auto;
        transition: color 0.2s ease;
    }

    .bloge-language-switcher-control:hover .bloge-language-switcher-icon,
    .bloge-language-switcher-control:hover .bloge-language-switcher-caret {
        color: #0f172a;
    }

    .bloge-language-switcher {
        appearance: none;
        -webkit-appearance: none;
        width: 100%;
        height: 100%;
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
        background: transparent;
        color: #334155;
        font-family: inherit;
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1;
        padding-inline: 0.25rem 1.25rem;
        cursor: pointer;
        z-index: 1;
    }

    .bloge-language-switcher:focus,
    .bloge-language-switcher:active {
        outline: none !important;
        border: none !important;
        box-shadow: none !important;
    }

    .bloge-language-switcher-caret {
        position: absolute;
        inset-inline-end: 0.75rem;
        pointer-events: none;
        font-size: 0.75rem;
    }

    html[data-locale="ar"] .bloge-language-switcher {
        font-family: "Cairo", sans-serif;
        font-weight: 700;
        letter-spacing: 0;
    }

    html[data-locale="ar"] .bloge-language-switcher-shell {
        direction: rtl;
    }

    /* ========================================
       Global RTL Layout — Dashboard / Admin
       ======================================== */
    html[dir="rtl"] {
        text-align: right;
    }

    /* Flip fixed-left elements EXCEPT the main header */
    html[dir="rtl"] .fixed.left-0:not(#main-header) {
        left: auto !important;
        right: 0 !important;
    }

    html[dir="rtl"] #app-sidebar {
        left: auto !important;
        right: 0 !important;
        border-right-width: 0 !important;
        border-left-width: 1px !important;
    }

    html[dir="rtl"] #app-sidebar.-translate-x-full {
        transform: translateX(100%) !important;
    }

    html[dir="rtl"] #app-sidebar:not(.-translate-x-full),
    html[dir="rtl"] #app-sidebar.lg\:translate-x-0 {
        transform: translateX(0) !important;
    }

    @media (min-width: 1024px) {
        html[dir="rtl"] main.lg\:ml-64 {
            margin-left: 0 !important;
            margin-right: 16rem !important;
        }

        html[dir="rtl"] header.fixed.lg\:left-64 {
            left: 0 !important;
            right: 16rem !important;
        }

        html[dir="rtl"] .lg\:border-r {
            border-right-width: 0 !important;
            border-left-width: 1px !important;
        }

        html[dir="rtl"] .lg\:border-l {
            border-left-width: 0 !important;
            border-right-width: 1px !important;
        }
    }

    html[dir="rtl"] .absolute.left-4        { left: auto !important; right: 1rem !important; }
    html[dir="rtl"] .absolute.top-8.left-8   { left: auto !important; right: 2rem !important; }
    html[dir="rtl"] .absolute.top-6.right-8  { right: auto !important; left: 2rem !important; }

    html[dir="rtl"] input.pl-11      { padding-left: 1rem !important; padding-right: 2.75rem !important; }

    html[dir="rtl"] .lg\:flex.ml-6   { margin-left: 0 !important; margin-right: 1.5rem !important; }
    html[dir="rtl"] .lg\:flex.ml-auto { margin-left: 0 !important; margin-right: auto !important; }
    html[dir="rtl"] .ml-auto         { margin-left: 0 !important; margin-right: auto !important; }
    html[dir="rtl"] .mr-auto         { margin-right: 0 !important; margin-left: auto !important; }
    html[dir="rtl"] .ml-2            { margin-left: 0 !important; margin-right: 0.5rem !important; }
    html[dir="rtl"] .mr-2            { margin-right: 0 !important; margin-left: 0.5rem !important; }
    html[dir="rtl"] .mr-3            { margin-right: 0 !important; margin-left: 0.75rem !important; }
    html[dir="rtl"] .ml-3            { margin-left: 0 !important; margin-right: 0.75rem !important; }

    .bloge-language-switcher-control {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        min-width: 140px;
        height: 44px;
        padding-inline: 1rem;
        border: 1px solid rgba(148, 163, 184, 0.2);
        border-radius: 0.85rem;
        background: rgba(255, 255, 255, 0.5);
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        user-select: none;
    }

    .bloge-language-switcher-control:hover {
        background: white;
        border-color: #6366f1;
        box-shadow: 0 4px 20px rgba(99, 102, 241, 0.08);
    }

    .bloge-language-switcher-control.bloge-active {
        border-color: #6366f1;
        background: white;
        box-shadow: 0 10px 30px rgba(99, 102, 241, 0.12);
    }

    .bloge-language-switcher-label {
        flex: 1;
        font-size: 0.9rem;
        font-weight: 700;
        color: #1e293b;
        white-space: nowrap;
        margin-inline-end: 0.75rem;
    }

    .bloge-language-switcher-menu {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        background: white;
        border: 1px solid rgba(148, 163, 184, 0.15);
        border-radius: 1rem;
        padding: 0.5rem;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.1);
        opacity: 0;
        visibility: hidden;
        transform: translateY(-10px) scale(0.95);
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        z-index: 1000;
    }

    .bloge-language-switcher-control.bloge-active .bloge-language-switcher-menu {
        opacity: 1;
        visibility: visible;
        transform: translateY(0) scale(1);
    }

    .bloge-language-option {
        padding: 0.75rem 1rem;
        border-radius: 0.65rem;
        font-size: 0.875rem;
        font-weight: 600;
        color: #475569;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .bloge-language-option:hover {
        background: #f8fafc;
        color: #6366f1;
        padding-inline-start: 1.25rem;
    }

    .bloge-language-option.bloge-selected {
        background: #eef2ff;
        color: #6366f1;
    }

    .bloge-language-option.bloge-selected::after {
        content: '';
        width: 6px;
        height: 6px;
        background: currentColor;
        border-radius: 50%;
        margin-inline-start: 0.5rem;
    }

    .bloge-language-switcher-caret {
        transition: transform 0.3s ease;
        margin-inline-start: auto;
    }

    .bloge-language-switcher-control.bloge-active .bloge-language-switcher-caret {
        transform: rotate(180deg);
    }

    html[data-locale="ar"] .bloge-language-switcher-label,
    html[data-locale="ar"] .bloge-language-option {
        font-family: "Cairo", sans-serif;
    }

    html[dir="rtl"] .bloge-language-switcher-menu {
        left: 0;
        right: 0;
        text-align: right;
    }

    /* ========================================
       Global RTL Layout — Dashboard / Admin
       ======================================== */
    html[dir="rtl"] .text-left       { text-align: right !important; }
    html[dir="rtl"] .text-right      { text-align: left !important; }

    html[dir="rtl"] .border-r        { border-right-width: 0 !important; border-left-width: 1px !important; }
    html[dir="rtl"] .border-l        { border-left-width: 0 !important; border-right-width: 1px !important; }

    /* Flip direction-sensitive icons */
    html[dir="rtl"] .fa-chevron-left,
    html[dir="rtl"] .fa-chevron-right,
    html[dir="rtl"] [data-bloge-icon="left"],
    html[dir="rtl"] [data-bloge-icon="right"],
    html[dir="rtl"] [data-bloge-icon="left-2"],
    html[dir="rtl"] [data-bloge-icon="right-2"],
    html[dir="rtl"] [data-bloge-icon="exit"] {
        transform: scaleX(-1);
    }

    /* ========================================
       Public Header — Always LTR, text only
       ======================================== */
    html[dir="rtl"] #main-header,
    html[dir="rtl"] #main-header *,
    html[dir="rtl"] #mobile-sidebar,
    html[dir="rtl"] #mobile-sidebar *,
    html[dir="rtl"] #mobile-sidebar-overlay {
        direction: ltr !important;
        text-align: left !important;
    }

    html[dir="rtl"] #main-header {
        left: 0 !important;
        right: 0 !important;
    }

    /* Shrink header logo in Arabic */
    html[data-locale="ar"] #main-header .flex.items-center.gap-2 img {
        height: 2rem;
    }

    html[data-locale="ar"] #main-header .flex.items-center.gap-2 > div {
        width: 2rem;
        height: 2rem;
    }

    html[data-locale="ar"] #main-header .flex.items-center.gap-2 > div svg {
        width: 1.1rem;
        height: 1.1rem;
    }

    html[data-locale="ar"] #main-header .flex.items-center.gap-2 span {
        font-size: 1rem;
    }

</style>
CSS;
}

function bloge_i18n_runtime_scripts(): string
{
    $payload = json_encode(
        bloge_i18n_payload(),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );

    return '<script>window.BLOGE_I18N=' . $payload . ';</script>'
        . '<script src="' . bloge_i18n_escape(bloge_i18n_script_url()) . '"></script>'
        . '<script>
        (function() {
            document.addEventListener("click", function(e) {
                const control = e.target.closest(".bloge-language-switcher-control");
                const option = e.target.closest(".bloge-language-option");
                const allControls = document.querySelectorAll(".bloge-language-switcher-control");

                if (control) {
                    if (option) {
                        const val = option.dataset.value;
                        const select = control.querySelector("select[data-language-switcher]");
                        if (select && select.value !== val) {
                            select.value = val;
                            select.dispatchEvent(new Event("change", { bubbles: true }));
                        }
                        control.classList.remove("bloge-active");
                        return;
                    }
                    
                    const wasActive = control.classList.contains("bloge-active");
                    allControls.forEach(c => c.classList.remove("bloge-active"));
                    if (!wasActive) control.classList.add("bloge-active");
                } else {
                    allControls.forEach(c => c.classList.remove("bloge-active"));
                }
            });

            window.addEventListener("bloge:locale-changed", function(e) {
                const locale = e.detail.locale;
                document.querySelectorAll(".bloge-language-switcher-control").forEach(control => {
                    const label = control.querySelector(".bloge-language-switcher-label");
                    const options = control.querySelectorAll(".bloge-language-option");
                    if (label) {
                        label.textContent = locale === "ar" ? "العربية" : "English";
                    }
                    options.forEach(opt => {
                        opt.classList.toggle("bloge-selected", opt.dataset.value === locale);
                    });
                });
            });
        })();
        </script>';
}

function bloge_i18n_runtime_assets(): string
{
    return bloge_i18n_runtime_styles() . bloge_i18n_runtime_scripts();
}

function bloge_i18n_apply_html_attributes(string $buffer): string
{
    $locale = bloge_current_locale();
    $dir = bloge_locale_direction($locale);

    return preg_replace_callback(
        '/<html\b([^>]*)>/i',
        static function (array $matches) use ($locale, $dir): string {
            $attributes = (string) ($matches[1] ?? '');
            $attributes = preg_replace('/\s(?:lang|dir|data-locale)=("|\').*?\1/i', '', $attributes) ?? $attributes;

            return '<html' . $attributes
                . ' lang="' . bloge_i18n_escape($locale) . '"'
                . ' dir="' . bloge_i18n_escape($dir) . '"'
                . ' data-locale="' . bloge_i18n_escape($locale) . '">';
        },
        $buffer,
        1
    ) ?? $buffer;
}

function bloge_i18n_should_process_buffer(string $buffer): bool
{
    if (trim($buffer) === '') {
        return false;
    }

    if (stripos($buffer, '<html') === false) {
        return false;
    }

    $scriptName = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($scriptName === 'preview.php' || $scriptName === 'preview-render.php') {
        return false;
    }

    foreach (headers_list() as $header) {
        if (stripos($header, 'Content-Type:') !== 0) {
            continue;
        }

        $contentType = strtolower(trim(substr($header, strlen('Content-Type:'))));
        if ($contentType !== '' && !str_contains($contentType, 'text/html') && !str_contains($contentType, 'application/xhtml+xml')) {
            return false;
        }
    }

    return true;
}

function bloge_i18n_filter_output(string $buffer): string
{
    if (!bloge_i18n_should_process_buffer($buffer)) {
        return $buffer;
    }

    $buffer = bloge_i18n_apply_html_attributes($buffer);
    $styles = bloge_i18n_runtime_styles();
    $scripts = bloge_i18n_runtime_scripts();

    // Inject CSS into <head> to prevent FOUC
    if (stripos($buffer, '</head>') !== false) {
        $buffer = preg_replace('/<\/head>/i', $styles . '</head>', $buffer, 1) ?? $buffer;
    } else {
        // Fallback: prepend styles if no <head>
        $scripts = $styles . $scripts;
    }

    // Inject JS before </body>
    if (stripos($buffer, '</body>') !== false) {
        return preg_replace('/<\/body>/i', $scripts . '</body>', $buffer, 1) ?? $buffer;
    }

    return $buffer . $scripts;
}

function bloge_i18n_bootstrap(): void
{
    static $bootstrapped = false;

    if ($bootstrapped || PHP_SAPI === 'cli') {
        return;
    }

    $bootstrapped = true;

    if (isset($_GET['lang']) && trim((string) $_GET['lang']) !== '') {
        bloge_i18n_persist_locale(bloge_current_locale());
    }

    ob_start('bloge_i18n_filter_output');
}

function bloge_render_language_switcher(string $variant = 'default'): string
{
    static $instance = 0;

    $instance++;
    $locale = bloge_current_locale();
    $id = 'bloge-language-switcher-' . $variant . '-' . $instance;
    $shellClass = 'bloge-language-switcher-shell';

    if ($variant === 'mobile') {
        $shellClass .= ' bloge-language-switcher-shell--mobile';
    }

    return sprintf(
        '<div class="%s" data-i18n-skip>'
        . '<div class="bloge-language-switcher-control">'
        . '%s'
        . '<span class="bloge-language-switcher-label">%s</span>'
        . '<span class="bloge-language-switcher-caret">%s</span>'
        . '<select id="%s" data-language-switcher style="display:none">'
        . '<option value="en"%s>English</option>'
        . '<option value="ar"%s>العربية</option>'
        . '</select>'
        . '<div class="bloge-language-switcher-menu">'
        . '<div class="bloge-language-option%s" data-value="en">English</div>'
        . '<div class="bloge-language-option%s" data-value="ar">العربية</div>'
        . '</div>'
        . '</div>'
        . '</div>',
        bloge_i18n_escape($shellClass),
        function_exists('bloge_icon') ? bloge_icon('global', 'bloge-language-switcher-icon w-4 h-4') : '',
        $locale === 'ar' ? 'العربية' : 'English',
        '<svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>',
        bloge_i18n_escape($id),
        $locale === 'en' ? ' selected' : '',
        $locale === 'ar' ? ' selected' : '',
        $locale === 'en' ? ' bloge-selected' : '',
        $locale === 'ar' ? ' bloge-selected' : ''
    );
}
