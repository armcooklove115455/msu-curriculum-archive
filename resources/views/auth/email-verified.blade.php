<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผลการยืนยันตัวตน</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-vh-100 d-flex align-items-center justify-content-center bg-light p-3">
    <div class="card shadow-lg rounded-4 p-4 text-center" style="max-width: 420px; width: 100%;">
        <h1 class="h4 fw-bold mb-2 {{ $success ? 'text-success' : 'text-danger' }}">
            {{ $success ? 'ยืนยันตัวตนสำเร็จ' : 'ไม่สามารถยืนยันตัวตนได้' }}
        </h1>
        <p class="text-secondary mb-0">{{ $message }}</p>
    </div>
</body>

</html>
