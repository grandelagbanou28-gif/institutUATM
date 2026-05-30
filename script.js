/* ═══════════════════════════════════════════════
   UATM GASA FORMATION — script.js
   ═══════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', () => {

  /* ─────────────────────────────────────
     1. NAVBAR — scroll + active + hamburger
  ───────────────────────────────────── */
  const navbar    = document.getElementById('navbar');
  const hamburger = document.getElementById('hamburger');
  const navLinks  = document.getElementById('navLinks');
  const allLinks  = document.querySelectorAll('.nav-link');

  window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 60);
    toggleBackTop();
  });

  hamburger.addEventListener('click', () => {
    hamburger.classList.toggle('open');
    navLinks.classList.toggle('open');
  });

  document.querySelectorAll('#navLinks a').forEach(a => {
    a.addEventListener('click', () => {
      hamburger.classList.remove('open');
      navLinks.classList.remove('open');
    });
  });

  /* Active nav link on scroll */
  const sections = document.querySelectorAll('section[id]');
  const navObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        allLinks.forEach(l => l.classList.remove('active'));
        const active = document.querySelector(`.nav-link[href="#${entry.target.id}"]`);
        if (active) active.classList.add('active');
      }
    });
  }, { threshold: .35 });
  sections.forEach(s => navObserver.observe(s));


  /* ─────────────────────────────────────
     2. HERO CANVAS — Particules dorées
  ───────────────────────────────────── */
  const canvas = document.getElementById('heroCanvas');
  const ctx    = canvas.getContext('2d');
  let W, H, particles = [];

  function resize() {
    W = canvas.width  = window.innerWidth;
    H = canvas.height = window.innerHeight;
  }
  resize();
  window.addEventListener('resize', resize);

  class Particle {
    constructor() { this.reset(); }
    reset() {
      this.x  = Math.random() * W;
      this.y  = Math.random() * H;
      this.r  = Math.random() * 1.8 + .4;
      this.vx = (Math.random() - .5) * .35;
      this.vy = (Math.random() - .5) * .35;
      this.a  = Math.random() * .55 + .1;
      this.da = (Math.random() - .5) * .003;
    }
    update() {
      this.x += this.vx; this.y += this.vy;
      this.a += this.da;
      if (this.a <= 0 || this.a >= .7) this.da *= -1;
      if (this.x < 0 || this.x > W || this.y < 0 || this.y > H) this.reset();
    }
    draw() {
      ctx.beginPath();
      ctx.arc(this.x, this.y, this.r, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(201,168,83,${this.a})`;
      ctx.fill();
    }
  }

  for (let i = 0; i < 90; i++) particles.push(new Particle());

  /* draw connection lines */
  function drawLines() {
    for (let i = 0; i < particles.length; i++) {
      for (let j = i + 1; j < particles.length; j++) {
        const dx = particles[i].x - particles[j].x;
        const dy = particles[i].y - particles[j].y;
        const d  = Math.sqrt(dx * dx + dy * dy);
        if (d < 110) {
          ctx.beginPath();
          ctx.moveTo(particles[i].x, particles[i].y);
          ctx.lineTo(particles[j].x, particles[j].y);
          ctx.strokeStyle = `rgba(201,168,83,${.08 * (1 - d / 110)})`;
          ctx.lineWidth   = .6;
          ctx.stroke();
        }
      }
    }
  }

  function animCanvas() {
    ctx.clearRect(0, 0, W, H);
    particles.forEach(p => { p.update(); p.draw(); });
    drawLines();
    requestAnimationFrame(animCanvas);
  }
  animCanvas();


  /* ─────────────────────────────────────
     3. FADE-UP — Hero content animation
  ───────────────────────────────────── */
  const fadeEls = document.querySelectorAll('.fade-up');
  setTimeout(() => {
    fadeEls.forEach((el, i) => {
      setTimeout(() => el.classList.add('visible'), i * 140);
    });
  }, 200);


  /* ─────────────────────────────────────
     4. SCROLL REVEAL — sections
  ───────────────────────────────────── */
  const revealObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        revealObserver.unobserve(entry.target);
      }
    });
  }, { threshold: .12, rootMargin: '0px 0px -50px 0px' });

  document.querySelectorAll('.reveal').forEach((el, i) => {
    el.style.transitionDelay = `${(i % 4) * 0.1}s`;
    revealObserver.observe(el);
  });


  /* ─────────────────────────────────────
     5. COUNTER ANIMATION
  ───────────────────────────────────── */
  const counters = document.querySelectorAll('.stat-num');
  let counted    = false;

  function runCounters() {
    counters.forEach(el => {
      const target = +el.dataset.target;
      const dur    = 1800;
      const step   = target / (dur / 16);
      let   current = 0;
      const interval = setInterval(() => {
        current += step;
        if (current >= target) { current = target; clearInterval(interval); }
        el.textContent = Math.floor(current).toLocaleString('fr-FR');
      }, 16);
    });
  }

  const heroObserver = new IntersectionObserver(entries => {
    if (entries[0].isIntersecting && !counted) {
      counted = true;
      runCounters();
    }
  }, { threshold: .3 });
  const heroStats = document.querySelector('.hero-stats');
  if (heroStats) heroObserver.observe(heroStats);


  /* ─────────────────────────────────────
     6. SMOOTH SCROLL — offset for navbar
  ───────────────────────────────────── */
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
      const target = document.querySelector(a.getAttribute('href'));
      if (!target) return;
      e.preventDefault();
      const navH   = document.getElementById('navbar').offsetHeight;
      const top    = target.getBoundingClientRect().top + window.scrollY - navH - 12;
      window.scrollTo({ top, behavior: 'smooth' });
    });
  });


  /* ─────────────────────────────────────
     7. BACK TO TOP
  ───────────────────────────────────── */
  const backTop = document.getElementById('backTop');
  function toggleBackTop() {
    backTop.classList.toggle('show', window.scrollY > 400);
  }
  backTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));


  /* ─────────────────────────────────────
     8. CONTACT FORM — AJAX vers contact.php
  ───────────────────────────────────── */
  const form      = document.getElementById('contactForm');
  const submitBtn = document.getElementById('submitBtn');
  const alertBox  = document.getElementById('formAlert');

  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      /* UI: loading state */
      submitBtn.querySelector('.btn-text').style.display    = 'none';
      submitBtn.querySelector('.btn-loading').style.display = 'inline-flex';
      submitBtn.disabled = true;
      alertBox.style.display = 'none';

      try {
        const data = new FormData(form);
        const res  = await fetch('contact.php', { method: 'POST', body: data });
        const json = await res.json();

        alertBox.style.display = 'block';
        if (json.success) {
          alertBox.className  = 'form-alert success';
          alertBox.innerHTML  = '<i class="fas fa-check-circle"></i> ' + json.message;
          form.reset();
        } else {
          alertBox.className = 'form-alert error';
          alertBox.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + json.message;
        }
      } catch (err) {
        alertBox.style.display = 'block';
        alertBox.className     = 'form-alert error';
        alertBox.innerHTML     = '<i class="fas fa-exclamation-circle"></i> Erreur de connexion. Veuillez réessayer ou nous contacter par WhatsApp.';
      }

      /* UI: restore button */
      submitBtn.querySelector('.btn-text').style.display    = 'inline-flex';
      submitBtn.querySelector('.btn-loading').style.display = 'none';
      submitBtn.disabled = false;

      /* Scroll alert into view */
      alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  }


  /* ─────────────────────────────────────
     9. IMAGE FALLBACK
  ───────────────────────────────────── */
  document.querySelectorAll('img').forEach(img => {
    img.addEventListener('error', function () {
      if (!this.dataset.fallback) {
        this.dataset.fallback = '1';
        const w = this.width  || 600;
        const h = this.height || 400;
        this.src = `https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=${w}&h=${h}&q=75&fit=crop`;
      }
    });
  });


  /* ─────────────────────────────────────
     10. NAVBAR CLOSE on outside click
  ───────────────────────────────────── */
  document.addEventListener('click', e => {
    if (!navbar.contains(e.target)) {
      hamburger.classList.remove('open');
      navLinks.classList.remove('open');
    }
  });

});