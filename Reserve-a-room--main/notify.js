// notify.js
(function(){
  // สร้าง URL ไปยัง send-mail.php แบบปลอดภัยจาก path ปัจจุบัน
  const MAIL_ENDPOINT = new URL('send-mail.php', location.href.replace(/[^/]+$/, '')).toString();

  async function postJSON(url, body){
    const res  = await fetch(url, {
      method:'POST',
      headers:{ 'Content-Type':'application/json;charset=utf-8' },
      body: JSON.stringify(body)
    });
    // พยายามอ่าน JSON ถ้าไม่ได้ ให้คืนค่าเปล่า
    const data = await res.json().catch(()=> ({}));
    return { ok: res.ok, status: res.status, ...data };
  }

  function formatDateTime(iso){
    if(!iso) return '-';
    try{
      return new Date(iso).toLocaleString('th-TH', { hour12:false });
    }catch(e){ return String(iso); }
  }

  // ฟังก์ชันหลักที่ฝั่ง Admin เรียก
  async function sendDecision(toEmail, payload){
    // payload: { name, email, phone, roomLabel, start, end, status, reason? }
    const subject =
      payload.status === 'approved'
        ? 'ผลการอนุมัติจองห้อง: อนุมัติ'
        : 'ผลการอนุมัติจองห้อง: ไม่อนุมัติ';

    const lines = [
      `เรียนคุณ ${payload.name || 'ผู้จอง'},`,
      '',
      `สถานะคำขอจองห้อง: ${payload.status === 'approved' ? 'อนุมัติ ✅' : 'ไม่อนุมัติ ❌'}`,
      `ห้อง: ${payload.roomLabel || '-'}`,
      `เริ่ม: ${formatDateTime(payload.start)} `,
      `สิ้นสุด: ${formatDateTime(payload.end)} `,
    ];
    if (payload.status !== 'approved' && payload.reason){
      lines.push(`เหตุผล: ${payload.reason}`);
    }
    lines.push('', 'ขอบคุณครับ');

    const textBody = lines.join('\n');

    // คุณสามารถปรับ HTML ให้สวยขึ้นได้
    const htmlBody = `
      <div style="font-family:system-ui,Segoe UI,Arial,sans-serif;line-height:1.6">
        <p>เรียนคุณ ${escapeHtml(payload.name || 'ผู้จอง')}</p>
        <p><strong>สถานะคำขอจองห้อง:</strong> ${payload.status === 'approved' ? 'อนุมัติ ✅' : 'ไม่อนุมัติ ❌'}</p>
        <ul>
          <li><strong>ห้อง:</strong> ${escapeHtml(payload.roomLabel || '-')}</li>
          <li><strong>เริ่ม:</strong> ${escapeHtml(formatDateTime(payload.start))}</li>
          <li><strong>สิ้นสุด:</strong> ${escapeHtml(formatDateTime(payload.end))}</li>
        </ul>
        ${payload.status !== 'approved' && payload.reason
          ? `<p><strong>เหตุผล:</strong> ${escapeHtml(payload.reason)}</p>`
          : ''}
        <p>ขอบคุณครับ</p>
      </div>
    `;

    // เรียก backend
    return postJSON(MAIL_ENDPOINT, {
      to: toEmail,
      subject,
      text: textBody,
      html: htmlBody
    });
  }

  function escapeHtml(s){
    return String(s ?? '')
      .replace(/&/g,'&amp;').replace(/</g,'&lt;')
      .replace(/>/g,'&gt;').replace(/"/g,'&quot;')
      .replace(/'/g,'&#39;');
  }

  // expose
  window.Notify = { sendDecision };
})();
