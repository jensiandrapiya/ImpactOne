/**
 * ImpactOne — Scroll reveal, counters, and progress animations
 */
(function () {
    'use strict';

    var prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var autoSelectors = [
        '.stat-card',
        '.event-card',
        '.campaign-card',
        '.ngo-card',
        '.feature-box',
        '.step-card',
        '.feature-card',
        '.summary-card',
        '.footer-card',
        '.cta-banner',
        '.animate-title-line',
        '.glass-side-card',
        '.detail-card',
        '.page-intro',
        '.motion-card'
    ].join(', ');

    function initScrollReveal() {
        if (prefersReducedMotion) {
            document.querySelectorAll('.animate-on-scroll').forEach(function (el) {
                el.classList.add('is-visible');
            });
            return;
        }

        var elements = document.querySelectorAll('.animate-on-scroll, ' + autoSelectors);

        if (!elements.length) return;

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;

                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -40px 0px'
        });

        elements.forEach(function (el, index) {
            if (!el.classList.contains('animate-on-scroll')) {
                el.classList.add('animate-on-scroll');
            }

            if (!el.dataset.delay && index % 5 > 0) {
                el.classList.add('animate-delay-' + (index % 5));
            }

            if (el.dataset.delay) {
                el.classList.add('animate-delay-' + el.dataset.delay);
            }

            if (el.dataset.animate) {
                el.classList.add('animate-' + el.dataset.animate);
            }

            if (el.classList.contains('motion-card') && !el.dataset.animate) {
                el.classList.add(index % 2 === 0 ? 'animate-left' : 'animate-right');
            }

            observer.observe(el);
        });
    }

    function initCounters() {
        var counters = document.querySelectorAll('[data-count-to]');
        if (!counters.length) return;

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;

                var el = entry.target;
                var target = parseFloat(el.dataset.countTo) || 0;
                var suffix = el.dataset.countSuffix || '';
                var prefix = el.dataset.countPrefix || '';
                var decimals = parseInt(el.dataset.countDecimals || '0', 10);
                var useCommaFormat = el.dataset.countFormat === 'comma';
                var duration = prefersReducedMotion ? 0 : (parseInt(el.dataset.countDuration || '1800', 10));

                function formatValue(value) {
                    var fixed = value.toFixed(decimals);
                    return useCommaFormat ? Number(fixed).toLocaleString('en-IN', {
                        minimumFractionDigits: decimals,
                        maximumFractionDigits: decimals
                    }) : fixed;
                }

                if (duration === 0) {
                    el.textContent = prefix + formatValue(target) + suffix;
                    observer.unobserve(el);
                    return;
                }

                var start = 0;
                var startTime = null;

                function step(timestamp) {
                    if (!startTime) startTime = timestamp;
                    var progress = Math.min((timestamp - startTime) / duration, 1);
                    var eased = 1 - Math.pow(1 - progress, 3);
                    var current = start + (target - start) * eased;

                    el.textContent = prefix + formatValue(current) + suffix;

                    if (progress < 1) {
                        requestAnimationFrame(step);
                    }
                }

                requestAnimationFrame(step);
                observer.unobserve(el);
            });
        }, { threshold: 0.5 });

        counters.forEach(function (el) {
            observer.observe(el);
        });
    }

    function initProgressBars() {
        document.querySelectorAll('.animate-progress').forEach(function (wrapper) {
            var bar = wrapper.querySelector('.progress-bar');
            if (!bar) return;

            var width = bar.style.width || bar.getAttribute('aria-valuenow') + '%';
            bar.style.setProperty('--progress-width', width);
            wrapper.classList.add('animate-on-scroll');
        });
    }

    function initSmoothAnchors() {
        document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
            anchor.addEventListener('click', function (e) {
                var id = this.getAttribute('href');
                if (!id || id === '#') return;

                var target = document.querySelector(id);
                if (!target) return;

                e.preventDefault();
                target.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'start' });
            });
        });
    }

    function initButtonRipples() {
        if (prefersReducedMotion) return;

        var buttons = document.querySelectorAll([
            '.btn-brand-success',
            '.btn-brand-orange',
            '.btn-brand-outline-navy',
            '.btn-brand-navy',
            '.btn-outline-navy'
        ].join(', '));

        buttons.forEach(function (button) {
            button.addEventListener('pointerdown', function (event) {
                var bounds = button.getBoundingClientRect();
                var size = Math.max(bounds.width, bounds.height) * 2;
                var ripple = document.createElement('span');

                ripple.className = 'button-ripple';
                ripple.style.width = size + 'px';
                ripple.style.height = size + 'px';
                ripple.style.left = (event.clientX - bounds.left) + 'px';
                ripple.style.top = (event.clientY - bounds.top) + 'px';
                button.appendChild(ripple);

                ripple.addEventListener('animationend', function () {
                    ripple.remove();
                });
            });
        });
    }

    function initThreeDTilt() {
        if (prefersReducedMotion || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

        var selector = [
            '.event-card', '.campaign-card', '.ngo-card', '.feature-box', '.feature-card',
            '.step-card', '.summary-card', '.detail-card', '.glass-side-card', '.card-custom'
        ].join(', ');

        document.querySelectorAll(selector).forEach(function (card) {
            if (card.closest('.footer-section') || card.classList.contains('three-d-card')) return;

            card.classList.add('three-d-card');
            card.addEventListener('pointermove', function (event) {
                var rect = card.getBoundingClientRect();
                var x = (event.clientX - rect.left) / rect.width;
                var y = (event.clientY - rect.top) / rect.height;
                var rotateY = (x - 0.5) * 7;
                var rotateX = (0.5 - y) * 7;

                card.style.setProperty('--three-d-x', (x * 100) + '%');
                card.style.setProperty('--three-d-y', (y * 100) + '%');
                card.style.transform = 'perspective(1000px) rotateX(' + rotateX.toFixed(2) + 'deg) rotateY(' + rotateY.toFixed(2) + 'deg) translateY(-5px)';
                card.classList.add('is-tilting');
            });

            card.addEventListener('pointerleave', function () {
                card.style.transform = '';
                card.classList.remove('is-tilting');
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initProgressBars();
        initScrollReveal();
        initCounters();
        initSmoothAnchors();
        initButtonRipples();
        initThreeDTilt();
    });
})();
