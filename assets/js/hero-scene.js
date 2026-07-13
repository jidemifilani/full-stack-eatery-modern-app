'use strict';
/* ================================================================
   AKURE DELIGHT EATERY — 3D Hero Scene
   Canvas-rendered: orbiting food particles, chef, glow, steam, parallax
   ================================================================ */
(function () {

  const FOODS = ['🍛','🥐','🍕','🌯','🍜','🎂','🍲','🫓','🍳','🥩','🍹','🥗','🍔','🌮'];
  const PRIMARY   = '#e63946';
  const SECONDARY = '#f4a261';

  function lerp(a, b, t) { return a + (b - a) * t; }

  class HeroScene {
    constructor(canvas) {
      this.c   = canvas;
      this.ctx = canvas.getContext('2d');
      this.t   = 0;
      this.mx  = 0; this.tMx = 0;  // target & smoothed mouse
      this.my  = 0; this.tMy = 0;
      this.W   = 0; this.H = 0;
      this.cx  = 0; this.cy = 0;   // chef centre
      this.orbiters  = [];
      this.particles = [];
      this.dpr = Math.min(window.devicePixelRatio || 1, 2);

      this._resize();
      this._buildOrbiters();
      this._buildParticles();

      window.addEventListener('resize',    () => this._resize(),         { passive: true });
      window.addEventListener('mousemove', e  => this._onMouse(e),       { passive: true });
      window.addEventListener('touchmove', e  => this._onTouch(e),       { passive: true });

      this._raf = requestAnimationFrame(() => this._loop());
    }

    _resize() {
      const el = this.c.parentElement;
      const w  = el.offsetWidth;
      const h  = el.offsetHeight || Math.round(window.innerHeight * 0.9);
      this.W   = w;
      this.H   = h;
      this.c.width  = Math.round(w  * this.dpr);
      this.c.height = Math.round(h  * this.dpr);
      this.c.style.width  = w  + 'px';
      this.c.style.height = h  + 'px';
      this.ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);
      /* Chef sits on the right 2/3 of the width on desktop, centred on mobile */
      this.cx = w > 900 ? w * 0.68 : w * 0.5;
      this.cy = h * 0.48;
      this._buildOrbiters();
    }

    _onMouse(e) {
      this.tMx = (e.clientX / this.W - 0.5) * 2;
      this.tMy = (e.clientY / this.H - 0.5) * 2;
    }
    _onTouch(e) {
      if (!e.touches[0]) return;
      this.tMx = (e.touches[0].clientX / this.W - 0.5) * 2;
      this.tMy = (e.touches[0].clientY / this.H - 0.5) * 2;
    }

    /* ── Orbiters ─────────────────────────────────────────────── */
    _buildOrbiters() {
      const isMobile = this.W < 768;
      const count    = isMobile ? 8 : 16;
      this.orbiters  = [];
      for (let i = 0; i < count; i++) {
        const layer  = i % 3;        // 0 back, 1 mid, 2 front
        const radius = isMobile
          ? 80  + layer * 50 + Math.random() * 40
          : 130 + layer * 65 + Math.random() * 60;
        this.orbiters.push({
          emoji:  FOODS[i % FOODS.length],
          angle:  (i / count) * Math.PI * 2 + Math.random() * 0.3,
          radius,
          tilt:   0.30 + layer * 0.05,           // Y squash → 3D tilt
          speed:  (0.003 + Math.random() * 0.004) * (i % 2 ? 1 : -1),
          wobPh:  Math.random() * Math.PI * 2,
          wobSpd: 0.012 + Math.random() * 0.018,
          baseS:  isMobile ? 16 + layer * 8 : 22 + layer * 12,
          layer,
        });
      }
    }

    /* ── Particles ────────────────────────────────────────────── */
    _buildParticles() {
      const count = this.W < 768 ? 40 : 80;
      this.particles = [];
      for (let i = 0; i < count; i++) this.particles.push(this._mkParticle(true));
    }
    _mkParticle(spread) {
      return {
        x:  Math.random() * this.W,
        y:  spread ? Math.random() * this.H : this.H + 4,
        vx: (Math.random() - 0.5) * 0.5,
        vy: -(0.35 + Math.random() * 0.9),
        r:  0.6 + Math.random() * 2.2,
        a:  spread ? Math.random() * 0.6 : 0.4 + Math.random() * 0.5,
        hue: Math.random() > 0.55 ? 24 : 350,  // orange or red
      };
    }

    /* ── Draw calls ───────────────────────────────────────────── */
    _drawBg() {
      const g = this.ctx.createLinearGradient(0, 0, this.W, this.H);
      g.addColorStop(0,   '#0b0913');
      g.addColorStop(0.5, '#180a0d');
      g.addColorStop(1,   '#200c0f');
      this.ctx.fillStyle = g;
      this.ctx.fillRect(0, 0, this.W, this.H);
    }

    _drawGlow() {
      const cx  = this.cx + this.mx * 22;
      const cy  = this.cy + this.my * 14;
      const pls = 1 + Math.sin(this.t * 1.4) * 0.07;

      // Wide ambient
      let g = this.ctx.createRadialGradient(cx, cy, 40, cx, cy, 340 * pls);
      g.addColorStop(0,   'rgba(244,162,97,0.24)');
      g.addColorStop(0.5, 'rgba(230,57,70,0.10)');
      g.addColorStop(1,   'rgba(0,0,0,0)');
      this.ctx.fillStyle = g;
      this.ctx.fillRect(0, 0, this.W, this.H);

      // Inner hot glow
      g = this.ctx.createRadialGradient(cx, cy, 0, cx, cy, 160);
      g.addColorStop(0,   'rgba(255,160,60,0.18)');
      g.addColorStop(1,   'rgba(0,0,0,0)');
      this.ctx.fillStyle = g;
      this.ctx.fillRect(0, 0, this.W, this.H);
    }

    _drawFloorRings() {
      const ctx = this.ctx;
      const cx  = this.cx + this.mx * 16;
      const cy  = this.cy + this.my * 10;
      for (let i = 0; i < 4; i++) {
        const ph = this.t * 0.7 + i * (Math.PI / 2);
        const r  = 90 + i * 50 + Math.sin(ph) * 10;
        const al = 0.055 + Math.sin(ph + 1) * 0.025;
        ctx.save();
        ctx.translate(cx, cy);
        ctx.scale(1, 0.32);
        ctx.strokeStyle = `rgba(244,162,97,${al})`;
        ctx.lineWidth   = 1.2;
        ctx.beginPath();
        ctx.arc(0, 0, r, 0, Math.PI * 2);
        ctx.stroke();
        ctx.restore();
      }
    }

    _drawOrbiters() {
      const ctx  = this.ctx;
      const sorted = [...this.orbiters].sort((a, b) => Math.sin(a.angle) - Math.sin(b.angle));

      sorted.forEach(o => {
        o.angle += o.speed;
        o.wobPh += o.wobSpd;

        /* 3-D projection */
        const sinA = Math.sin(o.angle);
        const fov  = 520;
        const zD   = sinA * o.radius * o.tilt; // virtual depth
        const per  = fov / (fov + zD + 180);

        const px = this.cx + Math.cos(o.angle) * o.radius * per + this.mx * 28 * (1 - o.layer / 3);
        const py = this.cy + zD * per
                   + Math.sin(o.wobPh) * 16
                   + this.my * 20 * (1 - o.layer / 3);

        const sz = o.baseS * per;
        const al = 0.35 + per * 0.65;

        // drop shadow
        ctx.save();
        ctx.globalAlpha = al * 0.35;
        ctx.filter      = 'blur(4px)';
        ctx.font        = `${sz}px serif`;
        ctx.textAlign   = 'center';
        ctx.textBaseline= 'middle';
        ctx.fillStyle   = 'rgba(0,0,0,0.7)';
        ctx.fillText(o.emoji, px + 3, py + 4);
        ctx.restore();

        // item
        ctx.save();
        ctx.globalAlpha = al;
        ctx.font        = `${sz}px serif`;
        ctx.textAlign   = 'center';
        ctx.textBaseline= 'middle';
        ctx.fillText(o.emoji, px, py);
        ctx.restore();
      });
    }

    _drawChef() {
      const ctx = this.ctx;
      const cx  = this.cx + this.mx * 14;
      const cy  = this.cy + this.my * 9 + Math.sin(this.t * 0.55) * 9;
      const sz  = Math.min(this.W * (this.W < 768 ? 0.28 : 0.21), 230);

      // shadow
      ctx.save();
      ctx.globalAlpha = 0.28;
      ctx.filter      = 'blur(20px)';
      ctx.font        = `${sz}px serif`;
      ctx.textAlign   = 'center';
      ctx.textBaseline= 'middle';
      ctx.fillStyle   = '#000';
      ctx.fillText('👨‍🍳', cx + 14, cy + 20);
      ctx.restore();

      // chef
      ctx.save();
      ctx.globalAlpha = 0.93;
      ctx.font        = `${sz}px serif`;
      ctx.textAlign   = 'center';
      ctx.textBaseline= 'middle';
      ctx.fillText('👨‍🍳', cx, cy);
      ctx.restore();

      // plate underneath — gentle float
      const plateSz = sz * 0.32;
      const plateY  = cy + sz * 0.5 + Math.sin(this.t * 0.8) * 5;
      ctx.save();
      ctx.globalAlpha = 0.55;
      ctx.font        = `${plateSz}px serif`;
      ctx.textAlign   = 'center';
      ctx.textBaseline= 'middle';
      ctx.fillText('🍽️', cx, plateY);
      ctx.restore();
    }

    _drawSteam() {
      const ctx = this.ctx;
      const cx  = this.cx + this.mx * 14;
      const cy  = this.cy + this.my * 9;
      const sz  = Math.min(this.W * 0.21, 230);

      for (let i = 0; i < 3; i++) {
        const ph  = this.t * 1.3 + i * 1.3;
        const xOff = Math.sin(ph) * 18 + (i - 1) * 28;
        const yTop = cy - sz * 0.38;
        const al   = (0.05 + Math.sin(ph * 0.6) * 0.025);

        ctx.save();
        ctx.globalAlpha = al;
        ctx.strokeStyle = SECONDARY;
        ctx.lineWidth   = 14 + i * 4;
        ctx.lineCap     = 'round';
        ctx.filter      = 'blur(10px)';
        ctx.beginPath();
        ctx.moveTo(cx + xOff, yTop);
        ctx.bezierCurveTo(cx + xOff + 20, yTop - 35,
                          cx + xOff - 20, yTop - 70,
                          cx + xOff,      yTop - 110);
        ctx.stroke();
        ctx.restore();
      }
    }

    _drawParticles() {
      const ctx = this.ctx;
      this.particles.forEach(p => {
        p.x += p.vx; p.y += p.vy; p.a -= 0.0022;
        if (p.y < -8 || p.a <= 0) Object.assign(p, this._mkParticle(false));
        ctx.save();
        ctx.globalAlpha = Math.max(0, p.a);
        ctx.fillStyle   = `hsl(${p.hue},88%,64%)`;
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
      });
    }

    _drawSparkles() {
      /* Occasional sparkles near the chef */
      const ctx = this.ctx;
      const t   = this.t;
      for (let i = 0; i < 6; i++) {
        const ph  = t * 2.5 + i * (Math.PI * 2 / 6);
        const r   = 90 + i * 22;
        const x   = this.cx + Math.cos(ph) * r * 0.5 + this.mx * 12;
        const y   = this.cy + Math.sin(ph) * r * 0.25 + this.my * 8;
        const al  = Math.max(0, Math.sin(ph * 3) * 0.7);
        ctx.save();
        ctx.globalAlpha = al;
        ctx.fillStyle   = i % 2 ? PRIMARY : SECONDARY;
        ctx.beginPath();
        ctx.arc(x, y, 2 + Math.sin(ph * 2) * 1.5, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
      }
    }

    /* ── Main loop ────────────────────────────────────────────── */
    _loop() {
      this.t  += 0.016;
      this.mx  = lerp(this.mx, this.tMx, 0.06);
      this.my  = lerp(this.my, this.tMy, 0.06);

      const ctx = this.ctx;
      ctx.clearRect(0, 0, this.W, this.H);

      this._drawBg();
      this._drawGlow();
      this._drawParticles();
      this._drawFloorRings();
      this._drawOrbiters();
      this._drawSteam();
      this._drawSparkles();
      this._drawChef();

      this._raf = requestAnimationFrame(() => this._loop());
    }
  }

  /* ── Boot ─────────────────────────────────────────────────── */
  function boot() {
    const canvas = document.getElementById('heroCanvas');
    if (!canvas) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    window.__heroScene = new HeroScene(canvas);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
