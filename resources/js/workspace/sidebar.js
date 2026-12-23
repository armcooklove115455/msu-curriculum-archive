const workspaceSidebar = document.querySelector('#workspaceSidebar');
const sidebarToggleButton = document.querySelector('[data-sidebar-toggle]');

if (workspaceSidebar && sidebarToggleButton) {
    sidebarToggleButton.addEventListener('click', () => {
        const isCollapsed = workspaceSidebar.classList.toggle('is-collapsed');

        const toggleLabel = isCollapsed
            ? 'ขยายแถบเมนู'
            : 'ย่อแถบเมนู';

        sidebarToggleButton.setAttribute(
            'aria-expanded',
            String(!isCollapsed)
        );

        sidebarToggleButton.setAttribute('aria-label', toggleLabel);
        sidebarToggleButton.setAttribute('title', toggleLabel);

        const toggleIcon = sidebarToggleButton.querySelector('i');

        if (toggleIcon) {
            toggleIcon.classList.toggle('bi-chevron-left', !isCollapsed);
            toggleIcon.classList.toggle('bi-chevron-right', isCollapsed);
        }

        const toggleText = sidebarToggleButton.querySelector(
            '[data-sidebar-label]'
        );

        if (toggleText) {
            toggleText.textContent = isCollapsed
                ? 'ขยายเมนู'
                : 'ย่อเมนู';
        }
    });
}