// assets/common.js

// 🔙 ย้อนกลับหน้าก่อน
function back() {
    window.history.back();
  }
  
  // 🔝 กลับขึ้นบนสุดของหน้า
  function scrollTopSmooth() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
  
  // 🔄 รีเฟรชหน้า
  function reloadPage() {
    location.reload();
  }
  
  // 🕐 แปลงวันที่เป็นเวลาท้องถิ่นอ่านง่าย
  function formatDateTimeLocal(isoString) {
    const d = new Date(isoString);
    return d.toLocaleString('th-TH', {
      year: 'numeric', month: 'short', day: 'numeric',
      hour: '2-digit', minute: '2-digit'
    });
  }
  
  // 📢 log แบบ debug เปิด/ปิดได้
  function logDebug(...args) {
    if (window.DEBUG_MODE) console.log(...args);
  }
  
  // ตั้งค่าสำหรับเปิดปิด debug
  window.DEBUG_MODE = true;
  