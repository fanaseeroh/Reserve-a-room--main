<?php
header('Content-Type: application/json; charset=utf-8');

// ตั้งโทเคนให้ยากพอสมควร แล้วใช้ค่านี้จากฝั่ง JS ด้วย
const ADMIN_TOKEN = 'CHANGE_ME_TO_A_STRONG_TOKEN';

if (($_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '') !== ADMIN_TOKEN) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'error'=>'unauthorized']);
  exit;
}

try {
  $raw = file_get_contents('php://input');
  $body = json_decode($raw, true) ?: [];

  // รองรับชื่อฟิลด์ทั้งแบบ smtp_* และ email/appPassword
  $user = $body['smtp_user'] ?? $body['email'] ?? '';
  $pass = $body['smtp_pass'] ?? $body['appPassword'] ?? '';
  $host = $body['smtp_host'] ?? 'smtp.gmail.com';
  $port = (int)($body['smtp_port'] ?? 587);
  $from = $body['from_name'] ?? 'Room Booking';

  if (!$user || !$pass) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'missing_fields']);
    exit;
  }

  $cfgPath = __DIR__ . '/mail_config.json';
  $cfg = [];
  if (is_file($cfgPath)) {
    $cfg = json_decode(file_get_contents($cfgPath), true) ?: [];
  }

  $cfg['smtp_user'] = $user;
  $cfg['smtp_pass'] = $pass;
  $cfg['smtp_host'] = $host;
  $cfg['smtp_port'] = $port;
  $cfg['from_name'] = $from;

  if (file_put_contents($cfgPath, json_encode($cfg, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
    throw new Exception('cannot_write_config');
  }

  echo json_encode(['ok'=>true, 'config'=>$cfg]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'server_error','detail'=>$e->getMessage()]);
}
