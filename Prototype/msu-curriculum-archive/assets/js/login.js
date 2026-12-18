(function () {
    'use strict';
    const STORAGE_KEYS = {
        users: 'msu_curriculum_users_v1',
        session: 'msu_curriculum_session_v1',
        audit: 'msu_curriculum_audit'
    };
    const DEFAULT_USERS = [
        {
            id: 'u-staff-01',
            username: 'staff01',
            displayName: 'เจ้าหน้าที่ทะเบียน 1',
            password: 'staff1234',
            role: 'staff',
            active: true
        },
        {
            id: 'u-staff-02',
            username: 'staff02',
            displayName: 'เจ้าหน้าที่ทะเบียน 2',
            password: 'staff1234',
            role: 'staff',
            active: true
        },
        {
            id: 'u-staff-03',
            username: 'staff03',
            displayName: 'เจ้าหน้าที่ทะเบียน 3',
            password: 'staff1234',
            role: 'staff',
            active: true
        },
        {
            id: 'u-it-admin',
            username: 'itadmin',
            displayName: 'ผู้ดูแลระบบสารสนเทศ',
            password: 'admin1234',
            role: 'admin',
            active: true
        }
    ];
    function getElementById(elementId) {
        return document.getElementById(elementId);
    }
    function readStoredJson(key, fallbackValue) {
        try {
            const storedValue = localStorage.getItem(key);
            return storedValue === null ? fallbackValue : JSON.parse(storedValue);
        }
        catch {
            return fallbackValue;
        }
    }
    function writeStoredJson(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
            return true;
        }
        catch {
            return false;
        }
    }
    function findActiveSessionUser(users) {
        const session = readStoredJson(STORAGE_KEYS.session, null);
        if (!session || !session.userId) {
            return null;
        }
        return users.find((user) => user.id === session.userId && user.active) || null;
    }
    function saveSession(user) {
        return writeStoredJson(STORAGE_KEYS.session, {
            userId: user.id,
            loggedInAt: new Date().toISOString()
        });
    }
    function recordLoginActivity(user) {
        const mergedEntries = [];
        const seenEntries = new Set();
        ['msu_curriculum_audit', 'msu_curriculum_audit_v2', 'msu_curriculum_audit_v1'].forEach((auditKey) => {
            const entries = readStoredJson(auditKey, []);
            if (!Array.isArray(entries))
                return;
            entries.forEach((entry) => {
                const identity = entry?.id
                    ? `id:${entry.id}`
                    : `entry:${entry?.at || ''}:${entry?.username || ''}:${entry?.action || ''}:${entry?.detail || ''}`;
                if (!seenEntries.has(identity)) {
                    seenEntries.add(identity);
                    mergedEntries.push(entry);
                }
            });
        });
        mergedEntries.push({
            id: `log-${Date.now()}-${Math.random().toString(16).slice(2, 7)}`,
            at: new Date().toISOString(),
            username: user.username,
            displayName: user.displayName,
            role: user.role,
            action: 'เข้าสู่ระบบ',
            detail: 'เข้าสู่ระบบสำเร็จ'
        });
        writeStoredJson(STORAGE_KEYS.audit, mergedEntries.slice(-500));
        localStorage.removeItem('msu_curriculum_audit_v1');
        localStorage.removeItem('msu_curriculum_audit_v2');
    }
    function initializeLoginPage() {
        const storedUsers = readStoredJson(STORAGE_KEYS.users, DEFAULT_USERS);
        const users = Array.isArray(storedUsers) ? storedUsers : DEFAULT_USERS;
        const sessionUser = findActiveSessionUser(users);
        if (sessionUser) {
            window.location.replace('workspace.html');
            return;
        }
        const loginForm = getElementById('loginForm');
        const usernameInput = getElementById('username');
        const passwordInput = getElementById('password');
        const passwordToggle = getElementById('togglePassword');
        const loginError = getElementById('loginError');
        if (!loginForm || !usernameInput || !passwordInput || !passwordToggle || !loginError) {
            return;
        }
        passwordToggle.addEventListener('click', () => {
            const isPasswordHidden = passwordInput.type === 'password';
            passwordInput.type = isPasswordHidden ? 'text' : 'password';
            passwordToggle.textContent = isPasswordHidden ? 'ซ่อน' : 'แสดง';
            passwordToggle.setAttribute('aria-label', isPasswordHidden ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
        });
        loginForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const username = usernameInput.value.trim().toLowerCase();
            const password = passwordInput.value;
            const matchedUser = users.find((user) => user.username.toLowerCase() === username &&
                user.password === password &&
                user.active);
            if (!matchedUser) {
                loginError.textContent = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง หรือบัญชีถูกระงับ';
                passwordInput.focus();
                return;
            }
            if (!saveSession(matchedUser)) {
                loginError.textContent = 'ไม่สามารถบันทึกสถานะการเข้าสู่ระบบได้ กรุณาตรวจสอบพื้นที่จัดเก็บของเบราว์เซอร์';
                return;
            }

            recordLoginActivity(matchedUser);
            window.location.href = 'workspace.html';
        });
    }
    initializeLoginPage();
})();
