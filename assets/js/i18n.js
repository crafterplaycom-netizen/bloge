// Build refresh: 2026-04-20 auth-cache-reset
(function () {
    const config = window.BLOGE_I18N;
    if (!config || !config.locales) {
        return;
    }

    const defaultLocale = normalizeLocale(config.defaultLocale || 'en');
    const textSources = new WeakMap();
    const attributeSources = new WeakMap();
    const knownTranslatedStrings = new WeakMap();
    const knownTranslatedAttributes = new WeakMap();
    const attributeNames = ['placeholder', 'title', 'aria-label', 'content'];
    let currentLocale = normalizeLocale(readPersistedLocale() || config.currentLocale || detectDeviceLocale() || defaultLocale);
    let isApplyingTranslations = false;

    function normalizeLocale(locale) {
        const value = String(locale || '').trim().toLowerCase();
        if (value.indexOf('ar') === 0) {
            return 'ar';
        }

        return 'en';
    }

    function detectDeviceLocale() {
        if (Array.isArray(navigator.languages) && navigator.languages.length > 0) {
            return navigator.languages[0];
        }

        return navigator.language || navigator.userLanguage || defaultLocale;
    }

    function getCatalog(locale) {
        return config.locales[normalizeLocale(locale)] || config.locales[defaultLocale] || { exact: {}, patterns: [], lists: {} };
    }

    function getDirection(locale) {
        return getCatalog(locale).dir || (normalizeLocale(locale) === 'ar' ? 'rtl' : 'ltr');
    }

    function readPersistedLocale() {
        try {
            const localValue = window.localStorage ? window.localStorage.getItem(config.cookieName) : '';
            if (localValue) {
                return localValue;
            }
        } catch (_error) {
            // Ignore storage access errors.
        }

        const cookieMatch = document.cookie.match(new RegExp('(?:^|; )' + String(config.cookieName).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]+)'));
        return cookieMatch ? decodeURIComponent(cookieMatch[1]) : '';
    }

    function persistLocale(locale) {
        const normalized = normalizeLocale(locale);

        try {
            if (window.localStorage) {
                window.localStorage.setItem(config.cookieName, normalized);
            }
        } catch (_error) {
            // Ignore storage access errors.
        }

        const path = config.cookiePath || '/';
        document.cookie = config.cookieName + '=' + encodeURIComponent(normalized) + '; path=' + path + '; max-age=31536000; samesite=lax';
    }

    function getList(path, fallback) {
        const catalog = getCatalog(currentLocale);
        const segments = String(path || '').split('.').filter(Boolean);
        let value = catalog.lists || {};

        for (let index = 0; index < segments.length; index += 1) {
            if (!value || typeof value !== 'object') {
                value = undefined;
                break;
            }

            value = value[segments[index]];
        }

        return Array.isArray(value) && value.length > 0 ? value.slice() : fallback;
    }

    function updateRootAttributes(locale) {
        const root = document.documentElement;
        const normalized = normalizeLocale(locale);

        root.setAttribute('lang', normalized);
        root.setAttribute('dir', getDirection(normalized));
        root.setAttribute('data-locale', normalized);
    }

    function captureTextSource(node, overwrite) {
        if (!node || node.nodeType !== Node.TEXT_NODE || shouldSkipTextNode(node)) {
            return;
        }

        const value = typeof node.nodeValue === 'string' ? node.nodeValue : '';
        if (!value.trim()) {
            return;
        }

        if (overwrite || !textSources.has(node)) {
            textSources.set(node, value);
        }
    }

    function captureAttributeSources(element, overwrite) {
        if (!element || element.nodeType !== Node.ELEMENT_NODE || shouldSkipElement(element)) {
            return;
        }

        let stored = attributeSources.get(element);
        if (!stored) {
            stored = {};
            attributeSources.set(element, stored);
        }

        getTranslatableAttributes(element).forEach((attribute) => {
            if (!element.hasAttribute(attribute)) {
                return;
            }

            if (overwrite || typeof stored[attribute] === 'undefined') {
                stored[attribute] = element.getAttribute(attribute);
            }
        });
    }

    function getTranslatableAttributes(element) {
        const result = attributeNames.slice();

        if (element.tagName === 'INPUT') {
            const type = String(element.getAttribute('type') || 'text').toLowerCase();
            if (type === 'button' || type === 'submit' || type === 'reset') {
                result.push('value');
            }
        }

        return result;
    }

    function shouldSkipElement(element) {
        if (!element || element.nodeType !== Node.ELEMENT_NODE) {
            return true;
        }

        const tagName = element.tagName;
        if (tagName === 'SCRIPT' || tagName === 'STYLE' || tagName === 'NOSCRIPT' || tagName === 'CODE' || tagName === 'PRE' || tagName === 'TEXTAREA') {
            return true;
        }

        return Boolean(element.closest('[data-i18n-skip]'));
    }

    function shouldSkipTextNode(node) {
        const parent = node.parentElement;
        if (!parent) {
            return true;
        }

        return shouldSkipElement(parent);
    }

    function translateRawText(source, locale) {
        if (typeof source !== 'string' || !source.trim()) {
            return source;
        }

        const leadingMatch = source.match(/^\s*/);
        const trailingMatch = source.match(/\s*$/);
        const leading = leadingMatch ? leadingMatch[0] : '';
        const trailing = trailingMatch ? trailingMatch[0] : '';
        const core = source.slice(leading.length, source.length - trailing.length);
        const translatedCore = translateCore(core, locale);

        return leading + translatedCore + trailing;
    }

    function translateCore(text, locale) {
        const catalog = getCatalog(locale);
        const exact = catalog.exact || {};
        const normalizedText = text.replace(/[\s\u00A0]+/g, ' ').trim();

        if (exact[text]) {
            return exact[text];
        }

        if (normalizedText !== text && exact[normalizedText]) {
            return exact[normalizedText];
        }

        const patterns = Array.isArray(catalog.patterns) ? catalog.patterns : [];
        for (let index = 0; index < patterns.length; index += 1) {
            const rule = patterns[index];
            if (!rule || !rule.regex || typeof rule.replacement !== 'string') {
                continue;
            }

            try {
                let source = String(rule.regex);
                let flags = String(rule.flags || '');

                if (source.charAt(0) === '/' && source.lastIndexOf('/') > 0) {
                    const lastSlash = source.lastIndexOf('/');
                    flags = flags || source.slice(lastSlash + 1);
                    source = source.slice(1, lastSlash);
                }

                var regex = new RegExp(source, flags);
                if (regex.test(text)) {
                    return text.replace(regex, rule.replacement);
                }

                if (normalizedText !== text && regex.test(normalizedText)) {
                    return normalizedText.replace(regex, rule.replacement);
                }
            } catch (e) {
                console.warn('[i18n] Invalid pattern at index ' + index + ':', rule.regex, e.message);
            }
        }

        return text;
    }

    function translateTextNode(node) {
        if (!node || node.nodeType !== Node.TEXT_NODE || shouldSkipTextNode(node)) {
            return;
        }

        const source = textSources.get(node);
        const baseValue = typeof source === 'string' ? source : node.nodeValue;
        const translated = translateRawText(baseValue, currentLocale);

        if (translated !== node.nodeValue) {
            knownTranslatedStrings.set(node, translated);
            node.nodeValue = translated;
        }
    }

    function translateElementAttributes(element) {
        if (!element || element.nodeType !== Node.ELEMENT_NODE || shouldSkipElement(element)) {
            return;
        }

        const stored = attributeSources.get(element);
        if (!stored) {
            return;
        }

        getTranslatableAttributes(element).forEach((attribute) => {
            if (typeof stored[attribute] === 'undefined') {
                return;
            }

            const translated = translateRawText(String(stored[attribute] || ''), currentLocale);
            if (element.getAttribute(attribute) !== translated) {
                let mapped = knownTranslatedAttributes.get(element);
                if (!mapped) {
                    mapped = {};
                    knownTranslatedAttributes.set(element, mapped);
                }
                mapped[attribute] = translated;
                element.setAttribute(attribute, translated);
            }
        });
    }

    function walkTextNodes(root, callback) {
        if (!root) {
            return;
        }

        if (root.nodeType === Node.TEXT_NODE) {
            callback(root);
            return;
        }

        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
        let currentNode = walker.nextNode();
        while (currentNode) {
            callback(currentNode);
            currentNode = walker.nextNode();
        }
    }

    function walkElements(root, callback) {
        if (!root || (root.nodeType !== Node.ELEMENT_NODE && root.nodeType !== Node.DOCUMENT_NODE && root.nodeType !== Node.DOCUMENT_FRAGMENT_NODE)) {
            return;
        }

        if (root.nodeType === Node.ELEMENT_NODE) {
            callback(root);
        }

        const walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT);
        let currentNode = walker.nextNode();
        while (currentNode) {
            callback(currentNode);
            currentNode = walker.nextNode();
        }
    }

    function captureSources(root, overwrite) {
        walkTextNodes(root, function (node) {
            captureTextSource(node, overwrite);
        });

        walkElements(root, function (element) {
            captureAttributeSources(element, overwrite);
        });
    }

    function translateSubtree(root) {
        isApplyingTranslations = true;

        try {
            walkElements(root, function (element) {
                translateElementAttributes(element);
            });

            walkTextNodes(root, function (node) {
                translateTextNode(node);
            });
        } finally {
            isApplyingTranslations = false;
        }
    }

    function syncSwitchers() {
        document.querySelectorAll('[data-language-switcher]').forEach(function (select) {
            if (select.value !== currentLocale) {
                select.value = currentLocale;
            }
        });
    }

    function applyLocale(locale, options) {
        const settings = options || {};
        currentLocale = normalizeLocale(locale);
        updateRootAttributes(currentLocale);
        syncSwitchers();

        if (settings.persist !== false) {
            persistLocale(currentLocale);
        }

        captureSources(document.documentElement, false);
        translateSubtree(document.documentElement);

        if (settings.emit !== false) {
            window.dispatchEvent(new CustomEvent('bloge:locale-changed', {
                detail: { locale: currentLocale },
            }));
        }
    }

    const observer = new MutationObserver(function (mutations) {
        if (isApplyingTranslations) {
            return;
        }

        mutations.forEach(function (mutation) {
            if (mutation.type === 'characterData') {
                const target = mutation.target;
                if (knownTranslatedStrings.get(target) === target.nodeValue) {
                    return;
                }
                captureTextSource(target, true);
                translateSubtree(target);
                return;
            }

            if (mutation.type === 'attributes' && mutation.target && mutation.target.nodeType === Node.ELEMENT_NODE) {
                const target = mutation.target;
                const attrName = mutation.attributeName;
                const mapped = knownTranslatedAttributes.get(target);
                if (mapped && mapped[attrName] === target.getAttribute(attrName)) {
                    return;
                }
                captureAttributeSources(target, true);
                translateSubtree(target);
                return;
            }

            mutation.addedNodes.forEach(function (node) {
                captureSources(node, true);
                translateSubtree(node);
            });
        });
    });

    document.addEventListener('change', function (event) {
        const target = event.target;
        if (!target || !target.matches || !target.matches('[data-language-switcher]')) {
            return;
        }

        applyLocale(target.value, { persist: true, emit: true });
    });

    updateRootAttributes(currentLocale);
    captureSources(document.documentElement, false);
    applyLocale(currentLocale, { persist: false, emit: false });

    observer.observe(document.documentElement, {
        childList: true,
        subtree: true,
        characterData: true,
        attributes: true,
        attributeFilter: ['placeholder', 'title', 'aria-label', 'content', 'value'],
    });

    window.BLOGE_I18N_API = {
        getCurrentLocale: function () {
            return currentLocale;
        },
        setLocale: function (locale) {
            applyLocale(locale, { persist: true, emit: true });
        },
        translateText: function (text) {
            return translateRawText(String(text || ''), currentLocale);
        },
        getList: getList,
    };
})();
