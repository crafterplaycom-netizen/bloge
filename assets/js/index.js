/**
 * index.js - Homepage specific scripts
 * Handles filtering and FAQ toggles
 */

document.addEventListener('DOMContentLoaded', () => {
    const i18nApi = window.BLOGE_I18N_API;
    const getLocalizedList = (path, fallback) => {
        if (!i18nApi || typeof i18nApi.getList !== 'function') {
            return fallback;
        }

        const resolved = i18nApi.getList(path, fallback);
        return Array.isArray(resolved) && resolved.length > 0 ? resolved : fallback;
    };

    // Dynamic Filtering with Sliding Indicator
    const filterBtns = document.querySelectorAll('.filter-btn');
    const indicator = document.getElementById('filter-indicator');
    const cards = document.querySelectorAll('.package-card');
    const noResults = document.getElementById('no-results');

    function moveIndicator(btn) {
        if (!indicator || !btn) return;

        // Reset physical positioning for RTL compatibility
        indicator.style.right = 'auto';
        indicator.style.width = `${btn.offsetWidth}px`;
        indicator.style.left = `${btn.offsetLeft}px`;
    }

    // Initialize indicator position - use a timeout to let layout settle
    setTimeout(() => {
        const activeBtn = document.querySelector('.filter-btn.active-link');
        if (activeBtn) moveIndicator(activeBtn);
    }, 150);

    // Re-calculate on resize
    window.addEventListener('resize', () => {
        const currentActive = document.querySelector('.filter-btn.active-link');
        if (currentActive) moveIndicator(currentActive);
    });

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const filter = btn.dataset.filter;

            // Update indicator
            moveIndicator(btn);

            // Update text colors
            filterBtns.forEach(b => {
                b.classList.remove('text-white', 'active-link');
                b.classList.add('text-slate-400');
            });
            btn.classList.add('text-white', 'active-link');
            btn.classList.remove('text-slate-400');

            // Filter cards with staggered animation
            let visibleCount = 0;
            cards.forEach((card) => {
                const isMatch = filter === 'all' || card.dataset.type === filter;

                if (isMatch) {
                    card.style.display = 'block';
                    // Force reflow
                    card.offsetHeight;

                    setTimeout(() => {
                        card.style.opacity = '1';
                        // Coordinate with .reveal-scale transition by including scale(1)
                        card.style.transform = 'translateY(0) scale(1)';
                        card.style.pointerEvents = 'auto';
                    }, 50 * visibleCount);
                    visibleCount++;
                } else {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(20px)';
                    card.style.pointerEvents = 'none';

                    setTimeout(() => {
                        if (card.style.opacity === '0') card.style.display = 'none';
                    }, 500);
                }
            });

            if (noResults) {
                noResults.classList.toggle('hidden', visibleCount > 0);
            }
        });
    });

    // FAQ Toggles
    document.querySelectorAll('.faq-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            const content = btn.nextElementSibling;
            const icon = btn.querySelector('div');
            const isHidden = content.classList.contains('hidden');

            // Close all others
            document.querySelectorAll('.faq-content').forEach(c => c.classList.add('hidden'));
            document.querySelectorAll('.faq-toggle div').forEach(i => i.classList.remove('rotate-45', 'bg-primary', 'text-white'));

            if (isHidden) {
                content.classList.remove('hidden');
                icon.classList.add('rotate-45', 'bg-primary', 'text-white');
            }
        });
    });

    function startTypingAnimation(element, wordsPath, fallbackWords, initialDelay, pauseDuration) {
        if (!element) {
            return;
        }

        let words = getLocalizedList(wordsPath, fallbackWords);
        let wordIndex = 0;
        let charIndex = words[0] ? words[0].length : 0;
        let isDeleting = true;
        let timerId = null;

        const schedule = (delay) => {
            timerId = window.setTimeout(type, delay);
        };

        const reset = () => {
            words = getLocalizedList(wordsPath, fallbackWords);
            wordIndex = 0;
            charIndex = words[0] ? words[0].length : 0;
            isDeleting = true;
            element.textContent = words[0] || '';
            if (timerId !== null) {
                window.clearTimeout(timerId);
            }
            schedule(initialDelay);
        };

        function type() {
            const currentWord = words[wordIndex] || '';
            let typeSpeed = 100;

            if (isDeleting) {
                element.textContent = currentWord.substring(0, Math.max(charIndex - 1, 0));
                charIndex -= 1;
                typeSpeed = 50;
            } else {
                element.textContent = currentWord.substring(0, charIndex + 1);
                charIndex += 1;
                typeSpeed = 100;
            }

            if (!isDeleting && charIndex === currentWord.length) {
                isDeleting = true;
                typeSpeed = pauseDuration;
            } else if (isDeleting && charIndex <= 0) {
                isDeleting = false;
                wordIndex = (wordIndex + 1) % words.length;
                typeSpeed = 500;
            }

            schedule(typeSpeed);
        }

        window.addEventListener('bloge:locale-changed', reset);
        schedule(initialDelay);
    }

    startTypingAnimation(
        document.getElementById('typing-text'),
        'typing.heroWords',
        ["Match Day", "Free API", "Blogger", "WordPress"],
        1500,
        2000
    );

    startTypingAnimation(
        document.getElementById('typing-text-2'),
        'typing.marketplaceWords',
        ["Blogger", "WordPress", "Script"],
        2000,
        2500
    );
});
