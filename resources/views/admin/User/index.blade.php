@extends('layouts.workspace')

@section('title', 'จัดการผู้ใช้งาน')

@section('content')

    {{-- main layout --}}
    <div class="container-fluid px-4 py-4 flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0;">

        <div class="d-flex flex-column gap-3 flex-grow-1 overflow-hidden" style="min-height: 0;">
            <header
                class="page-heading d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 flex-shrink-0">

                {{-- Heading section --}}
                <div class="d-flex flex-column gap-2">
                    <h1 class="h3 fw-bold mb-0">จัดการผู้ใช้งาน</h1>
                    <p class="mb-0" style="color: var(--msu-muted);">
                        ผู้ใช้งานและสิทธิ์ของระบบ
                    </p>
                </div>
            </header>

            {{-- button insert data user --}}
            <section>
                <div class="text-end">
                    <button class="btn btn-msu-primary fw-semibold rounded-3 px-4 py-2 shadow-sm">
                        <i class="bi bi-plus-lg me-1"></i> เพิ่มปุ่มผู้ใช้ใหม่
                    </button>
                </div>
            </section>

            {{-- table user data --}}

            <section class="flex-grow-1 d-flex flex-column overflow-hidden">
                <div class="rounded-3 overflow-auto sha-sm border" style="min-height: 530px;">
                    <table class="table table-striped table-hover mb-0">
                        {{-- header table --}}
                        <thead class="table-dark">
                            <tr>
                                <th>รหัส</th>
                                <th>ชื่อผู้ใช้</th>
                                <th>บทบาท</th>
                                <th>สถานะ</th>
                                <th>จัดการ</th>
                            </tr>
                        </thead>

                        {{-- detai user --}}
                        <tbody>
                            @forelse ($users ?? [] as $user)
                                <tr>
                                    <td>{{ $user->id }}</td>
                                    <td>
                                        <div class="fw-bold">
                                            {{ $user->name }}
                                        </div>
                                        <small>
                                            {{ $user->email }}
                                        </small>

                                    </td>
                                    <td>
                                        @php
                                            $role = $user->role ?? 'user';
                                        @endphp
                                        @if ($role === 'admin')
                                            <span
                                                class="badge rounded-pill text-bg-primary mt-2  px-3 py-2">ผู้ดูแลระบบ</span>
                                        @else
                                            <span
                                                class="badge rounded-pill text-bg-secondary mt-2  px-3 py-2">ผู้ใช้งานทั่วไป</span>
                                        @endif

                                    </td>
                                    <td>
                                        @php
                                            $isActive = $user->is_active ?? true;
                                        @endphp
                                        @if ($isActive)
                                            <span
                                                class="badge rounded-pill text-bg-success mt-2 px-3 py-2">ใช้งานอยู่</span>
                                        @else
                                            <span
                                                class="badge rounded-pill text-bg-danger mt-2 px-3 py-2">ระงับการใช้งาน</span>
                                        @endif
                                    </td>
                                    <td>
                                        <button class="btn btn-outline-warning">
                                            แก้ไข
                                        </button>
                                        <button class="btn btn-outline-danger">
                                            ลบ
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                {{-- No data --}}
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div
                                            class="d-flex flex-column align-items-center justify-content-center gap-2 py-3">
                                            <div class="fw-bold" style="color: var(--msu-text-bold);">
                                                ไม่พบข้อมูลผู้ใช้งาน
                                            </div>
                                            <div class="small" style="color: var(--msu-muted);">
                                                ยังไม่มีผู้ใช้งานในระบบ หรือยังไม่ได้ส่งข้อมูลเข้ามาแสดงผล
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </div>

@endsection
