/**
 * Global Reveal Animations using Intersection Observer
 * Automatically animates elements with .reveal, .reveal-left, .reveal-right, .reveal-scale
 */
document.addEventListener('DOMContentLoaded', () => {
    const revealOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                revealObserver.unobserve(entry.target);
            }
        });
    }, revealOptions);

    const elementsToReveal = document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale');
    elementsToReveal.forEach(el => revealObserver.observe(el));

    // Number Counter Animation
    const countUp = (el) => {
        const target = parseFloat(el.getAttribute('data-count-to'));
        const duration = 2000; // 2 seconds
        const start = 0;
        const startTime = performance.now();
        const decimals = el.getAttribute('data-decimals') || 0;
        const suffix = el.getAttribute('data-suffix') || '';
        const prefix = el.getAttribute('data-prefix') || '';

        const animate = (currentTime) => {
            const elapsedTime = currentTime - startTime;
            const progress = Math.min(elapsedTime / duration, 1);

            // Easing function (easeOutExpo)
            const easeProgress = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);

            const currentValue = start + (target - start) * easeProgress;

            el.textContent = prefix + currentValue.toFixed(decimals) + suffix;

            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        };

        requestAnimationFrame(animate);
    };

    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                countUp(entry.target);
                counterObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });

    document.querySelectorAll('.count-up').forEach(el => counterObserver.observe(el));
});
