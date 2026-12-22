<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>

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

                <div class="card-body p-4 position-relative overflow-hidden rounded-top-4 p-4 p-md-5">
                    <div class="login-header-pattern" aria-hidden="true"></div>

                    <div class="position-relative text-center mb-3">
                        <div class="login-header-icon mx-auto mb-4">
                            <i class="bi bi-shield-lock" aria-hidden="true"></i>
                        </div>

                        <h2 class="h3 fw-bold mb-2">เข้าสู่ระบบ</h2>

                    </div>
                    <div class="form-floating">
                        {{-- <form action="" method="get">

                            <label for="username" class="text-start"><strong>Username</strong></label>
                            <input type="email" name="uemail" class="rounded-pill form-control mb-2 mt-2"
                                placeholder="Username@gmail.com">
                            <label for="password" class="text-end"><strong>Password</strong></label>
                            <input type="password" name="upassword" class="rounded-pill form-control mt-2"
                                placeholder="Password">
                            <p class="text-end mt-1"><a href="{{ route('register') }}"
                                    class="text-decoration-none">สมัครสมาชิก</a></p>

                            <button class="btn btn-dark btn-lg w-100 mt-2 shadow-lg google-login-btn" type="submit">
                                <span class="google-login-content">
                                    <i class="bi bi-envelope google-login-icon" aria-hidden="true"></i>
                                    <span>เข้าสู่ระบบ</span>
                                </span>
                            </button>

                            <div class="d-flex align-items-center gap-3 my-4 text-secondary small ">
                                <hr class="flex-grow-1 my-0">
                                <span> or </span>
                                <hr class="flex-grow-1 my-0">
                            </div>

                            <button class="btn btn-white btn-lg w-100  mb-2 shadow-lg google-login-btn" type="submit">
                                <span class="google-login-content ">
                                    <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"
                                        class="google-login-icon">
                                        <path fill="#EA4335"
                                            d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z" />
                                        <path fill="#4285F4"
                                            d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z" />
                                        <path fill="#FBBC05"
                                            d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z" />
                                        <path fill="#34A853"
                                            d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z" />
                                    </svg>

                                    <span>เข้าสู่ระบบ</span>
                                </span>
                            </button>
                        </form> --}}

                        <form action="{{ route('login.store') }}" method="POST">
                            @csrf

                            <label for="email" class="text-start">
                                <strong>อีเมล</strong>
                            </label>
                            <input id="email" type="email" name="email"
                                class="rounded-pill form-control mb-2 mt-2 @error('email') is-invalid @enderror"
                                value="{{ old('email') }}" placeholder="name@example.com" autocomplete="email"
                                required>

                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <label for="password" class="text-start">
                                <strong>รหัสผ่าน</strong>
                            </label>
                            <input id="password" type="password" name="password" class="rounded-pill form-control mt-2"
                                placeholder="รหัสผ่าน" autocomplete="current-password" required>

                            <p class="text-end mt-1">
                                <a href="{{ route('register') }}" class="text-decoration-none">
                                    สมัครสมาชิก
                                </a>
                            </p>

                            <button class="btn btn-dark btn-lg w-100 mt-2 shadow-lg google-login-btn" type="submit">
                                <span class="google-login-content">
                                    <i class="bi bi-envelope google-login-icon" aria-hidden="true"></i>
                                    <span>เข้าสู่ระบบ</span>
                                </span>
                            </button>

                            <div class="d-flex align-items-center gap-3 my-4 text-secondary small ">
                                <hr class="flex-grow-1 my-0">
                                <span> or </span>
                                <hr class="flex-grow-1 my-0">
                            </div>

                            <button class="btn btn-white btn-lg w-100  mb-2 shadow-lg google-login-btn" type="submit">
                                <span class="google-login-content ">
                                    <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"
                                        class="google-login-icon">
                                        <path fill="#EA4335"
                                            d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z" />
                                        <path fill="#4285F4"
                                            d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z" />
                                        <path fill="#FBBC05"
                                            d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z" />
                                        <path fill="#34A853"
                                            d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z" />
                                    </svg>

                                    <span>เข้าสู่ระบบ</span>
                                </span>
                            </button>
                        </form>

                        <p class="small text-secondary text-center mb-0 mt-2">
                            การใช้งานระบบนี้สำหรับเจ้าหน้าที่ที่ได้รับอนุญาตเท่านั้น
                        </p>
                    </div>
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
