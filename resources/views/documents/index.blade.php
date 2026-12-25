@extends('layouts.workspace')

@section('title', 'คลังเอกสาร')

@section('content')

    <div class="container-fluid px-4 py-4 flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0;">

        <div class="d-flex flex-column gap-3 flex-grow-1 overflow-hidden" style="min-height: 0;">

            {{-- Page Header --}}
            <header
                class="page-heading d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 flex-shrink-0">

                <div class="d-flex flex-column gap-2">
                    <h1 class="h3 fw-bold mb-0">คลังเอกสาร</h1>
                    <p class="mb-0" style="color: var(--msu-muted);">
                        เอกสาร PDF ที่จัดเก็บไว้ในคลังกลาง และรายการหลักสูตรที่เชื่อมโยง
                    </p>
                </div>

                <button type="button" class="btn btn-msu-primary fw-semibold rounded-3 px-4 py-2 shadow-sm">
                    <i class="bi bi-plus-lg me-1"></i>
                    เพิ่มเอกสารใหม่
                </button>

            </header>

            {{-- Search & Filter Bar --}}
            <section class="card border rounded-3 flex-shrink-0">

                <div class="card-body p-2">
                    <div id="documentFilters" role="search" aria-label="ค้นหาและกรองเอกสาร"
                        class="d-flex flex-column flex-md-row gap-2">

                        {{-- Search Input --}}
                        <div class="input-group flex-grow-1">
                            <span class="input-group-text bg-white border-end-0 rounded-start-3">
                                <i class="bi bi-search" style="color: #9E9D94"></i>
                            </span>

                            <input type="search" id="documentSearch" name="search"
                                class="form-control border-start-0 rounded-end-3 ps-0"
                                placeholder="ค้นหาชื่อหนังสือ เลขที่หนังสือ หรือชื่อไฟล์..." autocomplete="off"
                                aria-label="ค้นหาเอกสาร">
                        </div>

                        {{-- Document Category Filter --}}
                        <select id="documentCategory" name="category" class="form-select rounded-3 w-auto py-2"
                            style="min-width: 180px; color: var(--msu-ink-2);" aria-label="กรองตามประเภทเอกสาร">

                            <option value="">เอกสารทุกประเภท</option>
                            <option value="gp">ก.พ.</option>
                            <option value="kks">ก.ค.ศ.</option>
                            <option value="other">อื่น ๆ</option>

                        </select>

                        {{-- Document Link State Filter --}}
                        <select id="documentLinkState" name="link_state" class="form-select rounded-3 w-auto py-2"
                            style="min-width: 180px; color: var(--msu-ink-2);" aria-label="กรองตามสถานะการเชื่อมโยง">

                            <option value="">ทุกสถานะ</option>
                            <option value="linked">เชื่อมโยงแล้ว</option>
                            <option value="unlinked">ยังไม่เชื่อมโยง</option>

                        </select>

                    </div>
                </div>

            </section>

            {{-- Results Summary Bar --}}
            <section
                class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-1 px-1 flex-shrink-0">

                <h6 class="mb-0 fw-bold" style="color: var(--msu-text-bold);" aria-live="polite" aria-atomic="true">

                    <span data-document-result-count>413</span> รายการ

                </h6>

                <p class="mb-0 small" style="color: var(--msu-muted);">
                    เลือกเอกสารเพื่อเปิดอ่านและจัดการหลักสูตร
                </p>

            </section>

            {{-- Document display --}}
            <section>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div class="btn-group btn-group-sm" role="group" aria-label="รูปแบบการแสดงเอกสาร">
                        <button class="btn btn-dark active" type="button" data-view-mode="list">
                            <i class="bi bi-grid me-1"></i> รายการเอกสาร
                        </button>
                        <button class="btn btn-outline-secondary" type="button" data-view-mode="faculty">
                            <i class="bi bi-folder me-1"></i>
                            เรียกดูตามคณะ
                        </button>
                    </div>
                </div>

            </section>

            {{-- Document list panel --}}
            <section>

                

            </section>

        </div>

    </div>

@endsection