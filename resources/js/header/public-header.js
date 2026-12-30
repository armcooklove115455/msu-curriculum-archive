document.addEventListener('DOMContentLoaded', () => {
    const header = document.querySelector('[data-public-header]');

    if (!header) {
        return;
    }

    const links = Array.from(
        header.querySelectorAll('[data-public-nav-link]')
    );

    if (links.length === 0) {
        return;
    }

    // ตั้งค่าเมนูเริ่มต้นตาม Route ปัจจุบัน
    // หากไม่มีเมนู Active ให้เลือกเมนูแรกเป็นค่าเริ่มต้น
    const initialActive =
        links.find((link) => link.classList.contains('active')) || links[0];

    links.forEach((link) => {
        const isActive = link === initialActive;

        link.classList.toggle('active', isActive);

        if (isActive) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    });

    // สลับสถานะเมื่อกดเมนู
    links.forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();

            links.forEach((item) => {
                const isActive = item === link;

                item.classList.toggle('active', isActive);

                if (isActive) {
                    item.setAttribute('aria-current', 'page');
                } else {
                    item.removeAttribute('aria-current');
                }
            });

            // ปิดเมนูมือถือหลังเลือกเมนู
            const collapse = header.querySelector('.navbar-collapse');
            const toggler = header.querySelector('.navbar-toggler');

            if (collapse?.classList.contains('show')) {
                toggler?.click();
            }
        });
    });
});