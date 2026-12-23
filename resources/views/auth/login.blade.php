@extends('layouts.app')

@section('title', 'เข้าสู่ระบบเจ้าหน้าที่')

@section('content')

    <div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">

        <div class="row justify-content-center w-100">

            <div class="col-12 col-sm-8 col-md-6 col-lg-4">

                <div class="card border-0 rounded-4 shadow-sm">

                    <div class="card-body p-4 p-md-5 text-center">

                        <h1 class="h4 fw-bold mb-2">
                            เข้าสู่ระบบเจ้าหน้าที่
                        </h1>

                        <p class="text-secondary mb-4">
                            ระบบคลังเอกสารรับรองหลักสูตร
                        </p>

                        <a href="{{ route('curricula.index') }}"
                            class="btn btn-warning text-dark fw-semibold rounded-3 w-100 py-2">
                            Login
                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>

@endsection