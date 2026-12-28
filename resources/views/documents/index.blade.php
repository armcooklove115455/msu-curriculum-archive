@extends($isWorkspace ? 'layouts.workspace' : 'layouts.public')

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
                        @if ($isWorkspace)
                            เอกสาร PDF ที่จัดเก็บไว้ในคลังกลาง และรายการหลักสูตรที่เชื่อมโยง
                        @else
                            ค้นหาและเรียกดูเอกสาร PDF พร้อมตรวจสอบหลักสูตรที่เชื่อมโยง
                        @endif
                    </p>
                </div>

                @if ($isWorkspace)
                    <button type="button" class="btn btn-msu-primary fw-semibold rounded-3 px-4 py-2 shadow-sm">
                        <i class="bi bi-plus-lg me-1"></i>
                        เพิ่มเอกสารใหม่
                    </button>
                @endif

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
                    @if ($isWorkspace)
                        เลือกเอกสารเพื่อเปิดอ่านและจัดการหลักสูตร
                    @else
                        เลือกเอกสารเพื่อดูรายละเอียดและหลักสูตรที่เชื่อมโยง
                    @endif
                </p>

            </section>

            {{-- Document Display Toggle --}}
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
            <section id="documentListPanel" class="flex-grow-1 overflow-auto">

                <div class="p-2">
                    <div id="documentGrid" class="row row-cols-1 row-cols-lg-2 g-3" style="max-width: 1225px;">

                        {{-- Document 1: ก.พ. --}}
                        <div class="col">
                            <article class="card document-card h-100 rounded-3">

                                <div class="card-body d-flex gap-3 p-3">

                                    <div class="bg-danger-subtle text-danger rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                        style="width: 44px; height: 44px;">
                                        <i class="bi bi-file-earmark-pdf fs-3"></i>
                                    </div>

                                    <div class="flex-grow-1 overflow-hidden">

                                        <h2 class="h6 fw-bold lh-sm mb-1 text-body">
                                            หนังสือแจ้งผลการรับรองหลักสูตรระดับปริญญาตรี
                                        </h2>

                                        <div class="small text-secondary text-truncate"
                                            title="หนังสือรับรองหลักสูตร_ฉบับที่_123.pdf">
                                            <i class="bi bi-paperclip me-1"></i>
                                            หนังสือรับรองหลักสูตร_ฉบับที่_123.pdf
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                            <span class="badge rounded-3 bg-warning-subtle text-warning-emphasis">
                                                ก.พ.
                                            </span>
                                            <span class="small text-secondary">อว 0605.2/1234</span>
                                            <span class="small text-secondary">18 พ.ย. 2569</span>
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                            <span class="badge rounded-3 bg-light text-secondary fw-normal">
                                                ศึกษาศาสตร์
                                            </span>
                                            <span class="badge rounded-3 bg-light text-secondary fw-normal">
                                                มนุษยศาสตร์และสังคมศาสตร์
                                            </span>
                                            <span class="badge rounded-3 bg-light text-secondary fw-normal">
                                                +1 คณะ
                                            </span>
                                        </div>

                                        <div
                                            class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mt-3 pt-2 border-top">

                                            <span
                                                class="badge rounded-3 bg-success-subtle text-success-emphasis align-self-center">
                                                <i class="bi bi-link-45deg me-1"></i>
                                                เชื่อมโยง 4 หลักสูตร
                                            </span>

                                            <button type="button" class="btn btn-sm btn-msu-secondary rounded-3"
                                                data-open-document="d1">
                                                เปิดรายละเอียด
                                            </button>

                                        </div>

                                    </div>

                                </div>

                            </article>
                        </div>

                        {{-- Document 2: ก.ค.ศ. --}}
                        <div class="col">
                            <article class="card document-card h-100 rounded-3">

                                <div class="card-body d-flex gap-3 p-3">

                                    <div class="bg-danger-subtle text-danger rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                        style="width: 44px; height: 44px;">
                                        <i class="bi bi-file-earmark-pdf fs-3"></i>
                                    </div>

                                    <div class="flex-grow-1 overflow-hidden">

                                        <h2 class="h6 fw-bold lh-sm mb-1 text-body">
                                            หนังสือรับรองคุณวุฒิและหลักสูตร
                                        </h2>

                                        <div class="small text-secondary text-truncate"
                                            title="หนังสือรับรองคุณวุฒิ_กคศ.pdf">
                                            <i class="bi bi-paperclip me-1"></i>
                                            หนังสือรับรองคุณวุฒิ_กคศ.pdf
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                            <span class="badge rounded-3 bg-primary-subtle text-primary-emphasis">
                                                ก.ค.ศ.
                                            </span>
                                            <span class="small text-secondary">ศธ 0206.5/987</span>
                                            <span class="small text-secondary">6 ต.ค. 2569</span>
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                            <span class="badge rounded-3 bg-light text-secondary fw-normal">
                                                ศึกษาศาสตร์
                                            </span>
                                            <span class="badge rounded-3 bg-light text-secondary fw-normal">
                                                มนุษยศาสตร์และสังคมศาสตร์
                                            </span>
                                        </div>

                                        <div
                                            class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mt-3 pt-2 border-top">

                                            <span
                                                class="badge rounded-3 bg-success-subtle text-success-emphasis align-self-center">
                                                <i class="bi bi-link-45deg me-1"></i>
                                                เชื่อมโยง 2 หลักสูตร
                                            </span>

                                            <button type="button" class="btn btn-sm btn-msu-secondary rounded-3"
                                                data-open-document="d2">
                                                เปิดรายละเอียด
                                            </button>

                                        </div>

                                    </div>

                                </div>

                            </article>
                        </div>

                        {{-- Document 3: รอเชื่อมโยง --}}
                        <div class="col">
                            <article class="card document-card h-100 rounded-3">

                                <div class="card-body d-flex gap-3 p-3">

                                    <div class="bg-danger-subtle text-danger rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                        style="width: 44px; height: 44px;">
                                        <i class="bi bi-file-earmark-pdf fs-3"></i>
                                    </div>

                                    <div class="flex-grow-1 overflow-hidden">

                                        <h2 class="h6 fw-bold lh-sm mb-1 text-body">
                                            หนังสือแจ้งผลการพิจารณาหลักสูตร
                                        </h2>

                                        <div class="small text-secondary text-truncate"
                                            title="หนังสือแจ้งผล_รอเชื่อมโยง.pdf">
                                            <i class="bi bi-paperclip me-1"></i>
                                            หนังสือแจ้งผล_รอเชื่อมโยง.pdf
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                            <span class="badge rounded-3 bg-secondary-subtle text-secondary-emphasis">
                                                อื่น ๆ
                                            </span>
                                            <span class="small text-secondary">มม 0100/456</span>
                                            <span class="small text-secondary">21 ก.ย. 2569</span>
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                            <span class="badge rounded-3 bg-light text-secondary fw-normal">
                                                รอเชื่อมโยงหลักสูตร
                                            </span>
                                        </div>

                                        <div
                                            class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mt-3 pt-2 border-top">

                                            <span
                                                class="badge rounded-3 bg-warning-subtle text-warning-emphasis align-self-center">
                                                ยังไม่เชื่อมโยง
                                            </span>

                                            <button type="button" class="btn btn-sm btn-msu-secondary rounded-3"
                                                data-open-document="d3">
                                                เปิดรายละเอียด
                                            </button>

                                        </div>

                                    </div>

                                </div>

                            </article>
                        </div>

                    </div>
                </div>



            </section>

        </div>

    </div>

@endsection