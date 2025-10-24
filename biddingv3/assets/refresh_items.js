// assets/refresh_items.js (เฉพาะส่วนสำคัญ)
(function () {
  // const PARAMS = new URLSearchParams(location.search);
  // const ROOM_ID = PARAMS.get('room_id'); // จะได้ "3","4","5",...
  // const API = ROOM_ID ? `services/get_items.php?room_id=${encodeURIComponent(ROOM_ID)}`: 'services/get_items.php';
  const ROOM_ID = new URLSearchParams(location.search).get('room_id');
  const API = `services/get_items.php?room_id=${encodeURIComponent(ROOM_ID)}`;
  const INTERVAL_MS = 5000;
  const $ = (s) => document.querySelector(s);

  function snapshotInputs(scope){ /* เหมือนเดิม */ }
  function restoreInputs(scope,m){ /* เหมือนเดิม */ }
  function setText(el,v){ if(el){ const s=String(v??''); if(el.textContent!==s) el.textContent=s; } }
  function statusClass(s){ return String(s).toLowerCase()==='open' ? 'status open' : 'status closed'; }
  function formatPrice(v){ const n=Number(v); return Number.isNaN(n)? String(v): n.toLocaleString('th-TH',{maximumFractionDigits:0}); }

  function createRow(item){

    const itemId = String(item.id);
    const slug   = item.slug ? encodeURIComponent(item.slug) : null; // ถ้ามี slug
    const detailUrl = slug
    ? `item_detail.php?slug=${slug}`
    : `item_detail.php?id=${encodeURIComponent(itemId)}`;

    // ฐานราคาสำหรับคำนวณ: ใช้ my_last_bid ถ้ามี ไม่งั้นใช้ starting_price
    const basePrice = (typeof item.my_last_bid === 'number' && item.my_last_bid > 0)
      ? Number(item.my_last_bid)
      : Number(item.starting_price || 0);
  
    const tr = document.createElement('tr');
    tr.dataset.id = String(item.id);
    tr.innerHTML = `

      <!-- คอลัมน์อันดับของฉัน -->
      <td class="my-rank">
        <span data-role="my-rank-label">อันดับของฉัน: —</span>
      </td>

      <td class="id"></td>
      <td class="title"></td>
      <td class="price_unit">
        <span class="starting_price"></span>
        <span class="unit"></span>
      </td>
      <td class="quantity_unit1">
        <span class="quantity"></span>
        <span class="unit1"></span>
      </td>
      <td class="end"><span class="countdown" data-end=""></span></td>
      <td class="status"></td>

      <!-- คอลัมน์ลิงก์รายละเอียด -->
      <td class="detail">
        <a href="${detailUrl}" class="detail-link" title="ดูรายละเอียดสินค้า">ดูรายละเอียด</a>
        <!-- ถ้าอยากให้เปิดแท็บใหม่ ใส่ target และ rel -->
        <!-- <a href="${detailUrl}" target="_blank" rel="noopener" class="detail-link">รายละเอียด ↗</a> -->
      </td>

      <td class="bidcell">
        <form class="bid-form" action="services/place_bid.php" method="post" autocomplete="off">
          <input type="hidden" name="item_id" value="${item.id}">
          <div class="bid-inputs" style="display:flex; flex-direction:column; gap:.25rem;">
            <div>
              <label style="margin-right:.5rem;">% ลดจากราคาของคุณ</label>
              <input type="number" name="discount_percent" step="0.01" min="0.01"
                     placeholder="%"
                     inputmode="decimal"
                     data-role="discount-percent"
                     style="width: 120px;">

              <!-- เปลี่ยน calc-price → เป็น input ที่ส่งขึ้น server ชื่อ bid_price -->
              <label style="margin-right:.5rem;">ราคาหลังลด</label>
              <input type="number" name="bid_price" step="0.01" min="0"
                     inputmode="decimal"
                     data-role="bid-price"
                     style="width: 160px;">
            </div>
          </div>
          <button type="submit">Bid</button>
        </form>
      </td>
    `;
  
    // เติมข้อมูลบนหน้าจอ
    // const basePriceEl = tr.querySelector('.base-price'); 
    // <small class="calc">
    //   ราคาฐาน: <b class="base-price"></b>
    // </small>
    const pctInput    = tr.querySelector('input[data-role="discount-percent"]');
    const bidInput    = tr.querySelector('input[data-role="bid-price"]');
    
    // basePriceEl.textContent = Number(basePrice).toLocaleString();
  
    // ตั้งค่าเริ่มต้น: รอบแรกให้ bid = basePrice (ราคาเปิด) ตามกติกา
    const PRICE_TICK = 1.0; // ปัดขั้นเป็น 1 บาท (ปรับเป็น 0.01 ถ้าต้องการสตางค์)
    const roundToTick = (v) => {
      if (PRICE_TICK > 0) return Math.floor(v / PRICE_TICK) * PRICE_TICK;
      return v;
    };
  
    const setBid = (val) => {
      const v = (isFinite(val) && val > 0) ? roundToTick(val) : roundToTick(basePrice);
      bidInput.value = Number(v).toFixed(PRICE_TICK >= 1 ? 0 : 2);
    };
  
    const recompute = () => {
      const p = parseFloat(pctInput.value);
      if (!isFinite(p) || p <= 0) {
        // ถ้ายังไม่ใส่ % → ใช้ฐานราคาเป็น bid
        setBid(basePrice);
        return;
      }
      const calc = basePrice * (1 - (p / 100));
      setBid(calc);
    };
  
    // เหตุการณ์คำนวณใหม่เมื่อกรอก %
    pctInput.addEventListener('input', recompute);
  
    // ค่าเริ่มต้น
    setBid(basePrice);
    
    // เรียกดึงอันดับของฉัน
    const labelEl = tr.querySelector('[data-role="my-rank-label"]');
    fetchMyRank(itemId, labelEl);

    return tr;
  }
  
  function fetchMyRank(itemId, labelEl){
    if (!labelEl) return;
  
    fetch('services/get_my_rank.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
      body: new URLSearchParams({ item_id: String(itemId) }),
      credentials: 'same-origin'
    })
    .then(r => r.json())
    .then(data => {
      if (!data || data.ok !== true) {
        labelEl.textContent = 'อันดับของฉัน: —';
        return;
      }
      if (!data.has_my_bid) {
        labelEl.textContent = 'อันดับของฉัน: — (ยังไม่บิด)';
        return;
      }
      // แสดง #อันดับ / คู่แข่งทั้งหมด
      const total = (typeof data.total_competitors === 'number') ? data.total_competitors : null;
      const tail  = total ? ` / ${total}` : '';
      labelEl.textContent = `อันดับของฉัน: #${data.my_rank}${tail}`;
    })
    .catch(() => {
      labelEl.textContent = 'อันดับของฉัน: —';
    });
  }

  function updateRow(tr, item){
    console.log(item); // ตามคำขอ

    setText(tr.querySelector('.id'), item.id);
    setText(tr.querySelector('.title'), item.title);
    const priceEl  = tr.querySelector('.price_unit .starting_price');
    if (priceEl) priceEl.textContent = formatPrice(item.starting_price);
    const unitEl   = tr.querySelector('.price_unit .unit');
    if (unitEl)  unitEl.textContent  = item.unit ? ` ${item.unit}` : '';
    const quantityEl = tr.querySelector('.quantity_unit1 .quantity');
    if (quantityEl) quantityEl.textContent = formatPrice(item.quantity);
    const unit1El = tr.querySelector('.quantity_unit1 .unit1');
    if (unit1El)  unit1El.textContent  = item.unit1 ? ` ${item.unit1}` : '';

    // ⏱️ อัปเดต countdown
    const cd = tr.querySelector('.end .countdown');
    if (cd) {
      // ใส่ค่าใหม่เสมอ แล้วค่อย restart timer ผ่าน initCountdowns
      cd.dataset.end = item.end_at; // ควรเป็นรูปแบบ "2025-10-22T16:30:00+07:00" หรือ "YYYY-MM-DD HH:mm:ss" ที่ parse ได้
    }

    const st = tr.querySelector('.status');
    if (st) {
      st.className = statusClass(item.status);
      setText(st, item.status);
    }
    if (item.min_decrement != null) {
      setText(tr.querySelector('.bidcell .muted'), `ต้องลดขั้นต่ำ ≥ ${formatPrice(item.min_decrement)}`);
    }
  }

  async function refreshItems(){
    const tbody = $('#itemsTbody');
    if(!tbody) return;

    const snap = snapshotInputs(tbody);

    let res, raw;
    try{
      res = await fetch(API, { cache: 'no-store' });
      raw = await res.text();
      if(!res.ok) throw new Error(`HTTP ${res.status}: ${raw}`);
      const data = JSON.parse(raw);
      if(!data || data.ok!==true || !Array.isArray(data.items)) throw new Error('Bad payload');

      const keep = new Set();
      data.items.forEach(item=>{
        let tr = tbody.querySelector(`tr[data-id="${item.id}"]`);
        if(!tr){ tr = createRow(item); tbody.appendChild(tr); }
        updateRow(tr, item);
        keep.add(String(item.id));
      });
      tbody.querySelectorAll('tr[data-id]').forEach(tr=>{
        if(!keep.has(tr.dataset.id)) tr.remove();
      });

      // 🔁 เรียก initCountdowns เฉพาะใน tbody เพื่อตั้ง/รีสตาร์ต timer ให้ element ที่เพิ่งอัปเดต
      if (window.initCountdowns) window.initCountdowns(tbody);

      restoreInputs(tbody, snap);
    }catch(err){
      console.error('[refresh_items] error:', err, 'raw=', raw);
    }
  }

  document.addEventListener('DOMContentLoaded', ()=>{
    refreshItems();
    setInterval(refreshItems, INTERVAL_MS);
    const btn = document.getElementById('btnRefresh');
    if (btn) btn.addEventListener('click', refreshItems);
  });
})();
