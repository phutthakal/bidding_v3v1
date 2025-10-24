// js/countdown.js
(function () {
  // จัดรูปแบบเวลาเหลือ: d วัน h:mm:ss / h:mm:ss / m:ss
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
    const end = new Date(el.dataset.end); // data-end ควรเป็น ISO8601
    let tmr;
    function tick() {
      const left = end - new Date();
      el.textContent = fmt(left);
    }
    tmr = setInterval(tick, 1000);
    tick();
  }

  function initCountdowns(root = document) {
    root.querySelectorAll('.countdown').forEach(startCountdown);
  }

  // เปิดให้เรียกใช้นอกไฟล์ได้ เช่น เวลาโหลด DOM ใหม่แบบ AJAX
  window.startCountdown = startCountdown;
  window.initCountdowns = initCountdowns;

  // เริ่มทำงานอัตโนมัติเมื่อ DOM โหลด (เพราะใช้ defer ในหน้า HTML)
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initCountdowns());
  } else {
    initCountdowns();
  }
})();
