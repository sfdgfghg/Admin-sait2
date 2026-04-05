(function() {
  const canvas = document.createElement('canvas');
  canvas.className = 'fire-canvas';
  document.body.appendChild(canvas);
  const ctx = canvas.getContext('2d');

  function resize() {
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
  }
  resize();
  window.addEventListener('resize', resize);

  const particles = [];
  const MAX = 300;

  function getEdge() {
    const content = 1000;
    const free = Math.max(120, (canvas.width - content) / 2);
    return free;
  }

  function spawn(side) {
    const edge = getEdge();
    const x = side === 'left'
      ? Math.random() * edge
      : canvas.width - Math.random() * edge;
    return {
      x,
      y: -4,
      vx: (Math.random() - 0.5) * 0.3,
      vy: 0.6 + Math.random() * 1.4,
      r: 1.2 + Math.random() * 2.5,
      life: 1,
      decay: 0.003 + Math.random() * 0.006,
      hue: 10 + Math.random() * 30, // orange-red
    };
  }

  function tick() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // spawn new
    while (particles.length < MAX) {
      particles.push(spawn(Math.random() < 0.5 ? 'left' : 'right'));
    }

    for (let i = particles.length - 1; i >= 0; i--) {
      const p = particles[i];
      p.x += p.vx;
      p.y += p.vy;
      p.life -= p.decay;
      p.r *= 0.999;

      if (p.life <= 0 || p.y > canvas.height) {
        particles.splice(i, 1);
        continue;
      }

      const alpha = p.life * 0.8;
      const g = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r * 2);
      g.addColorStop(0, `hsla(${p.hue}, 100%, 65%, ${alpha})`);
      g.addColorStop(0.4, `hsla(${p.hue - 5}, 100%, 50%, ${alpha * 0.6})`);
      g.addColorStop(1, `hsla(${p.hue - 10}, 100%, 30%, 0)`);

      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r * 2, 0, Math.PI * 2);
      ctx.fillStyle = g;
      ctx.fill();

      // bright core
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r * 0.5, 0, Math.PI * 2);
      ctx.fillStyle = `hsla(40, 100%, 85%, ${alpha * 0.9})`;
      ctx.fill();
    }

    requestAnimationFrame(tick);
  }

  tick();
})();
