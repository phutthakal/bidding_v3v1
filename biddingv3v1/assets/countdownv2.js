// countdown.js (patch ป้องกันซ้อน interval)
(function () {
    function fmt(ms) {
      if (ms < 0) ms = 0;
      const s  = Math.floor(ms / 1000);
      const d  = Math.floor(s / 86400);
      const h  = Math.floor((s % 86400) / 3600);
      const m  = Math.floor((s % 3600) / 60);
      const ss = s % 60;
      const pad = n => n.toString().padStart(2, '0');
      if (d > 0) return `${d} วัน ${h}:${pad(m)}:${pad(ss)}`;
      if (h > 0) return `${h}:${pad(m)}:${pad(ss)}`;
      return `${m}:${pad(ss)}`;
    }
  
    function startCountdown(el) {
      // เคลียร์อันเก่าถ้ามี
      if (el.dataset.cdTmr) {
        clearInterval(Number(el.dataset.cdTmr));
        delete el.dataset.cdTmr;
      }
      const end = new Date(el.dataset.end); // ควรเป็น ISO8601
      function tick() {
        const left = end - new Date();
        el.textContent = fmt(left);
      }
      tick();
      const tmr = setInterval(tick, 1000);
      el.dataset.cdTmr = String(tmr);
    }
  
    function initCountdowns(root = document) {
      root.querySelectorAll('.countdown').forEach(startCountdown);
    }
  
    window.startCountdown = startCountdown;
    window.initCountdowns = initCountdowns;
  
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => initCountdowns());
    } else {
      initCountdowns();
    }
  })();
  