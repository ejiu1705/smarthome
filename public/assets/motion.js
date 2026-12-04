/**
 * SmartHome Motion Engine — GSAP 3 + ScrollTrigger + Lenis Smooth Scroll
 * Progressive enhancement: degrades gracefully when offline or reduced-motion is preferred.
 */
(() => {
  const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function initMotion() {
    const hasGsap = typeof window.gsap !== 'undefined';
    const hasScrollTrigger = typeof window.ScrollTrigger !== 'undefined';
    const hasLenis = typeof window.Lenis !== 'undefined';

    if (hasGsap && hasScrollTrigger) {
      window.gsap.registerPlugin(window.ScrollTrigger);
    }

    // 1. Lenis Smooth Scroll synced with GSAP ticker
    let lenis = null;
    if (hasLenis && !prefersReducedMotion) {
      lenis = new window.Lenis({
        duration: 1.05,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
        touchMultiplier: 1.4,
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

      // Smooth anchor navigation (#fitur, #cara-kerja, etc.)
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

    // 2. Sticky landing header polish + scroll progress bar
    const landingNav = document.querySelector('.landing-nav');
    const progressBar = document.getElementById('scrollProgress');
    const onScrollUI = () => {
      const y = window.scrollY || document.documentElement.scrollTop || 0;
      if (landingNav) landingNav.classList.toggle('is-scrolled', y > 24);
      if (progressBar) {
        const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        progressBar.style.transform = `scaleX(${Math.min(1, y / max)})`;
      }
    };
    window.addEventListener('scroll', onScrollUI, { passive: true });
    onScrollUI();

    // 3. Dismissible flash/toast banners
    document.querySelectorAll('.flash').forEach((flash) => {
      if (!flash.querySelector('.flash-close')) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'flash-close';
        btn.setAttribute('aria-label', 'Tutup notifikasi');
        btn.textContent = '×';
        btn.addEventListener('click', () => {
          if (hasGsap && !prefersReducedMotion) {
            window.gsap.to(flash, { opacity: 0, y: -8, height: 0, marginBottom: 0, paddingTop: 0, paddingBottom: 0, duration: 0.28, ease: 'power2.in', onComplete: () => flash.remove() });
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

    if (!hasGsap || prefersReducedMotion) return;
    const gsap = window.gsap;

    // 5. Landing Page Choreography
    if (document.body.classList.contains('landing-body')) {
      const heroTl = gsap.timeline({ defaults: { ease: 'power3.out' } });
      heroTl
        .from('.hero-copy .eyebrow', { y: 18, opacity: 0, duration: 0.55 })
        .from('.hero-copy h1', { y: 28, opacity: 0, duration: 0.7 }, '-=0.32')
        .from('.hero-copy .hero-lead', { y: 20, opacity: 0, duration: 0.58 }, '-=0.42')
        .from('.hero-copy .hero-actions > *', { y: 16, opacity: 0, stagger: 0.1, duration: 0.5 }, '-=0.35')
        .from('.hero-copy .hero-proof', { y: 14, opacity: 0, duration: 0.48 }, '-=0.3')
        .from('.phone-mock', { y: 42, opacity: 0, rotate: 9, scale: 0.94, duration: 0.85, ease: 'power3.out' }, '-=0.72')
        .from('.float-card', { y: 20, opacity: 0, scale: 0.92, stagger: 0.14, duration: 0.55 }, '-=0.45');

      // Gentle ambient float on floating cards & glow
      gsap.to('.float-card-one', { y: -8, duration: 2.8, repeat: -1, yoyo: true, ease: 'sine.inOut' });
      gsap.to('.float-card-two', { y: 9, duration: 3.2, repeat: -1, yoyo: true, ease: 'sine.inOut', delay: 0.4 });
      gsap.to('.device-glow', { scale: 1.08, opacity: 0.9, duration: 3.6, repeat: -1, yoyo: true, ease: 'sine.inOut' });

      // Subtle 3D tilt on desktop hero phone mockup
      const heroVisual = document.querySelector('.hero-visual');
      const phone = document.querySelector('.phone-mock');
      if (heroVisual && phone && window.matchMedia('(pointer: fine)').matches) {
        const rotX = gsap.quickTo(phone, 'rotationX', { duration: 0.5, ease: 'power2.out' });
        const rotY = gsap.quickTo(phone, 'rotationY', { duration: 0.5, ease: 'power2.out' });
        heroVisual.addEventListener('mousemove', (e) => {
          const rect = heroVisual.getBoundingClientRect();
          const nx = (e.clientX - rect.left) / rect.width - 0.5;
          const ny = (e.clientY - rect.top) / rect.height - 0.5;
          rotY(nx * 12);
          rotX(-ny * 10);
        });
        heroVisual.addEventListener('mouseleave', () => {
          rotX(0);
          rotY(0);
        });
      }

      if (hasScrollTrigger) {
        gsap.from('.section-heading > *', {
          y: 22,
          opacity: 0,
          stagger: 0.1,
          duration: 0.6,
          ease: 'power2.out',
          scrollTrigger: { trigger: '.feature-section', start: 'top 82%', once: true },
        });
        gsap.from('.feature-card', {
          y: 28,
          opacity: 0,
          stagger: 0.08,
          duration: 0.58,
          ease: 'power2.out',
          clearProps: 'transform',
          scrollTrigger: { trigger: '.feature-grid', start: 'top 84%', once: true },
        });
        gsap.from('.how-copy > *', {
          y: 22,
          opacity: 0,
          stagger: 0.1,
          duration: 0.6,
          ease: 'power2.out',
          scrollTrigger: { trigger: '.how-section', start: 'top 82%', once: true },
        });
        gsap.from('.step-row', {
          x: 24,
          opacity: 0,
          stagger: 0.12,
          duration: 0.55,
          ease: 'power2.out',
          scrollTrigger: { trigger: '.how-steps', start: 'top 84%', once: true },
        });
      }
    }

    // 6. Auth Pages Choreography
    if (document.body.classList.contains('auth-body')) {
      gsap.from('.auth-aside h1, .auth-aside p', { y: 20, opacity: 0, stagger: 0.1, duration: 0.6, ease: 'power3.out' });
      gsap.from('.auth-card', { y: 18, opacity: 0, duration: 0.58, ease: 'power3.out', delay: 0.08 });
    }

    // 7. Authenticated App Shell Choreography (snappy & never sluggish)
    if (document.body.classList.contains('app-body')) {
      gsap.from('.page-heading', { y: 12, opacity: 0, duration: 0.42, ease: 'power2.out' });

      const heroBlocks = document.querySelectorAll('.overview-card, .automation-hero, .debug-intro, .alert-banner, .demo-banner, .control-warning');
      if (heroBlocks.length) {
        gsap.from(heroBlocks, { y: 16, opacity: 0, stagger: 0.06, duration: 0.48, ease: 'power2.out', clearProps: 'transform' });
      }

      const cardGroups = [
        '.sensor-card',
        '.device-summary',
        '.control-card',
        '.rule-card',
        '.debug-stats > div',
        '.recovery-btn',
        '.diagnostic-card',
        '.history-card',
        '.profile-card',
      ];
      cardGroups.forEach((selector) => {
        const items = document.querySelectorAll(selector);
        if (!items.length) return;
        gsap.from(items, {
          y: 16,
          opacity: 0,
          stagger: Math.min(0.055, 0.3 / items.length),
          duration: 0.44,
          ease: 'power2.out',
          clearProps: 'transform',
        });
      });

      // Smooth count-up animation for numeric sensor metrics & debug stats
      document.querySelectorAll('.sensor-number > span, .debug-stats b').forEach((el) => {
        const raw = (el.textContent || '').trim();
        const num = parseFloat(raw);
        if (!Number.isFinite(num) || raw === '--' || raw === '—') return;
        const decimals = raw.includes('.') ? (raw.split('.')[1]?.length || 1) : 0;
        const counter = { val: 0 };
        gsap.to(counter, {
          val: num,
          duration: 0.85,
          ease: 'power2.out',
          onUpdate: () => {
            el.textContent = decimals > 0 ? counter.val.toFixed(decimals) : String(Math.round(counter.val));
          },
        });
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMotion);
  } else {
    initMotion();
  }
})();
