/**
 * SmartHome Motion Engine
 * GSAP 3 + ScrollTrigger + Lenis Smooth Scroll + Vanta.js + Rough Notation + Lottie
 * Honors prefers-reduced-motion, uses compositor-only transforms, pauses on hidden tab.
 */
(() => {
  const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function initVanta() {
    if (prefersReducedMotion || typeof window.VANTA === 'undefined' || !window.VANTA.NET) return null;
    const target = document.querySelector('[data-vanta="net"]');
    if (!target) return null;
    try {
      const effect = window.VANTA.NET({
        el: target,
        mouseControls: true,
        touchControls: true,
        gyroControls: false,
        minHeight: 200,
        minWidth: 200,
        scale: 1.0,
        scaleMobile: 1.0,
        color: 0x3fa66f,
        backgroundColor: 0x122238,
        points: window.innerWidth < 768 ? 7.0 : 10.0,
        maxDistance: 21.0,
        spacing: 18.0,
        showDots: true,
      });
      window.addEventListener('pagehide', () => {
        try { effect.destroy(); } catch (_) {}
      });
      return effect;
    } catch (_) {
      return null;
    }
  }

  function initRoughNotation() {
    if (prefersReducedMotion || typeof window.RoughNotation === 'undefined') return;
    const { annotate } = window.RoughNotation;
    const nodes = document.querySelectorAll('[data-rough]');
    if (!nodes.length) return;

    const showAnnotation = (el) => {
      if (el.dataset.roughShown) return;
      el.dataset.roughShown = '1';
      const type = el.dataset.rough || 'underline';
      const color = el.dataset.roughColor || '#74cf9b';
      const ann = annotate(el, {
        type,
        color,
        strokeWidth: type === 'highlight' ? 1 : 2.5,
        padding: type === 'box' ? [2, 6] : 2,
        animationDuration: 750,
        multiline: true,
      });
      ann.show();
    };

    if ('IntersectionObserver' in window) {
      const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            setTimeout(() => showAnnotation(entry.target), 350);
            io.unobserve(entry.target);
          }
        });
      }, { threshold: 0.4 });
      nodes.forEach((n) => io.observe(n));
    } else {
      nodes.forEach((n) => showAnnotation(n));
    }
  }

  function initLottie() {
    if (typeof window.lottie === 'undefined') return [];
    const instances = [];
    document.querySelectorAll('[data-lottie-src]').forEach((container) => {
      const src = container.dataset.lottieSrc;
      if (!src) return;
      const loop = container.dataset.lottieLoop !== 'false';
      try {
        const anim = window.lottie.loadAnimation({
          container,
          renderer: 'svg',
          loop: prefersReducedMotion ? false : loop,
          autoplay: !prefersReducedMotion,
          path: src,
        });
        if (prefersReducedMotion) {
          anim.addEventListener('DOMLoaded', () => anim.goToAndStop(anim.totalFrames - 1, true));
        }
        instances.push(anim);
      } catch (_) {}
    });
    return instances;
  }

  function initMotion() {
    const hasGsap = typeof window.gsap !== 'undefined';
    const hasScrollTrigger = typeof window.ScrollTrigger !== 'undefined';
    const hasLenis = typeof window.Lenis !== 'undefined';

    if (hasGsap && hasScrollTrigger) {
      window.gsap.registerPlugin(window.ScrollTrigger);
    }

    // Initialize Vanta.js, Rough Notation, and Lottie
    initVanta();
    initRoughNotation();
    const lottieInstances = initLottie();

    // 1. Lenis Smooth Scroll synced with GSAP ticker (landing & auth only — keep native 120fps scroll inside mobile app)
    let lenis = null;
    if (hasLenis && !prefersReducedMotion && !document.body.classList.contains('app-body')) {
      lenis = new window.Lenis({
        duration: 1.0,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
        touchMultiplier: 1.35,
      });

      if (hasGsap && hasScrollTrigger) {
        lenis.on('scroll', window.ScrollTrigger.update);
        window.gsap.ticker.add((time) => lenis.raf(time * 1000));
        window.gsap.ticker.lagSmoothing(0);
      } else {
        const raf = (time) => {
          lenis.raf(time);
          requestAnimationFrame(raf);
        };
        requestAnimationFrame(raf);
      }

      document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener('click', (e) => {
          const href = anchor.getAttribute('href');
          if (!href || href === '#') return;
          const target = document.querySelector(href);
          if (target) {
            e.preventDefault();
            lenis.scrollTo(target, { offset: -84 });
          }
        });
      });

      window.__smartHomeLenis = lenis;
    }

    // 2. Sticky landing header + GPU transform scroll progress bar
    const landingNav = document.querySelector('.landing-nav');
    const progressBar = document.getElementById('scrollProgress');
    let scrollTicking = false;
    const updateScrollUI = () => {
      scrollTicking = false;
      const y = window.scrollY || document.documentElement.scrollTop || 0;
      if (landingNav) landingNav.classList.toggle('is-scrolled', y > 24);
      if (progressBar) {
        const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        progressBar.style.transform = `scaleX(${Math.min(1, y / max)})`;
      }
    };
    window.addEventListener('scroll', () => {
      if (!scrollTicking) {
        scrollTicking = true;
        requestAnimationFrame(updateScrollUI);
      }
    }, { passive: true });
    updateScrollUI();

    // 3. Dismissible flash/toast banners (compositor-only opacity + transform exit)
    document.querySelectorAll('.flash').forEach((flash) => {
      if (!flash.querySelector('.flash-close')) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'flash-close';
        btn.setAttribute('aria-label', 'Tutup notifikasi');
        btn.textContent = '×';
        btn.addEventListener('click', () => {
          if (hasGsap && !prefersReducedMotion) {
            window.gsap.to(flash, {
              opacity: 0,
              y: -8,
              scale: 0.98,
              duration: 0.22,
              ease: 'power2.in',
              onComplete: () => flash.remove(),
            });
          } else {
            flash.remove();
          }
        });
        flash.appendChild(btn);
      }
    });

    // 4. Copy-to-clipboard helper buttons
    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const value = btn.dataset.copyText || '';
        try {
          await navigator.clipboard.writeText(value);
          const original = btn.textContent;
          btn.textContent = 'Tersalin ✓';
          btn.classList.add('is-copied');
          setTimeout(() => {
            btn.textContent = original;
            btn.classList.remove('is-copied');
          }, 1800);
        } catch (_) {}
      });
    });

    if (!hasGsap) return;
    const gsap = window.gsap;
    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: no-preference)', () => {
      const ambientTweens = [];

      // 5. Landing Page Choreography
      if (document.body.classList.contains('landing-body')) {
        const heroTl = gsap.timeline({ defaults: { ease: 'power3.out' } });
        heroTl
          .from('.hero-copy h1', { y: 24, opacity: 0, duration: 0.65 })
          .from('.hero-copy .hero-lead', { y: 18, opacity: 0, duration: 0.52 }, '-=0.38')
          .from('.hero-copy .hero-actions > *', { y: 14, opacity: 0, stagger: 0.09, duration: 0.44 }, '-=0.32')
          .from('.phone-mock', { y: 34, opacity: 0, rotation: 8, scale: 0.95, duration: 0.78 }, '-=0.62')
          .from('.float-card', { y: 16, opacity: 0, scale: 0.94, stagger: 0.12, duration: 0.48 }, '-=0.4');

        ambientTweens.push(
          gsap.to('.float-card-one', { y: -8, duration: 2.8, repeat: -1, yoyo: true, ease: 'sine.inOut' }),
          gsap.to('.float-card-two', { y: 8, duration: 3.2, repeat: -1, yoyo: true, ease: 'sine.inOut', delay: 0.4 }),
          gsap.to('.device-glow', { scale: 1.07, opacity: 0.88, duration: 3.6, repeat: -1, yoyo: true, ease: 'sine.inOut' })
        );

        const heroVisual = document.querySelector('.hero-visual');
        const phone = document.querySelector('.phone-mock');
        if (heroVisual && phone && window.matchMedia('(pointer: fine)').matches) {
          const rotX = gsap.quickTo(phone, 'rotationX', { duration: 0.45, ease: 'power2.out' });
          const rotY = gsap.quickTo(phone, 'rotationY', { duration: 0.45, ease: 'power2.out' });
          heroVisual.addEventListener('mousemove', (e) => {
            const rect = heroVisual.getBoundingClientRect();
            const nx = (e.clientX - rect.left) / rect.width - 0.5;
            const ny = (e.clientY - rect.top) / rect.height - 0.5;
            rotY(nx * 11);
            rotX(-ny * 9);
          });
          heroVisual.addEventListener('mouseleave', () => {
            rotX(0);
            rotY(0);
          });
        }

        if (hasScrollTrigger) {
          gsap.from('.section-heading > *', {
            y: 20,
            opacity: 0,
            stagger: 0.08,
            duration: 0.55,
            ease: 'power2.out',
            scrollTrigger: { trigger: '.feature-section', start: 'top 84%', once: true },
          });
          gsap.from('.feature-card', {
            y: 24,
            opacity: 0,
            stagger: 0.07,
            duration: 0.52,
            ease: 'power2.out',
            clearProps: 'transform',
            scrollTrigger: { trigger: '.feature-grid', start: 'top 85%', once: true },
          });
          gsap.from('.how-copy > *', {
            y: 20,
            opacity: 0,
            stagger: 0.08,
            duration: 0.55,
            ease: 'power2.out',
            scrollTrigger: { trigger: '.how-section', start: 'top 84%', once: true },
          });
          gsap.from('.step-row', {
            x: 20,
            opacity: 0,
            stagger: 0.1,
            duration: 0.5,
            ease: 'power2.out',
            scrollTrigger: { trigger: '.how-steps', start: 'top 85%', once: true },
          });
        }
      }

      // 6. Auth Pages Choreography
      if (document.body.classList.contains('auth-body')) {
        gsap.from('.auth-aside h1, .auth-aside p', { y: 18, opacity: 0, stagger: 0.09, duration: 0.55, ease: 'power3.out' });
        gsap.from('.auth-card', { y: 16, opacity: 0, duration: 0.52, ease: 'power3.out', delay: 0.06 });
      }

      // 7. Authenticated App Shell Choreography
      if (document.body.classList.contains('app-body')) {
        gsap.from('.page-heading', { y: 10, opacity: 0, duration: 0.36, ease: 'power2.out' });

        const heroBlocks = document.querySelectorAll('.overview-card, .automation-hero, .debug-intro, .control-warning');
        if (heroBlocks.length) {
          gsap.from(heroBlocks, { y: 14, opacity: 0, stagger: 0.05, duration: 0.42, ease: 'power2.out', clearProps: 'transform' });
        }

        const cardGroups = ['.lamp-card', '.quick-lamp-chip', '.sensor-card', '.device-summary', '.control-card', '.rule-card', '.debug-stats > div', '.diagnostic-card', '.history-card'];
        cardGroups.forEach((selector) => {
          const items = document.querySelectorAll(selector);
          if (!items.length) return;
          gsap.from(items, {
            y: 12,
            opacity: 0,
            stagger: Math.min(0.045, 0.24 / items.length),
            duration: 0.38,
            ease: 'power2.out',
            clearProps: 'transform',
          });
        });

        document.querySelectorAll('.sensor-number > span, .debug-stats b').forEach((el) => {
          const raw = (el.textContent || '').trim();
          const num = parseFloat(raw);
          if (!Number.isFinite(num) || raw === '--' || raw === '—') return;
          const decimals = raw.includes('.') ? (raw.split('.')[1]?.length || 1) : 0;
          const counter = { val: 0 };
          gsap.to(counter, {
            val: num,
            duration: 0.72,
            ease: 'power2.out',
            onUpdate: () => {
              el.textContent = decimals > 0 ? counter.val.toFixed(decimals) : String(Math.round(counter.val));
            },
          });
        });
      }

      const onVisibility = () => {
        ambientTweens.forEach((tw) => (document.hidden ? tw.pause() : tw.resume()));
        lottieInstances.forEach((anim) => (document.hidden ? anim.pause() : anim.play()));
      };
      document.addEventListener('visibilitychange', onVisibility);
      return () => document.removeEventListener('visibilitychange', onVisibility);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMotion);
  } else {
    initMotion();
  }
})();
