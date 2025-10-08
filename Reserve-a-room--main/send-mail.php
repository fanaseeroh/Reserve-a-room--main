<?php
header('Content-Type: application/json; charset=utf-8');

try {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true);
  if (!$data || empty($data['to']) || empty($data['subject'])) {
    http_response_code(400);
    echo json_encode(['ok'=>false, 'error'=>'invalid_payload']);
    exit;
  }

  // โหลดค่าจากไฟล์คอนฟิก (ตั้งพาธให้ตรงกับของคุณ)
  $cfgPath = __DIR__ . '/mail_config.json';  // แนะนำให้อยู่เหนือ web root ถ้าเป็นโปรดักชัน
  $cfg = [
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_user' => getenv('SMTP_USER') ?: '',
    'smtp_pass' => getenv('SMTP_PASS') ?: '',
    'from_name' => 'Room Booking',
  ];
  if (is_file($cfgPath)) {
    $j = json_decode(file_get_contents($cfgPath), true);
    if (is_array($j)) $cfg = array_merge($cfg, $j);
  }

  if (empty($cfg['smtp_user']) || empty($cfg['smtp_pass'])) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'smtp_not_configured']);
    exit;
  }

  require __DIR__ . '/vendor/autoload.php';
  $mail = new PHPMailer\PHPMailer\PHPMailer(true);

  $mail->isSMTP();
  $mail->Host       = $cfg['smtp_host'];
  $mail->SMTPAuth   = true;
  $mail->Username   = $cfg['smtp_user'];
  $mail->Password   = $cfg['smtp_pass'];
  $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; // ถ้าใช้ 465 -> ENCRYPTION_SMTPS
  $mail->Port       = (int)$cfg['smtp_port'];

  $mail->CharSet = 'UTF-8';
  $mail->setFrom($cfg['smtp_user'], $cfg['from_name']);
  $mail->addAddress($data['to']);
  if (!empty($data['reply_to'])) $mail->addReplyTo($data['reply_to']);

  $mail->Subject = $data['subject'];
  $html = $data['html'] ?? '';
  $text = $data['text'] ?? strip_tags($html);

  $mail->isHTML(true);
  $mail->Body    = $html ?: nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
  $mail->AltBody = $text;

  $mail->send();
  echo json_encode(['ok'=>true, 'message'=>'sent']);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false, 'error'=>'server_error', 'detail'=>$e->getMessage()]);
}
