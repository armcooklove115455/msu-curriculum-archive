@extends('layouts.app')

@section('title', 'ยืนยันการเข้าสู่ระบบ')

@section('body')

    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-5">

        <div class="card border-0 shadow-sm rounded-4 w-100" style="max-width: 480px;">

            <div class="card-body p-4 p-md-5 text-center">

                <div class="mb-3">
                    <i class="bi bi-envelope-check display-3 text-success"></i>
                </div>

                <h1 class="h4 fw-bold mb-3">
                    ยืนยันการเข้าสู่ระบบ
                </h1>

                <p class="text-secondary mb-4">
                    กรุณากดปุ่มด้านล่างเพื่อยืนยันคำขอเข้าสู่ระบบ
                    ระบบจะนำคุณกลับไปยังหน้าที่ใช้ขอลิงก์เพื่อเข้าสู่ระบบอัตโนมัติ
                </p>

                <form action="{{ route('auth.email.confirm') }}" method="POST">
                    @csrf

                    <button type="submit" class="btn btn-dark btn-lg w-100">
                        ยืนยันการเข้าสู่ระบบ
                    </button>
                </form>

                <a href="{{ route('login') }}" class="btn btn-link mt-3 text-secondary">
                    ยกเลิก
                </a>

            </div>

        </div>

    </main>

@endsection