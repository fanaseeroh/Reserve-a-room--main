<?php
// เปิด error reporting ช่วย debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// เชื่อมต่อฐานข้อมูล
$host = "localhost";
$user = "root";       // หรือชื่อผู้ใช้ MySQL
$pass = "";           // ถ้ามีรหัสผ่านให้ใส่ตรงนี้
$db = "approvals_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("❌ การเชื่อมต่อฐานข้อมูลล้มเหลว: " . $conn->connect_error);
}

// รับค่าจากฟอร์ม
$name = $_POST['name'];
$phone = $_POST['phone'];
$status = $_POST['status'];

// จัดการไฟล์ PDF
$uploadDir = "uploads/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$pdfName = basename($_FILES["pdfFile"]["name"]);
$pdfPath = $uploadDir . time() . "_" . $pdfName;
$tmpName = $_FILES["pdfFile"]["tmp_name"];

if (move_uploaded_file($tmpName, $pdfPath)) {
    // บันทึกลง MySQL
    $stmt = $conn->prepare("INSERT INTO approvals (name, phone, pdf_path, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $phone, $pdfPath, $status);
    
    if ($stmt->execute()) {
        echo "✅ บันทึกข้อมูลสำเร็จ";
    } else {
        echo "❌ เกิดข้อผิดพลาด: " . $stmt->error;
    }
    $stmt->close();
} else {
    echo "❌ อัปโหลดไฟล์ล้มเหลว";
}

$conn->close();
?>
