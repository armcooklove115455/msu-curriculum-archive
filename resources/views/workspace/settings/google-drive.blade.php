
@extends('layouts.workspace')

@section('title', 'ตั้งค่า Google Drive')

@section('content')

    <div class="container-fluid px-4 py-4 flex-grow-1 overflow-auto">

        <header class="mb-4">
            <h1 class="h3 fw-bold mb-2">ตั้งค่า Google Drive</h1>
            <p class="text-secondary mb-0">
                จัดการบัญชี Google Drive กลางที่ระบบใช้จัดเก็บเอกสาร
            </p>
        </header>

        {{-- Flash Messages --}}
        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('status') }}

                <button type="button" class="btn-close"
                    data-bs-dismiss="alert" aria-label="ปิด">
                </button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}

                <button type="button" class="btn-close"
                    data-bs-dismiss="alert" aria-label="ปิด">
                </button>
            </div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                {{ session('warning') }}

                <button type="button" class="btn-close"
                    data-bs-dismiss="alert" aria-label="ปิด">
                </button>
            </div>
        @endif

        <div class="row g-4">

            {{-- Connection Information --}}
            <div class="col-12 col-xl-8">

                <section class="card border rounded-3 h-100">

                    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                        <h2 class="h6 fw-bold mb-0">บัญชี Google Drive กลาง</h2>

                        @if ($connection)
                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                เชื่อมต่อแล้ว
                            </span>
                        @else
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">
                                ยังไม่เชื่อมต่อ
                            </span>
                        @endif
                    </div>

                    <div class="card-body p-4">

                        @if ($connection)

                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 52px; height: 52px;">
                                    <i class="bi bi-google fs-3"></i>
                                </div>

                                <div class="overflow-hidden">
                                    <div class="fw-semibold text-break">
                                        {{ $connection->account_email }}
                                    </div>

                                    <div class="small text-secondary">
                                        บัญชีที่ระบบใช้เชื่อมต่อ Google Drive
                                    </div>
                                </div>
                            </div>

                            <dl class="row mb-4">

                                <dt class="col-sm-4 text-secondary fw-normal">
                                    วันที่เชื่อมต่อ
                                </dt>
                                <dd class="col-sm-8">
                                    {{ $connection->connected_at?->format('d/m/Y H:i:s') ?? '-' }}
                                </dd>

                                <dt class="col-sm-4 text-secondary fw-normal">
                                    ตรวจสอบล่าสุด
                                </dt>
                                <dd class="col-sm-8">
                                    {{ $connection->last_verified_at?->format('d/m/Y H:i:s') ?? '-' }}
                                </dd>

                                <dt class="col-sm-4 text-secondary fw-normal">
                                    โฟลเดอร์จัดเก็บ
                                </dt>
                                <dd class="col-sm-8">
                                    @if ($connection->selected_folder_id)
                                        <div class="fw-semibold">
                                            <i class="bi bi-folder-fill text-warning me-1"></i>
                                            {{ $connection->selected_folder_name }}
                                        </div>

                                        <code class="small text-secondary text-break">
                                            {{ $connection->selected_folder_id }}
                                        </code>
                                    @else
                                        <span class="text-secondary">
                                            ยังไม่ได้เลือกโฟลเดอร์
                                        </span>
                                    @endif
                                </dd>

                            </dl>

                            <hr>

                            <div class="d-flex flex-wrap gap-2">

                                @if ($pickerConfigured)
                                    <button
                                        type="button"
                                        id="google-drive-select-folder"
                                        class="btn btn-outline-primary rounded-3"
                                        data-token-url="{{ route('workspace.settings.google-drive.picker-token') }}"
                                        data-folder-save-url="{{ route('workspace.settings.google-drive.folder.update') }}"
                                        data-csrf-token="{{ csrf_token() }}">

                                        <i class="bi bi-folder2-open me-1"></i>
                                        {{ $connection->selected_folder_id ? 'เปลี่ยนโฟลเดอร์' : 'เลือกโฟลเดอร์' }}

                                    </button>
                                @else
                                    <button type="button" class="btn btn-outline-secondary rounded-3" disabled>
                                        <i class="bi bi-folder2-open me-1"></i>
                                        เลือกโฟลเดอร์
                                    </button>
                                @endif

                                <form method="POST"
                                    action="{{ route('workspace.settings.google-drive.test') }}">
                                    @csrf

                                    <button type="submit" class="btn btn-outline-success rounded-3">
                                        <i class="bi bi-plug me-1"></i>
                                        ทดสอบการเชื่อมต่อ
                                    </button>
                                </form>

                                <form method="POST"
                                    action="{{ route('workspace.settings.google-drive.disconnect') }}">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger rounded-3">
                                        <i class="bi bi-x-circle me-1"></i>
                                        ตัดการเชื่อมต่อ
                                    </button>
                                </form>

                            </div>

                            @if (! $pickerConfigured)
                                <div class="alert alert-warning mt-3 mb-0">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    ยังไม่ได้ตั้งค่า Google Picker API Key และ Project Number
                                </div>
                            @endif

                        @else

                            <div class="text-center py-5">

                                <div class="rounded-circle bg-light text-secondary d-inline-flex align-items-center justify-content-center mb-3"
                                    style="width: 76px; height: 76px;">
                                    <i class="bi bi-cloud-slash fs-1"></i>
                                </div>

                                <h3 class="h5 fw-bold">
                                    ยังไม่มีบัญชี Google Drive กลาง
                                </h3>

                                <p class="text-secondary mx-auto mb-4" style="max-width: 480px;">
                                    กรุณาเชื่อมต่อบัญชี Google Drive ที่ระบบจะใช้จัดเก็บเอกสาร
                                    การเชื่อมต่อนี้ทำโดย IT Administrator เท่านั้น
                                </p>

                                <a href="{{ route('workspace.settings.google-drive.connect') }}"
                                    class="btn btn-primary rounded-3 px-4">
                                    <i class="bi bi-google me-2"></i>
                                    เชื่อมต่อ Google Drive
                                </a>

                            </div>

                        @endif

                    </div>

                </section>

            </div>

            {{-- Information --}}
            <div class="col-12 col-xl-4">

                <section class="card border rounded-3">

                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">
                            <i class="bi bi-info-circle text-primary me-2"></i>
                            ข้อมูลการเชื่อมต่อ
                        </h2>
                    </div>

                    <div class="card-body">

                        <p class="small text-secondary">
                            ระบบใช้บัญชี Google Drive กลางเพียงบัญชีเดียว
                            สำหรับจัดเก็บไฟล์เอกสารของเจ้าหน้าที่ทุกคน
                        </p>

                        <hr>

                        <div class="mb-3">
                            <div class="small fw-semibold mb-1">
                                ผู้ใช้งาน
                            </div>
                            <div class="small text-secondary">
                                IT Administrator เป็นผู้เชื่อมต่อและจัดการบัญชีกลาง
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="small fw-semibold mb-1">
                                การจัดเก็บ Token
                            </div>
                            <div class="small text-secondary">
                                Refresh Token ถูกเข้ารหัสก่อนบันทึกในฐานข้อมูล
                            </div>
                        </div>

                        <div>
                            <div class="small fw-semibold mb-1">
                                สิทธิ์ที่ร้องขอ
                            </div>
                            <div class="small text-secondary">
                                Google Drive File Scope (drive.file)
                            </div>
                        </div>

                    </div>

                </section>

            </div>

        </div>

    </div>

@endsection
