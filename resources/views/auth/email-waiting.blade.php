<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รอการยืนยันตัวตน</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <main
        class="container-fluid min-vh-100 d-flex flex-column align-items-center justify-content-center p-3 p-md-4 bg-left-login">
        <div class="card w-100 rounded-4 shadow-lg border-0" style="max-width: 440px;">
            <div class="card-body p-4 p-md-5 position-relative overflow-hidden rounded-4 text-center">
                <div class="login-header-pattern" aria-hidden="true"></div>

                <div class="position-relative">
                    <div class="login-header-icon mx-auto mb-4">
                        <i class="bi bi-envelope-check fs-1" aria-hidden="true"></i>
                    </div>

                    <h1 class="h4 fw-bold mb-2">รอการยืนยันตัวตน</h1>

                    <p class="text-secondary small mb-3">
                        ระบบได้ส่งลิงก์ยืนยันตัวตนไปยังอีเมล<br>
                        <strong class="text-dark">{{ $email }}</strong>
                    </p>

                    <div id="status-box"
                        class="alert alert-warning bg-warning-subtle border-0 rounded-3 py-3 px-3 mb-4">
                        <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                            <span id="status-spinner" class="spinner-border spinner-border-sm text-dark" role="status"
                                aria-hidden="true"></span>
                            <span id="status-text" class="fw-semibold small text-dark">
                                กำลังรอคุณกดยืนยันจากอุปกรณ์อื่น...
                            </span>
                        </div>
                        <div class="small text-secondary">
                            ลิงก์มีอายุ 10 นาที (เหลือเวลา <span id="countdown">10:00</span>)
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="{{ route('login') }}" class="btn btn-outline-dark rounded-pill">
                            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                            กลับไปหน้าเข้าสู่ระบบ / ส่งอีเมลใหม่
                        </a>
                    </div>

                    <p class="small text-secondary mb-0 mt-3">
                        เมื่อกดปุ่ม <strong>ยืนยันการเข้าสู่ระบบ</strong> ในอีเมลแล้ว<br>
                        หน้านี้จะเข้าสู่ระบบให้อัตโนมัติทันที
                    </p>
                </div>
            </div>
        </div>

        <div class="small text-dark text-center mt-4 rounded-pill bg-light bg-opacity-75 px-3 py-2">
            © มหาวิทยาลัยมหาสารคาม · Mahasarakham University
        </div>
    </main>

    <script>
        (function() {
            const statusUrl = @json(route('email.status'));
            const loginUrl = @json(route('login'));

            const statusBox = document.getElementById('status-box');
            const statusSpinner = document.getElementById('status-spinner');
            const statusText = document.getElementById('status-text');
            const countdownEl = document.getElementById('countdown');

            let remainingSeconds = 10 * 60;
            let stopped = false;

            const countdownTimer = setInterval(() => {
                if (stopped) {
                    return;
                }
                remainingSeconds = Math.max(0, remainingSeconds - 1);
                const mins = String(Math.floor(remainingSeconds / 60)).padStart(2, '0');
                const secs = String(remainingSeconds % 60).padStart(2, '0');
                countdownEl.textContent = `${mins}:${secs}`;
            }, 1000);

            function showExpired() {
                stopped = true;
                clearInterval(countdownTimer);
                statusSpinner.classList.add('d-none');
                statusBox.className = 'alert alert-danger border-0 rounded-3 py-3 px-3 mb-4';
                statusText.textContent = 'คำขอยืนยันตัวตนหมดอายุ กำลังพากลับหน้าเข้าสู่ระบบ...';

                setTimeout(() => {
                    window.location.href = loginUrl;
                }, 1500);
            }

            async function pollStatus() {
                if (stopped) {
                    return;
                }

                try {
                    const response = await fetch(statusUrl, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }

                    const data = await response.json();

                    if (data.status === 'approved' && data.redirect) {
                        stopped = true;
                        clearInterval(countdownTimer);
                        statusSpinner.classList.add('d-none');
                        statusBox.className = 'alert alert-success border-0 rounded-3 py-3 px-3 mb-4';
                        statusText.textContent = 'ยืนยันตัวตนสำเร็จ! กำลังเข้าสู่ระบบ...';
                        window.location.href = data.redirect;
                        return;
                    }

                    if (data.status === 'expired') {
                        showExpired();
                        return;
                    }
                } catch (error) {
                    // ข้ามรอบที่เครือข่ายสะดุดชั่วคราว แล้วลองใหม่ในรอบถัดไป
                }

                if (!stopped) {
                    setTimeout(pollStatus, 2500);
                }
            }

            setTimeout(pollStatus, 2500);
        })();
    </script>
</body>

</html>
