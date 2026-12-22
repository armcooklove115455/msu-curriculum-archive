<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <main
        class="container-fluid min-vh-100 d-flex flex-column flex-md-row
             justify-content-center align-items-stretch p-3 p-md-4 bg-left-login">


        <!-- ฝั่งซ้าย -->
        <section
            class="col-12 col-md-6 min-vh-0 min-vh-md-100
                    d-block flex-column position-relative overflow-hidden
                    p-4 p-md-5 bg-white bg-opacity-75 rounded-4 align-items-center"
            style="max-height: 950px;">

            <!-- แบรนด์ -->
            <header class="position-relative d-flex align-items-center gap-3 ms-lg-4 ">

                <div><img src="{{ Vite::asset('resources/images/001Logo MSU CI-07.png') }}"
                        style="width: auto; height: 100px;">
                </div>
            </header>

            <!-- ข้อความหลัก -->
            <div class="position-relative my-auto py-5 ms-lg-4">
                <div class="border-start border-5 border-warning-subtle ps-4 mb-4 login-intro">
                    <h1 class="display-3 fw-bold lh-sm mb-3 ">
                        ระบบสืบค้น<br>
                        <span class="text-warning">เอกสารรับรอง<br>หลักสูตร</span>
                    </h1>

                    <p class="fs-5 text-dark mb-0 "
                        style="max-width: 28rem; text-shadow: 1px 1px 1px rgba(0, 0, 0, 0.3);">
                        ค้นหา ตรวจสอบ และจัดการเอกสารรับรองหลักสูตร ก.พ. และ ก.ค.ศ.
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <span class="badge rounded-pill bg-dark bg-opacity-75 text-white px-3 py-2">
                        ค้นหาเอกสาร
                    </span>
                    <span class="badge rounded-pill bg-dark bg-opacity-75 text-white px-3 py-2">
                        ตรวจสอบหลักสูตร
                    </span>
                    <span class="badge rounded-pill bg-dark bg-opacity-75 text-white px-3 py-2">
                        จัดการข้อมูล
                    </span>
                </div>
            </div>

            <!-- ส่วนท้าย -->
            <footer class="position-relative border-top border-dark border-opacity-25 pt-3 ms-lg-4">
                <div class="small fw-medium">
                    กองทะเบียนและประมวลผล
                </div>
                <div class="small text-dark opacity-75">
                    มหาวิทยาลัยมหาสารคาม
                </div>
            </footer>

        </section>

        <!-- ฝั่งขวา -->
        <section
            class="col-12 col-md-6 min-vh-0 min-vh-md-100
                    d-flex flex-column align-items-center justify-content-center
                    p-3 p-md-4 ">
            <div class="card w-100 rounded-4 shadow-lg" style="max-width: 420px; min-width:350px;">

                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h1 class="h3 fw-bold mb-2">สมัครสมาชิก</h1>
                        <p class="text-secondary mb-0">กรอกข้อมูลเพื่อสร้างบัญชีผู้ใช้งาน</p>
                    </div>

                    <form method="POST" action="{{ route('register.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="name" class="form-label"><strong>ชื่อ-นามสกุล</strong></label>
                            <input id="name" name="name" type="text"
                                class="form-control rounded-pill @error('name') is-invalid @enderror"
                                value="{{ old('name') }}" autocomplete="name" placeholder="ชื่อ-นามสกุล" required
                                autofocus>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label"><strong>อีเมล</strong></label>
                            <input id="email" name="email" type="email"
                                class="form-control rounded-pill @error('email') is-invalid @enderror"
                                value="{{ old('email') }}" autocomplete="email" placeholder="อีเมล" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label"><strong>รหัสผ่าน (อย่างน้อย 8
                                    ตัวอักษร)</strong></label>
                            <input id="password" name="password" type="password"
                                class="form-control rounded-pill @error('password') is-invalid @enderror"
                                autocomplete="new-password" placeholder="รหัสผ่าน" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation"
                                class="form-label"><strong>ยืนยันรหัสผ่าน</strong></label>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                class="form-control rounded-pill" autocomplete="new-password" placeholder="รหัสผ่าน"
                                required>
                        </div>

                        <button type="submit"
                            class="btn btn-dark btn-lg w-100 rounded-pill google-login-btn">สมัครสมาชิก</button>
                    </form>

                    <p class="text-center mt-4 mb-0">
                        มีบัญชีแล้ว? <a href="{{ url('/') }}" class="text-decoration-none">เข้าสู่ระบบ</a>
                    </p>
                </div>

            </div>
            <div
                class="small text-secondary text-center mt-4 rounded-pill bg-light bg-opacity-75 text-dark px-3 py-2 d-none d-md-block">
                © มหาวิทยาลัยมหาสารคาม · Mahasarakham University
            </div>
            {{-- </form> --}}

        </section>



    </main>
    <script src="assets/js/login.js"></script>
</body>

</html>
