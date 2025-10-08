const express = require('express');
const { PDFDocument, rgb, StandardFonts } = require('pdf-lib');
const fs = require('fs');
const bodyParser = require('body-parser');
const path = require('path');

const app = express();
const PORT = 3000;

app.use(bodyParser.urlencoded({ extended: false }));
app.use(bodyParser.json());

// ✅ ตรงนี้: ตรวจสอบและสร้างโฟลเดอร์ output ถ้ายังไม่มี
const outputPath = path.join(__dirname, 'output');
if (!fs.existsSync(outputPath)) {
  fs.mkdirSync(outputPath);
}

app.get('/', (req, res) => {
  res.sendFile(path.join(__dirname, '/form.html'));
});

app.post('/generate-pdf', async (req, res) => {
  // ... โค้ดสร้าง PDF ...
});

app.listen(PORT, () => {
  console.log(`Server is running on http://localhost:${PORT}`);
});
