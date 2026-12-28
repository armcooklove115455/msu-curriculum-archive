@extends('layouts.workspace')

@section('title', 'ตรวจสอบข้อมูล')

@section('content')
    <div class="container-fluid px-4 py-4 flex-grow-1 d-flex flex-column overflow-y-auto" style="min-height: 0;">

        <div class="d-flex flex-column gap-3 flex-grow-1" style="min-height: 0;">

            <header
                class="page-heading d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 flex-shrink-0">

                {{-- Heading section --}}
                <div class="d-flex flex-column gap-2">
                    <h1 class="h3 fw-bold mb-0">ตรวจสอบและแก้ไขข้อมูล</h1>
                    <p class="mb-0" style="color: var(--msu-muted);">
                        ตรวจหารายการที่น่าสงสัย โดยไม่แก้ไขข้อมูลต้นฉบับอัตโนมัติ
                    </p>
                </div>
            </header>

            {{-- button section top --}}
            <div class="container">
                <div class="text-end">
                    <button class="btn btn-msu-secondary fw-semibold rounded-3 px-4 py-2 shadow-sm">
                        <i class="bi bi-arrow-clockwise"></i> อ่าน Excel ใหม่
                    </button>
                </div>
            </div>

            <section class="card rounded-3 flex-shrink-0">
                <div class="card-body bg-warning bg-opacity-10 border border-warning rounded-3">
                    <span><strong>การจัดเก็บข้อมูลต้นแบบ</strong> การเพิ่ม แก้ไข และลบหลักสูตรเก็บใน Browser นี้
                        ไม่ได้เขียนกลับไฟล์ Excel · เมื่อกด “อ่าน Excel ใหม่” ข้อมูลหลักสูตรใน Browser
                        จะถูกแทนด้วยข้อมูลล่าสุดจาก Excel</span>
                </div>
            </section>

            {{-- Summary Card --}}
            <section>
                <div class="row row-cols-1  row-cols-xl-5 g-3">
                    <div class="col">
                        <div class="h-100 rounded-3 border bg-light p-3 shadow-sm">
                            <div class="h4 fw-bold mb-2">Number</div>
                            <p class="mb-0">ข้อมูลไม่ครบ</p>
                        </div>
                    </div>

                    <div class="col">
                        <div class="h-100 rounded-3 border bg-light p-3 shadow-sm">
                            <div class="h4 fw-bold mb-2">Number</div>
                            <p class="mb-0">อาจซ้ำ</p>
                        </div>
                    </div>

                    <div class="col">
                        <div class="h-100 rounded-3 border bg-light p-3 shadow-sm">
                            <div class="h4 fw-bold mb-2">Number</div>
                            <p class="mb-0">ระดับปริญญา</p>
                        </div>
                    </div>

                    <div class="col">
                        <div class="h-100 rounded-3 border bg-light p-3 shadow-sm">
                            <div class="h4 fw-bold mb-2">Number</div>
                            <p class="mb-0">download ไม่มี URL</p>
                        </div>
                    </div>

                    <div class="col">
                        <div class="h-100 rounded-3 border bg-light p-3 shadow-sm">
                            <div class="h4 fw-bold mb-2">Number</div>
                            <p class="mb-0">URL ผิดรูปแบบ</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Various items --}}
            <section class="card border shadow rounded-4 flex-grow-1" style="min-height: 0;">

                <div class="card-body bg-white rounded-4">

                    <div class="d-flex align-items-center">
                        <div>
                            <strong>รายการที่ควรตรวจสอบ</strong>
                            <small>เลือกแก้ไขทีละรายการหลังตรวจสอบกับเอกสารหลักฐาน</small>
                        </div>
                        <div class="ms-auto">
                            <select name="" id="" class="form-select">
                                <option selected>ปัญหาทั้งหมด</option>
                                <option value="1">ข้อมูลหลักสูตรไม่ครบ</option>
                                <option value="2">อาจเป็นรายการซ้ำ</option>
                                <option value="3">มีข้อความ Dowlond แต่ไม่มีลิงก์</option>
                                <option value="3">ลิงก์เอกสารผิดรูปแบบ</option>
                            </select>
                        </div>
                    </div>

                    <hr>
                    <colgroup>
                        <col style="width: 6%;"> {{-- ลำดับ --}}
                        <col style="width: 26%;"> {{-- รายละเอียด --}}
                        <col style="width: 10%;"> {{-- สถานะ --}}
                        <col style="width: 10%;"> {{-- ปุ่มตรวจสอบ --}}
                    </colgroup>



                </div>
            </section>


        </div>
    </div>
@endsection
