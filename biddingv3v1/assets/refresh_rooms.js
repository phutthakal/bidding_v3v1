// assets/refresh_rooms.js
function escapeHtml(s){
  return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

async function refreshRooms(){
  const container = document.getElementById('rooms-list');
  if(!container){
    console.error('[refreshRooms] ไม่พบ #rooms-list ใน DOM');
    return;
  }

  let res, raw;
  try{
    res = await fetch('services/get_rooms.php', { cache: 'no-store' });
  }catch(fetchErr){
    console.error('[refreshRooms] fetch ล้มเหลว:', fetchErr);
    return;
  }

  try{
    // บางที PHP มี warning ทำให้ JSON พัง → อ่านเป็น text ก่อน
    raw = await res.text();
    if(!res.ok){
      console.error('[refreshRooms] HTTP not OK', res.status, raw);
      return;
    }
    const data = JSON.parse(raw);

    // ดูข้อมูล 1 ครั้งพอ (ไม่ต้อง log ซ้ำในแต่ละการ์ด)
    console.log('[refreshRooms] payload:', data);

    if(!data || data.ok !== true || !Array.isArray(data.rooms)){
      console.error('[refreshRooms] รูปแบบข้อมูลไม่ถูกต้อง:', data);
      return;
    }

    // วาดใหม่
    container.innerHTML = '';
    data.rooms.forEach(r => {
      const card = document.createElement('div');
      card.className = 'card';
      const id = escapeHtml(r.id ?? '');
      const title = escapeHtml(r.title ?? '');
      const start = escapeHtml(r.start_at ?? '');
      const end   = escapeHtml(r.end_at ?? '');
      const status= escapeHtml(r.status ?? '');
      const created = escapeHtml(r.created_at ?? '');

      card.innerHTML = `
        <h3><b>Room Number: ${id}</b></h3>
        <h4><b>Room name: ${title}</b></h4><br>
        Start date: ${start} | End date: ${end} | Status: <span>${status}</span><br>
        <small style="color:#666">Created when: ${created}</small><br>
        <a class="btn" href="items.php?room_id=${r.id}">Enter the room</a>
        `;
      container.appendChild(card);
    });

  }catch(parseErr){
    console.error('[refreshRooms] parse JSON พัง:', parseErr, ' raw =', raw);
  }
}

// ให้รันหลัง DOM พร้อม
document.addEventListener('DOMContentLoaded', () => {
  refreshRooms();
  setInterval(refreshRooms, 10000); // 10 วินาที
});
