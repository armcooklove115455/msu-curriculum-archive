const PICKER_API_URL = 'https://apis.google.com/js/api.js';

const FOLDER_MIME_TYPE = 'application/vnd.google-apps.folder';

let pickerApiPromise = null;

/**
 * Load the Google Picker API library.
 */
function loadGooglePickerApi() {
    if (window.google?.picker) {
        return Promise.resolve();
    }

    if (pickerApiPromise) {
        return pickerApiPromise;
    }

    pickerApiPromise = new Promise((resolve, reject) => {
        const script = document.createElement('script');

        script.src = PICKER_API_URL;
        script.async = true;

        script.onload = () => {
            if (!window.gapi?.load) {
                reject(new Error('ไม่สามารถโหลด Google API Library ได้'));

                return;
            }

            const timeout = window.setTimeout(() => {
                reject(new Error('โหลด Google Picker ไม่สำเร็จ กรุณาลองใหม่'));
            }, 15000);

            window.gapi.load('picker', () => {
                window.clearTimeout(timeout);
                resolve();
            });
        };

        script.onerror = () => {
            reject(new Error('ไม่สามารถโหลด Google Picker API ได้'));
        };

        document.head.appendChild(script);
    }).catch((error) => {
        pickerApiPromise = null;

        throw error;
    });

    return pickerApiPromise;
}

/**
 * Read JSON response and handle HTTP errors.
 */
async function readJsonResponse(response) {
    let data = {};

    try {
        data = await response.json();
    } catch {
        // The response may not contain JSON.
    }

    if (!response.ok) {
        throw new Error(
            data.message || `Request failed (${response.status})`
        );
    }

    return data;
}

/**
 * Display a message below the Google Drive controls.
 */
function showPickerMessage(button, message, type = 'danger') {
    const container = button.closest('.card-body');

    if (!container) {
        return;
    }

    let messageElement = container.querySelector(
        '[data-google-drive-picker-status]'
    );

    if (!messageElement) {
        messageElement = document.createElement('div');
        messageElement.dataset.googleDrivePickerStatus = 'true';

        container.appendChild(messageElement);
    }

    messageElement.className = `alert alert-${type} mt-3 mb-0`;
    messageElement.setAttribute('role', 'status');
    messageElement.textContent = message;
}

/**
 * Toggle the loading state of the folder picker button.
 */
function setButtonBusy(button, isBusy) {
    if (isBusy) {
        if (!button.dataset.originalHtml) {
            button.dataset.originalHtml = button.innerHTML;
        }

        button.disabled = true;
        button.setAttribute('aria-busy', 'true');

        button.innerHTML = `
            <span class="spinner-border spinner-border-sm me-2"
                aria-hidden="true"></span>
            กำลังดำเนินการ...
        `;

        return;
    }

    button.disabled = false;
    button.removeAttribute('aria-busy');

    if (button.dataset.originalHtml) {
        button.innerHTML = button.dataset.originalHtml;
    }
}

/**
 * Request Picker credentials from Laravel.
 */
async function getPickerCredentials(button) {
    const response = await fetch(button.dataset.tokenUrl, {
        method: 'GET',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    const data = await readJsonResponse(response);

    if (
        typeof data.access_token !== 'string' ||
        typeof data.developer_key !== 'string' ||
        !data.app_id
    ) {
        throw new Error('ข้อมูล Google Picker ไม่ครบถ้วน กรุณาตรวจสอบการตั้งค่า');
    }

    return data;
}

/**
 * Open Google Picker in folder selection mode.
 */
function openFolderPicker(button, credentials) {
    const googlePicker = window.google.picker;

    const folderView = new googlePicker.DocsView(
        googlePicker.ViewId.FOLDERS
    );

    folderView
        .setIncludeFolders(true)
        .setSelectFolderEnabled(true);

    const picker = new googlePicker.PickerBuilder()
        .setDeveloperKey(credentials.developer_key)
        .setAppId(String(credentials.app_id))
        .setOAuthToken(credentials.access_token)
        .addView(folderView)
        .setCallback((data) => {
            handlePickerResponse(button, data).catch((error) => {
                showPickerMessage(button, error.message);
            });
        })
        .build();

    picker.setVisible(true);
}

/**
 * Handle Google Picker selection.
 */
async function handlePickerResponse(button, data) {
    const googlePicker = window.google.picker;

    const action = data[googlePicker.Response.ACTION];

    if (action === googlePicker.Action.CANCEL) {
        showPickerMessage(
            button,
            'ยกเลิกการเลือกโฟลเดอร์แล้ว',
            'info'
        );

        return;
    }

    if (action !== googlePicker.Action.PICKED) {
        return;
    }

    const documents = data[googlePicker.Response.DOCUMENTS] || [];

    const selectedFolder = documents[0];

    if (!selectedFolder?.id) {
        throw new Error('ไม่พบ Folder ID จาก Google Picker');
    }

    if (
        selectedFolder.mimeType &&
        selectedFolder.mimeType !== FOLDER_MIME_TYPE
    ) {
        throw new Error('รายการที่เลือกไม่ใช่โฟลเดอร์ Google Drive');
    }

    await saveSelectedFolder(button, selectedFolder.id);
}

/**
 * Save the selected folder through Laravel.
 */
async function saveSelectedFolder(button, folderId) {
    const saveUrl = button.dataset.folderSaveUrl;
    const csrfToken = button.dataset.csrfToken;

    if (!saveUrl || !csrfToken) {
        throw new Error('ไม่พบ URL หรือ CSRF Token สำหรับบันทึกโฟลเดอร์');
    }

    setButtonBusy(button, true);

    try {
        const response = await fetch(saveUrl, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                folder_id: folderId,
            }),
        });

        await readJsonResponse(response);

        // Laravel redirects back to the Settings page with a flash message.
        if (response.redirected && response.url) {
            window.location.assign(response.url);

            return;
        }

        window.location.reload();
    } catch (error) {
        setButtonBusy(button, false);

        throw error;
    }
}

/**
 * Initialize Google Drive folder selection.
 */
function initializeGoogleDrivePicker() {
    const button = document.getElementById('google-drive-select-folder');

    if (!button || button.dataset.pickerInitialized === 'true') {
        return;
    }

    button.dataset.pickerInitialized = 'true';

    button.addEventListener('click', async () => {
        if (button.disabled) {
            return;
        }

        setButtonBusy(button, true);

        try {
            showPickerMessage(
                button,
                'กำลังเตรียม Google Drive Picker...',
                'info'
            );

            const credentials = await getPickerCredentials(button);

            await loadGooglePickerApi();

            openFolderPicker(button, credentials);

            showPickerMessage(
                button,
                'เลือกโฟลเดอร์ที่ต้องการใช้จัดเก็บเอกสาร',
                'info'
            );
        } catch (error) {
            showPickerMessage(button, error.message);
        } finally {
            setButtonBusy(button, false);
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener(
        'DOMContentLoaded',
        initializeGoogleDrivePicker,
        { once: true }
    );
} else {
    initializeGoogleDrivePicker();
}
