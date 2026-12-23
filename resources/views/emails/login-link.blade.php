<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ยืนยันการเข้าสู่ระบบ</title>
</head>

<body style="font-family: sans-serif; line-height: 1.6; color: #1f2937; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px;">
        <h2 style="margin-top: 0;">ยืนยันการเข้าสู่ระบบ</h2>
        <p>คุณได้ร้องขอเข้าสู่ระบบ <strong>ระบบสืบค้นเอกสารรับรองหลักสูตร</strong></p>
        <p>กรุณาคลิกปุ่มด้านล่างเพื่อเข้าสู่ระบบ (ลิงก์มีอายุ 15 นาที):</p>

        <p style="margin: 24px 0;">
            <a href="{{ $verifyUrl }}"
                style="display: inline-block; background-color: #111827; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: bold;">
                เข้าสู่ระบบ
            </a>
        </p>

        <p style="font-size: 13px; color: #6b7280;">
            หากคุณไม่ได้เป็นผู้ร้องขอ สามารถละเว้นอีเมลฉบับนี้ได้ทันที
        </p>
    </div>
</body>

</html>
