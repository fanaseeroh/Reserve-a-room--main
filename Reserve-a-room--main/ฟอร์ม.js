// POST ฟอร์มไปยัง backend
async function submitBooking(formData) {
  const response = await fetch('/api/bookings', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(formData)
  });
  const result = await response.json();
  if(result.success) {
    alert('ส่งคำขอสำเร็จ');
  } else {
    alert('ส่งคำขอไม่สำเร็จ: ' + result.message);
  }
}
