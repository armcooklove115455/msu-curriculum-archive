import { Offcanvas } from 'bootstrap';

const workspaceSidebar = document.querySelector('#workspaceSidebar');
const sidebarToggleButton = document.querySelector('[data-sidebar-toggle]');

const desktopBreakpoint = window.matchMedia('(min-width: 992px)');

if (workspaceSidebar && sidebarToggleButton) {

    // อัปเดตสถานะปุ่มตามขนาดหน้าจอและสถานะ Sidebar
    const syncToggleState = () => {

        const isDesktop = desktopBreakpoint.matches;

        const isExpanded = isDesktop
            ? !workspaceSidebar.classList.contains('is-collapsed')
            : (
                workspaceSidebar.classList.contains('show') ||
                workspaceSidebar.classList.contains('showing')
            );

        const label = isDesktop
            ? (isExpanded ? 'ย่อแถบเมนู' : 'ขยายแถบเมนู')
            : (isExpanded ? 'ปิดเมนู Workspace' : 'เปิดเมนู Workspace');

        sidebarToggleButton.setAttribute(
            'aria-expanded',
            String(isExpanded)
        );

        sidebarToggleButton.setAttribute('aria-label', label);
        sidebarToggleButton.setAttribute('title', label);
    };

    // ตั้งค่าสถานะเริ่มต้น
    syncToggleState();

    // ควบคุม Sidebar จาก Header
    sidebarToggleButton.addEventListener('click', () => {

        // Desktop: ย่อหรือขยาย Sidebar
        if (desktopBreakpoint.matches) {

            workspaceSidebar.classList.toggle('is-collapsed');

            syncToggleState();

            return;
        }

        // Mobile: เปิดหรือปิด Offcanvas
        Offcanvas.getOrCreateInstance(workspaceSidebar).toggle();
    });

    // เมื่อเปิด Sidebar บน Mobile
    workspaceSidebar.addEventListener('shown.bs.offcanvas', () => {
        syncToggleState();
    });

    // เมื่อปิด Sidebar บน Mobile
    workspaceSidebar.addEventListener('hidden.bs.offcanvas', () => {
        syncToggleState();
    });

    // จัดการเมื่อมีการเปลี่ยนขนาดหน้าจอ
    desktopBreakpoint.addEventListener('change', (event) => {

        // หากเปลี่ยนจาก Mobile เป็น Desktop
        // ให้ปิด Offcanvas ที่อาจยังเปิดอยู่
        if (
            event.matches &&
            (
                workspaceSidebar.classList.contains('show') ||
                workspaceSidebar.classList.contains('showing')
            )
        ) {
            Offcanvas.getOrCreateInstance(workspaceSidebar).hide();
        }

        syncToggleState();
    });
}