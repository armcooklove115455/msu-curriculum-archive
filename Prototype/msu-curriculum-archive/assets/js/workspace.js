(function () {
    'use strict';
    const STORAGE_KEYS = {
        records: 'msu_curriculum_records', documents: 'msu_curriculum_documents',
        users: 'msu_curriculum_users_v1', session: 'msu_curriculum_session_v1',
        audit: 'msu_curriculum_audit', source: 'msu_curriculum_source'
    };
    // Legacy names are read once and migrated so existing browser data is preserved.
    const LEGACY_STORAGE_KEYS = {
        [STORAGE_KEYS.records]: 'msu_curriculum_records_v2',
        [STORAGE_KEYS.documents]: 'msu_curriculum_documents_v2',
        [STORAGE_KEYS.audit]: 'msu_curriculum_audit_v2',
        [STORAGE_KEYS.source]: 'msu_curriculum_source_v2'
    };
    const DB_NAME = 'msu_curriculum_archive_files';
    const LEGACY_DB_NAME = 'msu_curriculum_archive_files_v2';
    const DB_MIGRATION_MARKER = 'msu_curriculum_file_store_migrated';
    const DB_STORE = 'documents';
    const DEFAULT_USERS = [
        { id: 'u-staff-01', username: 'staff01', displayName: 'เจ้าหน้าที่ทะเบียน 1', password: 'staff1234', role: 'staff', active: true },
        { id: 'u-staff-02', username: 'staff02', displayName: 'เจ้าหน้าที่ทะเบียน 2', password: 'staff1234', role: 'staff', active: true },
        { id: 'u-staff-03', username: 'staff03', displayName: 'เจ้าหน้าที่ทะเบียน 3', password: 'staff1234', role: 'staff', active: true },
        { id: 'u-it-admin', username: 'itadmin', displayName: 'ผู้ดูแลระบบสารสนเทศ', password: 'admin1234', role: 'admin', active: true }
    ];
    const getElementById = elementId => document.getElementById(elementId);
    const queryAll = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const toText = value => value == null ? '' : String(value);
    const escapeHtml = value => toText(value).replace(/[&<>"']/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[character]));
    const formatNumber = value => Number(value || 0).toLocaleString('en-US');
    const createId = prefix => `${prefix}-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 7)}`;
    const normalizeWhitespace = value => toText(value).replace(/\s+/g, ' ').trim();
    function formatIsoDateThai(isoDate) {
        const parts = toText(isoDate).split('-').map(Number);
        if (parts.length !== 3 || parts.some(part => !part))
            return '';
        return `${String(parts[2]).padStart(2, '0')}/${String(parts[1]).padStart(2, '0')}/${parts[0] + 543}`;
    }
    function pickerDateFromValue(value) {
        const raw = normalizeWhitespace(value);
        let match = raw.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (match)
            return raw;
        const normalized = normalizeSixDigitThaiDate(raw);
        match = normalized.match(/^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})$/);
        if (!match)
            return '';
        const day = Number(match[1]), month = Number(match[2]);
        let year = Number(match[3]);
        if (year >= 2400)
            year -= 543;
        const date = new Date(Date.UTC(year, month - 1, day));
        if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day)
            return '';
        return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    }
    function normalizeSixDigitThaiDate(value) {
        const raw = normalizeWhitespace(value);
        const match = raw.match(/^(\d{2})(\d{2})(\d{2})$/);
        if (!match)
            return raw;
        const day = Number(match[1]), month = Number(match[2]), year = 2500 + Number(match[3]);
        const gregorianYear = year - 543;
        const date = new Date(Date.UTC(gregorianYear, month - 1, day));
        if (date.getUTCFullYear() !== gregorianYear || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day)
            return raw;
        return `${match[1]}/${match[2]}/${year}`;
    }
    const CURRICULUM_FIELDS = [
        ['faculty', 'คณะ/หน่วยงาน'], ['program', 'หลักสูตร-สาขาวิชา'], ['degree', 'ระดับปริญญา'],
        ['academicCommittee', 'คณะกรรมการวิชาการ'], ['councilApproved', 'สภาฯ อนุมัติ'],
        ['ministryAcknowledged', 'ทบวงฯ / สกอ. / อว. รับทราบ'], ['gpCertified', 'ก.พ. รับรอง'],
        ['kksCertified', 'ก.ค.ศ. รับรอง'], ['remarks', 'หมายเหตุ']
    ];
    let users = readStoredJson(STORAGE_KEYS.users, DEFAULT_USERS);
    let currentUser = null;
    let curriculumRecords = [];
    let documents = [];
    let auditEntries = [];
    let sourceInfo = {};
    let additionalCurriculumSuggestions = [];
    let currentView = 'dashboard';
    let activeDocumentId = null;
    let activeCurriculumId = null;
    let pendingUnlinkDocumentIds = new Set();
    let documentReturnCourseId = null;
    let documentPickerCurriculumId = null;
    let selectedCurriculumIds = new Set();
    let recentCurriculumIds = new Set();
    let linkTargetCurriculumId = null;
    let curriculumPage = 1;
    let curriculumPageSize = 10;
    let fileDbPromise = null;
    let previewObjectUrl = null;
    let selectedDocumentFile = null;
    let editingCurriculumId = null;
    let isCreatingCurriculumFromDocument = false;
    const OFFICIAL_FACULTIES = [
        'คณะมนุษยศาสตร์และสังคมศาสตร์', 'คณะศึกษาศาสตร์', 'คณะการบัญชีและการจัดการ', 'คณะศิลปกรรมศาสตร์และวัฒนธรรมศาสตร์', 'คณะการท่องเที่ยวและการโรงแรม', 'วิทยาลัยการเมืองการปกครอง', 'วิทยาลัยดุริยางคศิลป์', 'คณะนิติศาสตร์',
        'คณะพยาบาลศาสตร์', 'คณะเภสัชศาสตร์', 'คณะสาธารณสุขศาสตร์', 'คณะแพทยศาสตร์', 'คณะสัตวแพทยศาสตร์', 'คณะวิทยาศาสตร์', 'คณะเทคโนโลยี', 'คณะวิศวกรรมศาสตร์', 'คณะสถาปัตยกรรมศาสตร์ ผังเมืองและนฤมิตศิลป์', 'คณะสิ่งแวดล้อมและทรัพยากรศาสตร์', 'คณะวิทยาการสารสนเทศ'
    ];
    const DEGREE_OPTIONS = ['ปริญญาตรี', 'ปริญญาโท', 'ปริญญาเอก', 'ประกาศนียบัตร', 'ประกาศนียบัตรบัณฑิต', 'ประกาศนียบัตรบัณฑิตชั้นสูง', 'การศึกษาบัณฑิต', 'การศึกษามหาบัณฑิต', 'การศึกษาดุษฎีบัณฑิต'];
    const DATE_INPUTS = ['editAcademicCommittee', 'editCouncilApproved', 'editMinistryAcknowledged', 'editGpCertified', 'editKksCertified'];
    function readStoredJson(key, fallback) {
        try {
            if (key === STORAGE_KEYS.audit) {
                const auditKeys = [STORAGE_KEYS.audit, 'msu_curriculum_audit_v2', 'msu_curriculum_audit_v1'];
                const mergedEntries = [];
                const seenEntries = new Set();
                auditKeys.forEach(auditKey => {
                    const rawValue = localStorage.getItem(auditKey);
                    if (rawValue === null)
                        return;
                    try {
                        const entries = JSON.parse(rawValue);
                        if (!Array.isArray(entries))
                            return;
                        entries.forEach(entry => {
                            const identity = entry?.id
                                ? `id:${entry.id}`
                                : `entry:${entry?.at || ''}:${entry?.username || ''}:${entry?.action || ''}:${entry?.detail || ''}`;
                            if (!seenEntries.has(identity)) {
                                seenEntries.add(identity);
                                mergedEntries.push(entry);
                            }
                        });
                    }
                    catch (_) {
                        // Ignore invalid JSON in one legacy audit key and keep entries from the other keys.
                    }
                });
                if (mergedEntries.length) {
                    const recoveredEntries = mergedEntries
                        .sort((left, right) => String(left?.at || '').localeCompare(String(right?.at || '')))
                        .slice(-1000);
                    localStorage.setItem(STORAGE_KEYS.audit, JSON.stringify(recoveredEntries));
                    auditKeys.filter(auditKey => auditKey !== STORAGE_KEYS.audit)
                        .forEach(auditKey => localStorage.removeItem(auditKey));
                    return recoveredEntries;
                }
            }
            let value = localStorage.getItem(key);
            const legacyKey = LEGACY_STORAGE_KEYS[key];
            if (value === null && legacyKey) {
                value = localStorage.getItem(legacyKey);
                if (value !== null) {
                    try {
                        localStorage.setItem(key, value);
                        localStorage.removeItem(legacyKey);
                    }
                    catch (_) { /* Keep readable legacy value if quota prevents migration. */ }
                }
            }
            else if (value !== null && legacyKey) {
                localStorage.removeItem(legacyKey);
            }
            return value !== null ? JSON.parse(value) : fallback;
        }
        catch (_) {
            return fallback;
        }
    }
    function writeStoredJson(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
            return true;
        }
        catch (error) {
            showToast('พื้นที่จัดเก็บในเบราว์เซอร์ไม่เพียงพอ กรุณาส่งออกหรือสำรองข้อมูลก่อนดำเนินการต่อ');
            return false;
        }
    }
    function getSessionUser() {
        const session = readStoredJson(STORAGE_KEYS.session, null);
        return session ? users.find(user => user.id === session.userId && user.active) || null : null;
    }
    function isAdmin() {
        return currentUser && currentUser.role === 'admin';
    }
    function showToast(message) {
        const toastElement = getElementById('toast');
        if (!toastElement)
            return;
        toastElement.textContent = message;
        toastElement.classList.add('show');
        clearTimeout(showToast.timer);
        showToast.timer = setTimeout(() => toastElement.classList.remove('show'), 2800);
    }
    function addAudit(action, detail) {
        if (!currentUser)
            return;
        auditEntries.push({ id: createId('log'), at: new Date().toISOString(), username: currentUser.username, displayName: currentUser.displayName, role: currentUser.role, action, detail });
        auditEntries = auditEntries.slice(-1000);
        writeStoredJson(STORAGE_KEYS.audit, auditEntries);
    }
    function openIndexedDatabase(databaseName) {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open(databaseName, 1);
            request.onupgradeneeded = () => {
                if (!request.result.objectStoreNames.contains(DB_STORE))
                    request.result.createObjectStore(DB_STORE, { keyPath: 'id' });
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error || new Error('เปิดฐานข้อมูลไฟล์ไม่สำเร็จ'));
            request.onblocked = () => reject(new Error('ฐานข้อมูลไฟล์กำลังถูกใช้งานจากแท็บอื่น กรุณาปิดแท็บอื่นแล้วลองอีกครั้ง'));
        });
    }
    function readAllStoredPdfRows(database) {
        return new Promise((resolve, reject) => {
            if (!database.objectStoreNames.contains(DB_STORE))
                return resolve([]);
            const transaction = database.transaction(DB_STORE, 'readonly');
            const request = transaction.objectStore(DB_STORE).getAll();
            request.onsuccess = () => resolve(request.result || []);
            request.onerror = () => reject(request.error || new Error('อ่านรายการ PDF เดิมไม่สำเร็จ'));
        });
    }
    function copyPdfRowsToDatabase(database, rows) {
        if (!rows.length)
            return Promise.resolve();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(DB_STORE, 'readwrite');
            rows.forEach(row => transaction.objectStore(DB_STORE).put(row));
            transaction.oncomplete = resolve;
            transaction.onerror = () => reject(transaction.error || new Error('ย้ายไฟล์ PDF เดิมไม่สำเร็จ'));
            transaction.onabort = () => reject(transaction.error || new Error('ย้ายไฟล์ PDF เดิมถูกยกเลิก'));
        });
    }
    function deleteIndexedDatabase(databaseName) {
        return new Promise(resolve => {
            const request = indexedDB.deleteDatabase(databaseName);
            request.onsuccess = () => resolve();
            request.onerror = () => resolve();
            request.onblocked = () => resolve();
        });
    }
    function openPdfDatabase() {
        if (!('indexedDB' in window))
            return Promise.reject(new Error('IndexedDB is not available'));
        if (fileDbPromise)
            return fileDbPromise;
        fileDbPromise = (async () => {
            const database = await openIndexedDatabase(DB_NAME);
            if (!localStorage.getItem(DB_MIGRATION_MARKER)) {
                let legacyDb = null;
                try {
                    legacyDb = await openIndexedDatabase(LEGACY_DB_NAME);
                    const oldFiles = await readAllStoredPdfRows(legacyDb);
                    await copyPdfRowsToDatabase(database, oldFiles);
                    legacyDb.close();
                    legacyDb = null;
                    await deleteIndexedDatabase(LEGACY_DB_NAME);
                    localStorage.setItem(DB_MIGRATION_MARKER, '1');
                }
                catch (error) {
                    legacyDb?.close();
                    database.close();
                    fileDbPromise = null;
                    throw error;
                }
            }
            return database;
        })();
        return fileDbPromise;
    }
    async function storePdfFile(documentId, file) {
        const database = await openPdfDatabase();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(DB_STORE, 'readwrite');
            transaction.objectStore(DB_STORE).put({ id: documentId, blob: file, fileName: file.name, size: file.size, type: file.type || 'application/pdf', storedAt: new Date().toISOString() });
            transaction.oncomplete = () => resolve();
            transaction.onerror = () => reject(transaction.error);
        });
    }
    async function getStoredPdfFile(documentId) {
        const database = await openPdfDatabase();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(DB_STORE, 'readonly');
            const request = transaction.objectStore(DB_STORE).get(documentId);
            request.onsuccess = () => resolve(request.result || null);
            request.onerror = () => reject(request.error);
        });
    }
    function buildDrivePreviewUrl(url) {
        const value = toText(url);
        const match = value.match(/drive\.google\.com\/(?:file\/d\/|open\?id=)([\w-]+)/i);
        return match ? `https://drive.google.com/file/d/${match[1]}/preview` : value;
    }
    function getActiveCurriculum(curriculumId) {
        return curriculumRecords.find(curriculumRecord =>
            curriculumRecord.internalId === curriculumId && !curriculumRecord.isDeleted
        ) || null;
    }
    function getActiveDocument(documentId) {
        return documents.find(storedDocument =>
            storedDocument.id === documentId && !storedDocument.isDeleted
        ) || null;
    }
    function getDocumentsForCurriculum(curriculumId) {
        return documents.filter(linkedDocument =>
            !linkedDocument.isDeleted &&
            (linkedDocument.programIds || []).includes(curriculumId)
        );
    }
    function isCurrentDocumentForCurriculum(documentRecord, curriculumId, linkedDocuments) {
        const relation = documentRecord.linkStates?.[curriculumId];
        if (relation?.status === 'history')
            return false;
        return !(linkedDocuments || []).some(otherDocument => otherDocument.id !== documentRecord.id && otherDocument.category === documentRecord.category && otherDocument.previousVersionId === documentRecord.id && (otherDocument.programIds || []).includes(curriculumId));
    }
    function getActiveCurricula() {
        return curriculumRecords.filter(curriculumRecord => !curriculumRecord.isDeleted);
    }
    function createStringHash(value) {
        let hashValue = 2166136261;
        for (let characterIndex = 0; characterIndex < value.length; characterIndex++) {
            hashValue ^= value.charCodeAt(characterIndex);
            hashValue = Math.imul(hashValue, 16777619);
        }
        return (hashValue >>> 0).toString(36);
    }
    function normalizeImportedCurriculum(sourceRecord, index) {
        const recordData = {};
        CURRICULUM_FIELDS.forEach(([key]) => recordData[key] = toText(sourceRecord[key]));
        const originalData = {
            ...recordData,
            rowNo: toText(sourceRecord.rowNo || index + 1),
            gpUrl: toText(sourceRecord.gpUrl),
            kksUrl: toText(sourceRecord.kksUrl)
        };
        return {
            ...recordData, rowNo: toText(sourceRecord.rowNo || index + 1), gpUrl: toText(sourceRecord.gpUrl), kksUrl: toText(sourceRecord.kksUrl),
            sourceRow: Number(sourceRecord.sourceRow || index + 2), sourceSheet: sourceRecord.sourceSheet || 'ชีต1', sourceFile: sourceRecord.sourceFile || sourceInfo.sourceFile || '',
            sourceType: 'excel', internalId: `src-${toText(sourceRecord.rowNo || index + 1)}-${Number(sourceRecord.sourceRow || index + 2)}`,
            originalData, history: [], isManual: false, isDeleted: false
        };
    }
    function createLegacyDocumentRecords(curriculumRecords) {
        const grouped = new Map();
        curriculumRecords.forEach(record => {
            [['gp', record.gpUrl], ['kks', record.kksUrl]].forEach(([category, url]) => {
                const value = normalizeWhitespace(url);
                if (!value)
                    return;
                const driveId = (value.match(/drive\.google\.com\/(?:file\/d\/|open\?id=)([\w-]+)/i) || [])[1];
                const key = `${category}|${driveId || value}`;
                if (!grouped.has(key))
                    grouped.set(key, { id: `legacy-${category}-${driveId ? driveId.slice(0, 24) : createStringHash(value)}`, category, title: `เอกสารรับรอง ${category === 'gp' ? 'ก.พ.' : 'ก.ค.ศ.'}${driveId ? ' · ' + driveId.slice(-6) : ''}`, fileName: 'ลิงก์ Google Drive จากทะเบียนเดิม', sourceUrl: value, sourceType: 'legacy', programIds: [], uploadedAt: '', uploadedBy: 'นำเข้าจากข้อมูลเดิม', notes: 'เอกสารที่อ้างอิงจาก URL ในไฟล์ Excel เดิม', isDeleted: false });
                const documentRecord = grouped.get(key);
                if (!documentRecord.programIds.includes(record.internalId))
                    documentRecord.programIds.push(record.internalId);
            });
        });
        return Array.from(grouped.values());
    }
    async function fetchCurriculumSourceData() {
        let apiResponded = false;
        try {
            const response = await fetch('/api/source-data', { cache: 'no-store' });
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json'))
                throw new TypeError('Local API endpoint is unavailable');
            apiResponded = true;
            const payload = await response.json();
            if (!response.ok)
                throw new Error(payload.error || `HTTP ${response.status}`);
            return payload;
        }
        catch (error) {
            const fallback = window.MSU_SOURCE_DATA;
            if (!apiResponded && fallback && Array.isArray(fallback.records)) {
                return { ...fallback, metadata: { ...(fallback.metadata || {}), source: 'seed', note: 'Local API ไม่พร้อมใช้งาน จึงใช้ข้อมูลตัวอย่างที่แนบมากับต้นแบบ' } };
            }
            throw error;
        }
    }
    function buildSourceSignature(sourceMetadata) {
        return toText(sourceMetadata?.sourceFingerprint || [sourceMetadata?.source, sourceMetadata?.sourceFile, sourceMetadata?.sourceModifiedAt, sourceMetadata?.sourceSizeBytes].join('|'));
    }
    function mergeImportedCurricula(importedRows, savedCurriculumRecords) {
        const oldImported = (savedCurriculumRecords || []).filter(previousCurriculum => previousCurriculum.sourceType === 'excel' && !previousCurriculum.isManual);
        const manualRows = (savedCurriculumRecords || []).filter(manualCurriculum => manualCurriculum.isManual || manualCurriculum.sourceType === 'manual');
        const bySourceRow = new Map(oldImported.map(importedCurriculum => [`${importedCurriculum.sourceSheet || 'ชีต1'}|${importedCurriculum.sourceRow || ''}`, importedCurriculum]));
        const matched = new Set();
        const imported = (importedRows || []).map((row, index) => {
            const next = normalizeImportedCurriculum(row, index);
            const key = `${next.sourceSheet || 'ชีต1'}|${next.sourceRow || ''}`;
            const previous = bySourceRow.get(key);
            if (!previous)
                return next;
            matched.add(previous.internalId);
            const oldOriginal = previous.originalData || {};
            const nextOriginal = next.originalData || {};
            const history = [...(previous.history || [])];
            const sourceChanges = CURRICULUM_FIELDS.filter(([field]) => toText(oldOriginal[field]) !== toText(nextOriginal[field]))
                .map(([field, label]) => ({ key: field, label, before: toText(oldOriginal[field]), after: toText(nextOriginal[field]) }));
            if (sourceChanges.length) {
                history.push({
                    at: new Date().toISOString(),
                    username: 'system',
                    displayName: 'อัปเดตจากไฟล์ Excel',
                    reason: 'ข้อมูลต้นทางในไฟล์ Excel มีการเปลี่ยนแปลง',
                    evidenceDocumentId: null,
                    changes: sourceChanges
                });
            }
            // Keep corrected values from the previous import while refreshing Original Data.
            CURRICULUM_FIELDS.forEach(([field]) => {
                if (Object.prototype.hasOwnProperty.call(oldOriginal, field) && toText(previous[field]) !== toText(oldOriginal[field])) {
                    next[field] = previous[field];
                }
            });
            next.internalId = previous.internalId || next.internalId;
            next.history = history;
            next.updatedAt = previous.updatedAt || null;
            next.updatedBy = previous.updatedBy || null;
            next.isDeleted = !!previous.isDeleted;
            return next;
        });
        // Keep rows removed from the new workbook as inactive history instead of dropping them.
        oldImported.filter(missingCurriculum => !matched.has(missingCurriculum.internalId)).forEach(previous => {
            const archived = { ...previous, isDeleted: true, sourceMissing: true };
            if (!archived.history)
                archived.history = [];
            if (!archived.sourceMissingLogged) {
                archived.history.push({
                    at: new Date().toISOString(),
                    username: 'system',
                    displayName: 'ตรวจพบจากการอ่าน Excel',
                    reason: 'ไม่พบแถวต้นทางนี้ในไฟล์ Excel ฉบับล่าสุด จึงเก็บรายการไว้เป็นประวัติ',
                    evidenceDocumentId: null,
                    changes: [{ key: 'sourceRow', label: 'สถานะแถวต้นทาง', before: String(previous.sourceRow || '—'), after: 'ไม่พบในไฟล์ล่าสุด' }]
                });
                archived.sourceMissingLogged = true;
            }
            imported.push(archived);
        });
        return [...imported, ...manualRows];
    }
    function initializeCurriculumData(sourceData) {
        const freshMeta = sourceData.metadata || { source: sourceData.sourceFile ? 'xlsx' : 'seed', sourceFile: sourceData.sourceFile };
        const savedRecords = readStoredJson(STORAGE_KEYS.records, null);
        const savedSource = readStoredJson(STORAGE_KEYS.source, null);
        const savedDocs = readStoredJson(STORAGE_KEYS.documents, null);
        auditEntries = readStoredJson(STORAGE_KEYS.audit, []);
        additionalCurriculumSuggestions = Array.isArray(sourceData.additionalProgrammeSuggestions) ? sourceData.additionalProgrammeSuggestions : [];
        const isExcel = freshMeta.source === 'xlsx';
        const excelChanged = isExcel && (!Array.isArray(savedRecords) || !savedRecords.length ||
            !savedSource || savedSource.source !== 'xlsx' ||
            buildSourceSignature(savedSource) !== buildSourceSignature(freshMeta));
        let autoImported = false;
        if (excelChanged) {
            const imported = mergeImportedCurricula(sourceData.records || [], Array.isArray(savedRecords) ? savedRecords : []);
            curriculumRecords = imported;
            const importedOnly = curriculumRecords.filter(curriculumRecord => curriculumRecord.sourceType === 'excel' && !curriculumRecord.isManual && !curriculumRecord.sourceMissing);
            const oldUserDocs = Array.isArray(savedDocs) ? savedDocs.filter(storedDocument => storedDocument.sourceType !== 'legacy') : [];
            documents = [...createLegacyDocumentRecords(importedOnly), ...oldUserDocs];
            autoImported = true;
        }
        else if (Array.isArray(savedRecords) && savedRecords.length) {
            curriculumRecords = savedRecords;
            documents = Array.isArray(savedDocs) ? savedDocs : createLegacyDocumentRecords(curriculumRecords);
        }
        else {
            curriculumRecords = (sourceData.records || []).map(normalizeImportedCurriculum);
            documents = Array.isArray(savedDocs) ? savedDocs : createLegacyDocumentRecords(curriculumRecords);
        }
        sourceInfo = { ...freshMeta };
        if (!isExcel && Array.isArray(savedRecords) && savedRecords.length && savedSource?.source === 'xlsx') {
            sourceInfo = {
                ...savedSource,
                note: freshMeta.note
                    ? `ไม่สามารถตรวจสอบ Excel ผ่าน Local Server ได้ (${freshMeta.note}) จึงแสดงข้อมูลที่นำเข้าครั้งล่าสุดจาก Browser`
                    : 'ไม่พบไฟล์ Excel ในโฟลเดอร์ data ขณะนี้ จึงแสดงข้อมูลที่นำเข้าครั้งล่าสุดจาก Browser'
            };
        }
        else if (freshMeta.note) {
            sourceInfo.note = freshMeta.note;
        }
        persistCurricula();
        persistDocuments();
        writeStoredJson(STORAGE_KEYS.source, sourceInfo);
        return { autoImported, importedCount: curriculumRecords.filter(curriculumRecord => curriculumRecord.sourceType === 'excel' && !curriculumRecord.isManual && !curriculumRecord.sourceMissing).length };
    }
    function persistCurricula() {
        return writeStoredJson(STORAGE_KEYS.records, curriculumRecords);
    }

    function persistDocuments() {
        return writeStoredJson(STORAGE_KEYS.documents, documents);
    }
    function normalizeDocumentUiLanguage() {
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        const textNodes = [];
        while (walker.nextNode())
            textNodes.push(walker.currentNode);
        textNodes.forEach(node => {
            node.nodeValue = node.nodeValue.replace(/หนังสือ/g, 'เอกสาร');
        });
        getElementById('exportAudit')?.remove();
        ['documentSearch', 'documentTitle', 'documentDate', 'documentDatePicker', 'documentRefNo', 'documentUrl'].forEach(id => {
            const element = getElementById(id);
            if (element?.placeholder)
                element.placeholder = element.placeholder.replace(/หนังสือ/g, 'เอกสาร');
            if (element?.title)
                element.title = element.title.replace(/หนังสือ/g, 'เอกสาร');
        });
    }
    async function initialize() {
        currentUser = getSessionUser();
        if (!currentUser) {
            localStorage.removeItem(STORAGE_KEYS.session);
            window.location.replace('index.html');
            return;
        }
        setUserChrome();
        let importNotice = null;
        try {
            const source = await fetchCurriculumSourceData();
            const loadResult = initializeCurriculumData(source);
            if (loadResult.autoImported) {
                addAudit('นำเข้าข้อมูลหลักสูตรจาก Excel', `${source.sourceFile || source.metadata?.sourceFile || 'ไฟล์ Excel'} · ${loadResult.importedCount} หลักสูตร`);
                importNotice = `อ่านข้อมูลจาก Excel แล้ว ${formatNumber(loadResult.importedCount)} หลักสูตร`;
            }
        }
        catch (error) {
            sourceInfo = { source: 'error', error: error.message };
            curriculumRecords = readStoredJson(STORAGE_KEYS.records, []);
            documents = readStoredJson(STORAGE_KEYS.documents, []);
            auditEntries = readStoredJson(STORAGE_KEYS.audit, []);
            showToast('อ่านข้อมูลตั้งต้นไม่สำเร็จ: ' + error.message);
        }
        renderCurriculumSuggestions();
        bindEvents();
        updateNavigationCounts();
        renderDashboard();
        renderDocuments();
        renderCurriculumList();
        renderDataQualityReview();
        renderUserManagement();
        renderAuditLog();
        normalizeDocumentUiLanguage();
        showWorkspaceView('dashboard');
        const courseHash = window.location.hash.match(/^#course=(.+)$/);
        if (courseHash) {
            const hashCurriculumId = decodeURIComponent(courseHash[1]);
            if (getActiveCurriculum(hashCurriculumId))
                openCurriculumDetail(hashCurriculumId);
        }
        if (importNotice)
            showToast(importNotice);
        else if (sourceInfo.note)
            showToast(sourceInfo.note);
    }
    function setUserChrome() {
        const initial = toText(currentUser.displayName).trim().charAt(0) || 'U';
        getElementById('topUserName').textContent = currentUser.displayName;
        getElementById('topUserRole').textContent = isAdmin() ? 'IT Administrator' : 'เจ้าหน้าที่';
        getElementById('topAvatar').textContent = initial;
        getElementById('topbarDate').textContent = new Date().toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: 'numeric' });
        queryAll('.admin-only').forEach(adminElement => adminElement.classList.toggle('hidden', !isAdmin()));
        renderUserSwitcher();
    }
    function renderUserSwitcher() {
        const menu = getElementById('userSwitchMenu');
        if (!menu)
            return;
        const activeUsers = users.filter(user => user.active);
        menu.innerHTML = `<div class="user-switch-heading">สลับบัญชีสำหรับทดลอง</div>${activeUsers.map(user => `<button type="button" class="user-switch-option ${user.id === currentUser.id ? 'current' : ''}" data-switch-user="${escapeHtml(user.id)}" role="menuitem"><span class="user-switch-avatar">${escapeHtml(toText(user.displayName).trim().charAt(0) || 'U')}</span><span class="user-switch-name"><strong>${escapeHtml(user.displayName)}</strong><small>${user.role === 'admin' ? 'IT Administrator' : 'Staff'} · ${escapeHtml(user.username)}</small></span>${user.id === currentUser.id ? '<span class="user-switch-current">ใช้งานอยู่</span>' : ''}</button>`).join('')}<div class="user-switch-note">การสลับบัญชีนี้ใช้สำหรับทดลอง Mockup เท่านั้น</div>`;
    }
    function switchDemoUser(userId) {
        const target = users.find(user => user.id === userId && user.active);
        if (!target || target.id === currentUser.id) {
            closeUserSwitcher();
            return;
        }
        addAudit('สลับบัญชีสำหรับทดลอง', `จาก ${currentUser.username} เป็น ${target.username}`);
        currentUser = target;
        writeStoredJson(STORAGE_KEYS.session, { userId: target.id });
        closeUserSwitcher();
        setUserChrome();
        if (!isAdmin() && ['users', 'audit', 'settings'].includes(currentView))
            showWorkspaceView('dashboard');
        else {
            updateNavigationCounts();
            if (currentView === 'users')
                renderUserManagement();
            if (currentView === 'audit')
                renderAuditLog();
        }
        showToast(`สลับเป็น ${target.displayName} แล้ว`);
    }
    function closeUserSwitcher() {
        getElementById('userSwitchMenu')?.classList.add('hidden');
        getElementById('topUserMenu')?.setAttribute('aria-expanded', 'false');
    }
    function updateNavigationCounts() {
        getElementById('navDocumentCount').textContent = formatNumber(documents.filter(documentRecord => !documentRecord.isDeleted).length);
        getElementById('navCurriculumCount').textContent = formatNumber(getActiveCurricula().length);
        getElementById('navIssueCount').textContent = formatNumber(buildDataQualityIssues().length);
    }
    function showWorkspaceView(viewName) {
        const adminViews = ['users', 'audit', 'settings'];
        if (adminViews.includes(viewName) && !isAdmin())
            viewName = 'dashboard';
        currentView = viewName;
        document.body.classList.toggle('curriculum-view-active', viewName === 'curricula');
        queryAll('.view-section').forEach(viewSection => viewSection.classList.add('hidden'));
        const target = getElementById('view-' + viewName);
        if (target)
            target.classList.remove('hidden');
        queryAll('.nav-link[data-view]').forEach(navigationButton => navigationButton.classList.toggle('active', navigationButton.dataset.view === viewName || (viewName === 'document-detail' && navigationButton.dataset.view === 'documents') || (viewName === 'course-detail' && navigationButton.dataset.view === 'curricula')));
        const labels = { dashboard: 'ภาพรวม', documents: 'คลังเอกสาร', 'document-detail': 'รายละเอียดเอกสาร', curricula: 'คลังหลักสูตร', 'course-detail': 'รายละเอียดหลักสูตร', quality: 'ตรวจสอบข้อมูล', users: 'จัดการผู้ใช้งาน', audit: 'ประวัติการทำงาน', settings: 'ตั้งค่าระบบ' };
        getElementById('breadcrumbCurrent').textContent = labels[viewName] || 'ภาพรวม';
        getElementById('sidebar').classList.remove('open');
        window.scrollTo({ top: 0, behavior: 'smooth' });
        if (viewName !== 'documents' && viewName !== 'document-detail')
            linkTargetCurriculumId = null;
        if (viewName === 'dashboard')
            renderDashboard();
        if (viewName === 'documents')
            renderDocuments();
        if (viewName === 'curricula')
            renderCurriculumList();
        if (viewName === 'document-detail')
            renderDocumentDetailView();
        if (viewName === 'course-detail')
            renderCurriculumDetail();
        if (viewName === 'quality')
            renderDataQualityReview();
        if (viewName === 'users')
            renderUserManagement();
        if (viewName === 'audit')
            renderAuditLog();
        if (viewName === 'settings')
            renderSystemSettings();
    }
    function bindEvents() {
        queryAll('[data-view]').forEach(viewButton => viewButton.addEventListener('click', () => showWorkspaceView(viewButton.dataset.view)));
        queryAll('[data-go]').forEach(navigationLink => navigationLink.addEventListener('click', () => showWorkspaceView(navigationLink.dataset.go)));
        getElementById('mobileMenu').addEventListener('click', () => getElementById('sidebar').classList.toggle('open'));
        getElementById('topUserMenu').addEventListener('click', () => { const menu = getElementById('userSwitchMenu'); const opening = menu.classList.contains('hidden'); menu.classList.toggle('hidden', !opening); getElementById('topUserMenu').setAttribute('aria-expanded', String(opening)); });
        getElementById('userSwitchMenu').addEventListener('click', event => {
            const option = event.target.closest('[data-switch-user]');
            if (option)
                switchDemoUser(option.dataset.switchUser);
        });
        document.addEventListener('click', event => {
            if (!event.target.closest('.top-user-switcher'))
                closeUserSwitcher();
        });
        getElementById('dashboardSearchForm').addEventListener('submit', event => { event.preventDefault(); getElementById('curriculumSearch').value = normalizeWhitespace(getElementById('dashboardCourseSearch').value); curriculumPage = 1; showWorkspaceView('curricula'); });
        getElementById('dashboardAddCourse').addEventListener('click', () => openCurriculumForm());
        getElementById('addCurriculumFromEmpty').addEventListener('click', () => openCurriculumForm());
        getElementById('logoutBtn').addEventListener('click', () => { addAudit('ออกจากระบบ', 'ออกจากระบบ'); localStorage.removeItem(STORAGE_KEYS.session); window.location.href = 'index.html'; });
        getElementById('dashboardAddDocument').addEventListener('click', () => openDocumentForm());
        getElementById('addDocumentBtn').addEventListener('click', () => openDocumentForm());
        getElementById('documentForm').addEventListener('submit', saveDocument);
        getElementById('documentFile').addEventListener('change', handleDocumentFileChange);
        getElementById('documentSearch').addEventListener('input', renderDocuments);
        getElementById('documentCategory').addEventListener('change', renderDocuments);
        getElementById('documentLinkState').addEventListener('change', renderDocuments);
        getElementById('documentRows').addEventListener('click', event => {
            const open = event.target.closest('[data-open-document]');
            const edit = event.target.closest('[data-edit-document]');
            if (open)
                openDocumentDetail(open.dataset.openDocument);
            if (edit)
                openDocumentForm(edit.dataset.editDocument);
        });
        getElementById('recentDocuments').addEventListener('click', event => {
            const open = event.target.closest('[data-open-document]');
            if (open)
                openDocumentDetail(open.dataset.openDocument);
        });
        getElementById('editDocumentBtn').addEventListener('click', () => openDocumentForm(activeDocumentId));
        getElementById('saveDocumentLinks').addEventListener('click', saveDocumentCurriculumLinks);
        getElementById('downloadCurrentPdf').addEventListener('click', downloadCurrentPdfFile);
        getElementById('courseSearchForDocument').addEventListener('input', renderCourseSelectionList);
        getElementById('coursePickerResults').addEventListener('change', handleCoursePickerChange);
        getElementById('selectedCourseList').addEventListener('click', event => {
            const remove = event.target.closest('[data-remove-selected]');
            if (remove) {
                selectedCurriculumIds.delete(remove.dataset.removeSelected);
                renderDocumentDetailView();
            }
        });
        getElementById('recentCurriculumList').addEventListener('click', event => {
            const open = event.target.closest('[data-open-recent-course]');
            if (open)
                openCurriculumDetail(open.dataset.openRecentCourse);
        });
        getElementById('recentCurriculumList').addEventListener('change', handleCoursePickerChange);
        getElementById('addCourseFromDocument').addEventListener('click', () => openCurriculumForm());
        getElementById('openPdfNewTab').addEventListener('click', openCurrentPdf);
        getElementById('curriculumSearch').addEventListener('input', () => { curriculumPage = 1; renderCurriculumList(); });
        getElementById('curriculumFaculty').addEventListener('change', () => { curriculumPage = 1; renderCurriculumList(); });
        getElementById('curriculumDegree').addEventListener('change', () => { curriculumPage = 1; renderCurriculumList(); });
        getElementById('curriculumRows').addEventListener('click', event => {
            const docButton = event.target.closest('[data-course-documents]');
            const open = event.target.closest('[data-open-course]');
            const edit = event.target.closest('[data-edit-course]');
            if (docButton) {
                openCourseDocumentPicker(docButton.dataset.courseDocuments, docButton.dataset.docCategory);
                return;
            }
            if (open)
                openCurriculumDetail(open.dataset.openCourse);
            if (edit)
                openCurriculumForm(edit.dataset.editCourse);
        });
        getElementById('backFromDocumentDetail').addEventListener('click', () => {
            const returnCourse = getActiveCurriculum(documentReturnCourseId);
            if (returnCourse) {
                activeCurriculumId = returnCourse.internalId;
                documentReturnCourseId = null;
                showWorkspaceView('course-detail');
            }
            else {
                documentReturnCourseId = null;
                showWorkspaceView('documents');
            }
        });
        getElementById('courseDocumentPickerRows').addEventListener('click', event => {
            const open = event.target.closest('[data-pick-course-document]');
            if (!open)
                return;
            const courseId = documentPickerCurriculumId;
            closeModal('courseDocumentPickerModal');
            openDocumentDetail(open.dataset.pickCourseDocument, null, courseId);
        });
        getElementById('curriculumPagination').addEventListener('click', event => {
            const btn = event.target.closest('[data-course-page]');
            if (btn && !btn.disabled) {
                curriculumPage = Number(btn.dataset.coursePage);
                renderCurriculumList();
                getElementById('curriculumTableScroll').scrollTop = 0;
            }
        });
        getElementById('curriculumPagination').addEventListener('submit', event => {
            const form = event.target.closest('#coursePageJumpForm');
            if (!form)
                return;
            event.preventDefault();
            const input = form.querySelector('input[name="page"]'), pages = Number(input.max);
            const page = Number(input.value);
            if (!Number.isInteger(page) || page < 1 || page > pages) {
                showToast(`กรุณากรอกหมายเลขหน้าระหว่าง 1 ถึง ${pages}`);
                input.focus();
                return;
            }
            curriculumPage = page;
            renderCurriculumList();
            getElementById('curriculumTableScroll').scrollTop = 0;
        });
        getElementById('addCurriculumBtn').addEventListener('click', () => openCurriculumForm());
        getElementById('curriculumForm').addEventListener('submit', saveCurriculumForm);
        DATE_INPUTS.forEach(inputId => {
            const input = getElementById(inputId), picker = getElementById(inputId + 'Picker');
            input.addEventListener('blur', () => { input.value = normalizeSixDigitThaiDate(input.value); picker.value = pickerDateFromValue(input.value); });
            picker.addEventListener('change', () => {
                if (picker.value)
                    input.value = formatIsoDateThai(picker.value);
            });
        });
        getElementById('documentDate').addEventListener('blur', () => { getElementById('documentDate').value = normalizeSixDigitThaiDate(getElementById('documentDate').value); getElementById('documentDatePicker').value = pickerDateFromValue(getElementById('documentDate').value); });
        getElementById('documentDatePicker').addEventListener('change', () => {
            if (getElementById('documentDatePicker').value)
                getElementById('documentDate').value = formatIsoDateThai(getElementById('documentDatePicker').value);
        });
        getElementById('editCurriculumBtn').addEventListener('click', () => openCurriculumForm(activeCurriculumId));
        getElementById('deleteCurriculumBtn').addEventListener('click', deleteCurriculumRecord);
        getElementById('showOriginalDataBtn').addEventListener('click', () => getElementById('originalDataPanel').classList.toggle('hidden'));
        getElementById('saveCourseDocumentChanges').addEventListener('click', savePendingCourseDocumentUnlinks);
        getElementById('courseInfoFields').addEventListener('click', event => {
            const open = event.target.closest('[data-open-course]');
            if (open)
                openCurriculumDetail(open.dataset.openCourse);
        });
        getElementById('courseChangeHistory').addEventListener('click', event => {
            const evidence = event.target.closest('[data-open-evidence]');
            if (evidence)
                openDocumentDetail(evidence.dataset.openEvidence);
        });
        getElementById('courseDocumentsList').addEventListener('click', event => {
            const open = event.target.closest('[data-open-document]');
            const unlink = event.target.closest('[data-unlink-document]');
            const cancelUnlink = event.target.closest('[data-cancel-unlink-document]');
            if (open) {
                openDocumentDetail(open.dataset.openDocument, null, activeCurriculumId);
                return;
            }
            if (unlink) {
                const selectedDocument = getActiveDocument(unlink.dataset.unlinkDocument);
                if (selectedDocument && (selectedDocument.programIds || []).includes(activeCurriculumId)) {
                    pendingUnlinkDocumentIds.add(selectedDocument.id);
                    renderCurriculumDetail();
                    showToast('ทำเครื่องหมายรอนำออกแล้ว กด “บันทึกข้อมูล” เพื่อยืนยัน');
                }
                return;
            }
            if (cancelUnlink) {
                pendingUnlinkDocumentIds.delete(cancelUnlink.dataset.cancelUnlinkDocument);
                renderCurriculumDetail();
                showToast('ยกเลิกรายการนำออกแล้ว');
            }
        });
        getElementById('linkDocumentToCourse').addEventListener('click', () => { linkTargetCurriculumId = activeCurriculumId; showWorkspaceView('documents'); showToast('เลือกเอกสารที่ต้องการเชื่อมโยงกับหลักสูตรนี้'); });
        getElementById('qualityFilter').addEventListener('change', renderDataQualityReview);
        getElementById('qualityRows').addEventListener('click', event => {
            const edit = event.target.closest('[data-edit-issue]');
            if (edit)
                openCurriculumForm(edit.dataset.editIssue);
        });
        getElementById('qualitySuggestionRows').addEventListener('click', event => {
            const open = event.target.closest('[data-open-course]');
            const create = event.target.closest('[data-create-suggestion]');
            if (open)
                openCurriculumDetail(open.dataset.openCourse);
            if (create) {
                openCurriculumForm();
                getElementById('editProgram').value = create.dataset.createSuggestion;
            }
        });
        getElementById('reloadExcelBtn').addEventListener('click', reloadExcelSourceData);
        getElementById('addUserBtn').addEventListener('click', () => getElementById('userModal').classList.remove('hidden'));
        getElementById('userForm').addEventListener('submit', saveUser);
        getElementById('clearPrototypeData').addEventListener('click', clearLocalPrototypeData);
        queryAll('[data-close-modal]').forEach(closeButton => closeButton.addEventListener('click', () => closeModal(closeButton.dataset.closeModal)));
        queryAll('.modal-backdrop').forEach(modalBackdrop => modalBackdrop.addEventListener('click', event => {
            if (event.target === modalBackdrop)
                closeModal(modalBackdrop.id);
        }));
        document.addEventListener('click', event => {
            if (window.innerWidth <= 800 && getElementById('sidebar').classList.contains('open') && !event.target.closest('#sidebar') && !event.target.closest('#mobileMenu'))
                getElementById('sidebar').classList.remove('open');
        });
    }
    function closeModal(modalId) {
        getElementById(modalId)?.classList.add('hidden');
    }

    function openModal(modalId) {
        getElementById(modalId)?.classList.remove('hidden');
    }
    function buildSourceStatusMessage(curriculumCount) {
        if (sourceInfo.source === 'xlsx') {
            const sourceFileName = sourceInfo.sourceFile || 'ไฟล์ Excel';
            const note = sourceInfo.note ? ` · ${sourceInfo.note}` : '';
            return `แหล่งข้อมูลหลักสูตร: ${sourceFileName} · ${formatNumber(curriculumCount)} รายการ${note}`;
        }
        if (sourceInfo.source === 'error') {
            return `อ่านข้อมูล Excel ไม่สำเร็จ: ${sourceInfo.error || 'ตรวจสอบไฟล์ในโฟลเดอร์ data'}`;
        }
        const note = sourceInfo.note
            ? ` · ${sourceInfo.note}`
            : ' · หากต้องการอ่าน Excel จริง ให้เปิดระบบผ่าน start-local.bat';
        return `แหล่งข้อมูลหลักสูตร: ข้อมูลตั้งต้น · ${formatNumber(curriculumCount)} รายการ${note}`;
    }
    function renderDashboard() {
        const activeDocuments = documents.filter(documentRecord => !documentRecord.isDeleted);
        const activeCurricula = getActiveCurricula();
        const linkedCurriculumIds = new Set(activeDocuments.flatMap(documentRecord => documentRecord.programIds || []));
        const unlinkedDocumentCount = activeDocuments.filter(documentRecord => !(documentRecord.programIds || []).length).length;
        getElementById('statDocuments').textContent = formatNumber(activeDocuments.length);
        getElementById('statCurricula').textContent = formatNumber(activeCurricula.length);
        getElementById('statLinked').textContent = formatNumber(linkedCurriculumIds.size);
        getElementById('statUnlinked').textContent = formatNumber(unlinkedDocumentCount);
        const sourceStatus = buildSourceStatusMessage(activeCurricula.length);
        getElementById('sourceBannerText').textContent = sourceStatus;
        getElementById('settingsSourceInfo').textContent = `${sourceStatus} · ระบบอ่านอย่างเดียว ไม่เขียนกลับไปแก้ไขไฟล์ Excel`;
        const recentDocuments = [...activeDocuments].sort((firstDocument, secondDocument) => toText(secondDocument.uploadedAt).localeCompare(toText(firstDocument.uploadedAt))).slice(0, 5);
        getElementById('recentDocuments').innerHTML = recentDocuments.length ? recentDocuments.map(recentDocument => `<div class="workspace-recent-item"><div class="workspace-pdf-icon"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i></div><div class="workspace-recent-main"><strong>${escapeHtml(recentDocument.title)}</strong><small>${escapeHtml(getDocumentCategoryLabel(recentDocument.category))} · ${escapeHtml(recentDocument.fileName || 'ลิงก์จากทะเบียนเดิม')}</small></div><div class="workspace-recent-side"><span class="workspace-doc-count">${(recentDocument.programIds || []).length} หลักสูตร</span><button class="btn btn-outline btn-sm" data-open-document="${escapeHtml(recentDocument.id)}">เปิด</button></div></div>`).join('') : '<div class="workspace-empty-inline">ยังไม่มีเอกสารในคลัง</div>';
        const linkedDocumentCount = activeDocuments.length - unlinkedDocumentCount;
        const linkedPercentage = activeDocuments.length
            ? Math.round(linkedDocumentCount / activeDocuments.length * 100)
            : 0;
        getElementById('linkSummary').innerHTML = `<div class="workspace-summary-row"><span>เชื่อมโยงหลักสูตรแล้ว</span><strong>${formatNumber(linkedDocumentCount)} ฉบับ</strong><div class="workspace-summary-track"><div class="workspace-summary-fill" style="width:${linkedPercentage}%"></div></div></div><div class="workspace-summary-row"><span>ยังไม่ได้เลือกหลักสูตร</span><strong>${formatNumber(unlinkedDocumentCount)} ฉบับ</strong><div class="workspace-summary-track"><div class="workspace-summary-fill" style="width:${activeDocuments.length ? Math.round(unlinkedDocumentCount / activeDocuments.length * 100) : 0}%;background:#c7c5ba"></div></div></div><div class="workspace-summary-row"><span>จำนวนความเชื่อมโยงทั้งหมด</span><strong>${formatNumber(activeDocuments.reduce((totalLinks, documentRecord) => totalLinks + (documentRecord.programIds || []).length, 0))} รายการ</strong></div>`;
        updateNavigationCounts();
    }
    function getDocumentCategoryLabel(category) {
        if (category === 'gp') return 'ก.พ.';
        if (category === 'kks') return 'ก.ค.ศ.';
        return 'อื่น ๆ';
    }

    function renderDocumentLinkStatus(documentRecord) {
        const linkedCurriculumCount = (documentRecord.programIds || []).length;
        return linkedCurriculumCount
            ? `<span class="workspace-pill green">เชื่อมโยง ${linkedCurriculumCount} หลักสูตร</span>`
            : '<span class="workspace-pill orange">ยังไม่เชื่อมโยง</span>';
    }
    function renderDocuments() {
        const searchQuery = normalizeWhitespace(
            getElementById('documentSearch').value
        ).toLocaleLowerCase('th');
        const selectedCategory = getElementById('documentCategory').value;
        const selectedLinkState = getElementById('documentLinkState').value;

        const visibleDocuments = documents
            .filter(documentRecord => !documentRecord.isDeleted)
            .filter(documentRecord => {
                const searchableText = [
                    documentRecord.title,
                    documentRecord.fileName,
                    documentRecord.referenceNo,
                    documentRecord.notes,
                    documentRecord.sourceUrl,
                    getDocumentCategoryLabel(documentRecord.category)
                ].join(' ').toLocaleLowerCase('th');
                const linkedCurriculumCount = (documentRecord.programIds || []).length;
                const matchesSearch = !searchQuery || searchableText.includes(searchQuery);
                const matchesCategory = !selectedCategory || documentRecord.category === selectedCategory;
                const matchesLinkState = !selectedLinkState || (
                    selectedLinkState === 'linked'
                        ? linkedCurriculumCount > 0
                        : linkedCurriculumCount === 0
                );

                return matchesSearch && matchesCategory && matchesLinkState;
            })
            .sort((firstDocument, secondDocument) =>
                toText(secondDocument.uploadedAt).localeCompare(toText(firstDocument.uploadedAt))
            );

        getElementById('documentCountLabel').textContent = `${formatNumber(visibleDocuments.length)} รายการ`;
        getElementById('documentRows').innerHTML = visibleDocuments.map(documentRecord => `<article class="workspace-document-card"><div class="workspace-pdf-icon"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i></div><div class="workspace-document-card-main"><h3>${escapeHtml(documentRecord.title)}</h3><div class="workspace-document-card-meta"><span class="workspace-pill ${documentRecord.category === 'gp' ? '' : 'gray'}">${escapeHtml(getDocumentCategoryLabel(documentRecord.category))}</span><span>${escapeHtml(documentRecord.fileName || 'Google Drive')}</span>${documentRecord.referenceNo ? `<span>เลขที่ ${escapeHtml(documentRecord.referenceNo)}</span>` : ''}</div><div class="workspace-document-card-foot">${renderDocumentLinkStatus(documentRecord)}<div><button class="btn btn-outline btn-sm" data-open-document="${escapeHtml(documentRecord.id)}">เปิดและจัดการ</button> <button class="btn btn-outline btn-sm" data-edit-document="${escapeHtml(documentRecord.id)}">แก้ไข</button></div></div></div></article>`).join('');
        getElementById('documentsEmpty').classList.toggle('hidden', visibleDocuments.length > 0);

        if (linkTargetCurriculumId) {
            getElementById('documentCountLabel').textContent += ' · เลือกเอกสารเพื่อเชื่อมโยงกับหลักสูตรที่เลือก';
        }
    }
    function openDocumentDetail(documentId, addCurriculumId, returnToCurriculumId) {
        const documentRecord = getActiveDocument(documentId);
        if (!documentRecord)
            return;
        activeDocumentId = documentId;
        selectedCurriculumIds = new Set(documentRecord.programIds || []);
        const target = addCurriculumId || linkTargetCurriculumId;
        if (target)
            selectedCurriculumIds.add(target);
        documentReturnCourseId = returnToCurriculumId || addCurriculumId || null;
        linkTargetCurriculumId = null;
        getElementById('courseSearchForDocument').value = '';
        showWorkspaceView('document-detail');
    }
    function openCourseDocumentPicker(curriculumId, category) {
        const curriculumRecord = getActiveCurriculum(curriculumId);
        if (!curriculumRecord)
            return;
        const categoryDocuments = getDocumentsForCurriculum(curriculumId)
            .filter(documentRecord => documentRecord.category === category);
        if (!categoryDocuments.length) {
            showToast('ยังไม่มีเอกสารประเภทนี้');
            return;
        }
        if (categoryDocuments.length === 1) {
            openDocumentDetail(categoryDocuments[0].id, null, curriculumId);
            return;
        }
        documentPickerCurriculumId = curriculumId;
        const label = getDocumentCategoryLabel(category);
        getElementById('courseDocumentPickerTitle').textContent = `เอกสาร ${label}`;
        getElementById('courseDocumentPickerSubtitle').textContent = `${curriculumRecord.program} · พบเอกสาร ${categoryDocuments.length} ฉบับ เลือกเอกสารที่ต้องการเปิด`;
        getElementById('courseDocumentPickerRows').innerHTML = categoryDocuments.map((documentRecord, index) => `<div class="workspace-course-document-picker-item"><div class="workspace-pdf-icon"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i></div><div class="workspace-course-document-picker-main"><strong>${escapeHtml(documentRecord.title || 'เอกสารรับรอง ' + label)}</strong><small>${escapeHtml(documentRecord.referenceNo ? 'เลขที่ ' + documentRecord.referenceNo + ' · ' : '')}${escapeHtml(documentRecord.documentDate || 'ไม่ระบุวันที่')} · ${escapeHtml(documentRecord.fileName || 'ลิงก์ Google Drive')}</small><small>เอกสารลำดับ ${index + 1}</small></div><button class="btn btn-outline btn-sm" data-pick-course-document="${escapeHtml(documentRecord.id)}">เปิดเอกสาร</button></div>`).join('');
        openModal('courseDocumentPickerModal');
    }
    async function renderDocumentDetailView() {
        const documentRecord = getActiveDocument(activeDocumentId);
        if (!documentRecord) {
            showWorkspaceView('documents');
            return;
        }
        getElementById('documentDetailTitle').textContent = documentRecord.title;
        getElementById('documentDetailTypeBadge').textContent = getDocumentCategoryLabel(documentRecord.category);
        getElementById('documentDetailMeta').textContent = `${getDocumentCategoryLabel(documentRecord.category)} · ${documentRecord.fileName || 'ลิงก์ Google Drive'}${documentRecord.referenceNo ? ' · เลขที่ ' + documentRecord.referenceNo : ''}`;
        const backButton = getElementById('backFromDocumentDetail');
        backButton.innerHTML = getActiveCurriculum(documentReturnCourseId) ? '<i class="bi bi-arrow-left" aria-hidden="true"></i> กลับไปหน้ารายละเอียดหลักสูตร' : '<i class="bi bi-arrow-left" aria-hidden="true"></i> กลับไปคลังเอกสาร';
        getElementById('pdfViewerFilename').textContent = documentRecord.fileName || documentRecord.title;
        const viewer = getElementById('documentPdfViewer');
        viewer.innerHTML = '<div class="pdf-fallback">กำลังเปิดเอกสาร…</div>';
        if (previewObjectUrl) {
            URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = null;
        }
        try {
            const stored = await getStoredPdfFile(documentRecord.id);
            if (stored?.blob) {
                previewObjectUrl = URL.createObjectURL(stored.blob);
                viewer.innerHTML = `<iframe title="${escapeHtml(documentRecord.title)}" src="${previewObjectUrl}"></iframe>`;
            }
            else if (documentRecord.sourceUrl) {
                viewer.innerHTML = `<iframe title="${escapeHtml(documentRecord.title)}" src="${escapeHtml(buildDrivePreviewUrl(documentRecord.sourceUrl))}" loading="lazy"></iframe>`;
            }
            else
                viewer.innerHTML = '<div class="pdf-fallback">ไม่พบไฟล์ PDF หรือ URL ของเอกสาร</div>';
        }
        catch (error) {
            viewer.innerHTML = '<div class="pdf-fallback">ไม่สามารถเปิดไฟล์ PDF ในเบราว์เซอร์นี้ได้</div>';
        }
        renderCourseSelectionList();
        renderRecentCurricula();
        renderSelectedCurricula();
    }
    function renderCourseSelectionList() {
        const searchQuery = normalizeWhitespace(getElementById('courseSearchForDocument').value).toLocaleLowerCase('th');
        const matches = getActiveCurricula().filter(curriculumRecord => !searchQuery || [curriculumRecord.faculty, curriculumRecord.program, curriculumRecord.degree].join(' ').toLocaleLowerCase('th').includes(searchQuery));
        getElementById('coursePickerResults').innerHTML = matches.length ? matches.map(curriculumRecord => {
            const relatedDocuments = getDocumentsForCurriculum(curriculumRecord.internalId);
            const hasGp = relatedDocuments.some(item => item.category === 'gp' && isCurrentDocumentForCurriculum(item, curriculumRecord.internalId, relatedDocuments));
            const hasKks = relatedDocuments.some(item => item.category === 'kks' && isCurrentDocumentForCurriculum(item, curriculumRecord.internalId, relatedDocuments));
            return `<label class="workspace-course-option"><input type="checkbox" data-toggle-course="${escapeHtml(curriculumRecord.internalId)}" ${selectedCurriculumIds.has(curriculumRecord.internalId) ? 'checked' : ''}><span><strong><a href="workspace.html#course=${encodeURIComponent(curriculumRecord.internalId)}" target="_blank" rel="noopener" data-open-course-new="${escapeHtml(curriculumRecord.internalId)}">${escapeHtml(curriculumRecord.program || 'ไม่ระบุชื่อหลักสูตร')}</a></strong><small>${escapeHtml(curriculumRecord.faculty || 'ไม่ระบุคณะ')} · ${escapeHtml(curriculumRecord.degree || 'ไม่ระบุระดับ')} · ลำดับ ${escapeHtml(curriculumRecord.rowNo)}</small><small class="workspace-course-statuses"><span class="workspace-status-badge ${hasGp ? 'has' : 'none'}">${hasGp ? 'มี ก.พ.' : 'ไม่มี ก.พ.'}</span><span class="workspace-status-badge ${hasKks ? 'has' : 'none'}">${hasKks ? 'มี ก.ค.ศ.' : 'ไม่มี ก.ค.ศ.'}</span></small></span></label>`;
        }).join('') : '<div class="workspace-empty-inline">ไม่พบหลักสูตรที่ค้นหา</div>';
    }
    function renderRecentCurricula() {
        const recent = [...recentCurriculumIds].map(getActiveCurriculum).filter(Boolean);
        const section = getElementById('recentCurriculumSection');
        section.classList.toggle('hidden', recent.length === 0);
        getElementById('recentCurriculumList').innerHTML = recent.map(record => {
            const relatedDocuments = getDocumentsForCurriculum(record.internalId);
            const hasGp = relatedDocuments.some(item => item.category === 'gp' && isCurrentDocumentForCurriculum(item, record.internalId, relatedDocuments));
            const hasKks = relatedDocuments.some(item => item.category === 'kks' && isCurrentDocumentForCurriculum(item, record.internalId, relatedDocuments));
            return `<label class="workspace-course-option workspace-recent-curriculum"><input type="checkbox" data-toggle-course="${escapeHtml(record.internalId)}" ${selectedCurriculumIds.has(record.internalId) ? 'checked' : ''}><span><strong><a href="workspace.html#course=${encodeURIComponent(record.internalId)}" target="_blank" rel="noopener" data-open-recent-course="${escapeHtml(record.internalId)}">${escapeHtml(record.program || 'ไม่ระบุชื่อหลักสูตร')}</a></strong><small>${escapeHtml(record.faculty || 'ไม่ระบุคณะ')} · ${escapeHtml(record.degree || 'ไม่ระบุระดับ')} · ลำดับ ${escapeHtml(record.rowNo)}</small><small class="workspace-course-statuses"><span class="workspace-status-badge ${hasGp ? 'has' : 'none'}">${hasGp ? 'มี ก.พ.' : 'ไม่มี ก.พ.'}</span><span class="workspace-status-badge ${hasKks ? 'has' : 'none'}">${hasKks ? 'มี ก.ค.ศ.' : 'ไม่มี ก.ค.ศ.'}</span></small></span></label>`;
        }).join('');
    }
    function handleCoursePickerChange(event) {
        const input = event.target.closest('[data-toggle-course]');
        if (!input)
            return;
        toggleCurriculumSelection(input.dataset.toggleCourse, input.checked);
    }
    function toggleCurriculumSelection(curriculumId, checked) {
        if (checked === undefined)
            checked = !selectedCurriculumIds.has(curriculumId);
        if (checked)
            selectedCurriculumIds.add(curriculumId);
        else
            selectedCurriculumIds.delete(curriculumId);
        renderSelectedCurricula();
        renderCourseSelectionList();
    }
    function renderSelectedCurricula() {
        const chosen = [...selectedCurriculumIds].map(getActiveCurriculum).filter(Boolean);
        getElementById('selectedCourseCount').textContent = `เลือกแล้ว ${chosen.length} รายการ`;
        getElementById('selectedCourseHint').textContent = chosen.length ? `ตรวจสอบก่อนบันทึก ${chosen.length} หลักสูตร` : 'ยังไม่ได้เลือกหลักสูตร';
        getElementById('selectedCourseList').innerHTML = chosen.length ? chosen.map(curriculumRecord => `<div class="workspace-selected-item"><span><strong>${escapeHtml(curriculumRecord.program)}</strong><br>${escapeHtml(curriculumRecord.faculty || 'ไม่ระบุคณะ')}</span><button title="นำออก" aria-label="นำหลักสูตรออก" data-remove-selected="${escapeHtml(curriculumRecord.internalId)}"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>`).join('') : '<div class="workspace-empty-inline">ยังไม่มีหลักสูตรที่เลือก</div>';
    }
    function saveDocumentCurriculumLinks() {
        const documentRecord = getActiveDocument(activeDocumentId);
        if (!documentRecord)
            return;
        const valid = [...selectedCurriculumIds].filter(curriculumId => getActiveCurriculum(curriculumId));
        const linkedDocumentsByCurriculum = new Map(valid.map(curriculumId => [curriculumId, getDocumentsForCurriculum(curriculumId)]));
        valid.forEach(curriculumId => {
            const relatedDocuments = linkedDocumentsByCurriculum.get(curriculumId) || [];
            relatedDocuments.filter(previousDocument => previousDocument.id !== documentRecord.id && previousDocument.category === documentRecord.category).forEach(previousDocument => {
                previousDocument.linkStates = previousDocument.linkStates || {};
                previousDocument.linkStates[curriculumId] = { status: 'history', at: new Date().toISOString(), by: currentUser.username };
            });
            documentRecord.linkStates = documentRecord.linkStates || {};
            documentRecord.linkStates[curriculumId] = { status: 'current', at: new Date().toISOString(), by: currentUser.username };
        });
        documentRecord.programIds = valid;
        documentRecord.updatedAt = new Date().toISOString();
        documentRecord.updatedBy = currentUser.username;
        if (!persistDocuments())
            return;
        valid.forEach(curriculumId => recentCurriculumIds.delete(curriculumId));
        addAudit('เชื่อมโยงเอกสารกับหลักสูตร', `${documentRecord.title} · ${valid.length} หลักสูตร`);
        renderDocumentDetailView();
        renderDocuments();
        renderDashboard();
        showToast(`บันทึกการเชื่อมโยงแล้ว ${valid.length} หลักสูตร`);
    }
    function openCurrentPdf() {
        const documentRecord = getActiveDocument(activeDocumentId);
        if (!documentRecord)
            return;
        if (previewObjectUrl)
            window.open(previewObjectUrl, '_blank', 'noopener');
        else if (documentRecord.sourceUrl)
            window.open(buildDrivePreviewUrl(documentRecord.sourceUrl), '_blank', 'noopener');
        else
            showToast('ไม่พบไฟล์ PDF');
    }
    async function downloadCurrentPdfFile() {
        const documentRecord = getActiveDocument(activeDocumentId);
        if (!documentRecord)
            return;
        try {
            const stored = await getStoredPdfFile(documentRecord.id);
            if (stored?.blob) {
                const url = URL.createObjectURL(stored.blob);
                const downloadLink = document.createElement('a');
                downloadLink.href = url;
                downloadLink.download = documentRecord.fileName || stored.fileName || 'document.pdf';
                document.body.appendChild(downloadLink);
                downloadLink.click();
                downloadLink.remove();
                setTimeout(() => URL.revokeObjectURL(url), 1500);
                return;
            }
            if (documentRecord.sourceUrl) {
                const match = documentRecord.sourceUrl.match(/drive\.google\.com\/(?:file\/d\/|open\?id=)([\w-]+)/i);
                if (match) {
                    window.open(`https://drive.google.com/uc?export=download&id=${match[1]}`, '_blank', 'noopener');
                    return;
                }
                window.open(documentRecord.sourceUrl, '_blank', 'noopener');
                return;
            }
            showToast('ไม่พบไฟล์สำหรับดาวน์โหลด');
        }
        catch (error) {
            showToast('ไม่สามารถเตรียมไฟล์ดาวน์โหลดได้');
        }
    }
    function openDocumentForm(documentId) {
        configureDocumentFormLayout();
        const documentRecord = documentId ? getActiveDocument(documentId) : null;
        selectedDocumentFile = null;
        getElementById('documentForm').reset();
        getElementById('documentEditId').value = documentRecord ? documentRecord.id : '';
            getElementById('documentModalTitle').textContent = documentRecord ? 'แก้ไขรายละเอียดเอกสาร' : 'เพิ่มเอกสารเข้าคลังกลาง';
        getElementById('documentFileCurrent').textContent = documentRecord ? `ไฟล์ปัจจุบัน: ${documentRecord.fileName || 'ลิงก์ Google Drive'} · หากเลือกไฟล์ใหม่ ระบบจะสร้างเอกสารฉบับใหม่และเก็บฉบับเดิมไว้` : 'ยังไม่มีไฟล์ที่เลือก';
        if (documentRecord) {
            getElementById('documentTitle').value = documentRecord.title || '';
            getElementById('documentType').value = documentRecord.category || 'other';
            getElementById('documentOtherType').value = documentRecord.otherCategory || '';
            getElementById('documentDate').value = documentRecord.documentDate || '';
            getElementById('documentDatePicker').value = pickerDateFromValue(documentRecord.documentDate);
            getElementById('documentRefNo').value = documentRecord.referenceNo || '';
            getElementById('documentUrl').value = documentRecord.sourceUrl || '';
            getElementById('documentNotes').value = documentRecord.notes || '';
        }
        const documentType = getElementById('documentType');
        const otherTypeField = getElementById('documentOtherType')?.closest('.field');
        if (otherTypeField)
            otherTypeField.classList.toggle('hidden', documentType.value !== 'other');
        openModal('documentModal');
    }
    function configureDocumentFormLayout() {
        const form = getElementById('documentForm');
        if (!form || form.dataset.layoutReady === '1')
            return;
        const fieldFor = id => getElementById(id)?.closest('.field, .form-grid');
        const fileField = fieldFor('documentFile');
        const urlField = fieldFor('documentUrl');
        const titleField = fieldFor('documentTitle');
        const typeDateGrid = getElementById('documentType')?.closest('.form-grid');
        const notesField = fieldFor('documentNotes');
        const referenceField = fieldFor('documentRefNo');
        if (referenceField)
            referenceField.classList.add('hidden');
        const dateLabel = getElementById('documentDate')?.closest('.field')?.querySelector('label');
        if (dateLabel)
            dateLabel.textContent = 'วันที่บันทึกเอกสาร';
        const titleLabel = getElementById('documentTitle')?.closest('.field')?.querySelector('label');
        if (titleLabel)
            titleLabel.innerHTML = 'ชื่อเอกสาร <em>*</em>';
        const typeField = getElementById('documentType')?.closest('.field');
        if (typeField && !getElementById('documentOtherType')) {
            typeField.insertAdjacentHTML('beforeend', '<div class="field workspace-other-type hidden"><label for="documentOtherType">ชื่อประเภทเอกสาร</label><input id="documentOtherType" placeholder="ระบุชื่อประเภทเอกสาร"></div>');
            const typeSelect = getElementById('documentType');
            typeSelect.addEventListener('change', () => getElementById('documentOtherType').closest('.field').classList.toggle('hidden', typeSelect.value !== 'other'));
        }
        [fileField, urlField, titleField, typeDateGrid, notesField].filter(Boolean).forEach(element => form.appendChild(element));
        const actions = form.querySelector('.modal-actions');
        if (actions)
            form.appendChild(actions);
        form.dataset.layoutReady = '1';
    }
    function handleDocumentFileChange() {
        const file = getElementById('documentFile').files[0];
        selectedDocumentFile = file || null;
        if (!file) {
            getElementById('documentFileCurrent').textContent = 'ยังไม่มีไฟล์ที่เลือก';
            return;
        }
        if (!(file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf'))) {
            showToast('กรุณาเลือกไฟล์ PDF เท่านั้น');
            getElementById('documentFile').value = '';
            selectedDocumentFile = null;
            return;
        }
        if (file.size > 60 * 1024 * 1024) {
            showToast('ไฟล์มีขนาดเกิน 60 MB');
            getElementById('documentFile').value = '';
            selectedDocumentFile = null;
            return;
        }
        getElementById('documentFileCurrent').textContent = `ไฟล์ที่เลือก: ${file.name} · ${(file.size / 1024 / 1024).toFixed(2)} MB`;
        const titleInput = getElementById('documentTitle');
        if (!normalizeWhitespace(titleInput.value) || titleInput.dataset.suggested === '1') {
            titleInput.value = file.name.replace(/\.pdf$/i, '').replace(/[._-]+/g, ' ').trim();
            titleInput.dataset.suggested = '1';
        }
    }
    async function saveDocument(event) {
        event.preventDefault();
        const editId = getElementById('documentEditId').value;
        const existingDocument = editId ? getActiveDocument(editId) : null;
        const title = normalizeWhitespace(getElementById('documentTitle').value);
        const url = normalizeWhitespace(getElementById('documentUrl').value);
        const otherCategory = normalizeWhitespace(getElementById('documentOtherType')?.value || '');
        if (!title) {
            showToast('กรุณาระบุชื่อเอกสาร');
            return;
        }
        if (!selectedDocumentFile && !url && !existingDocument) {
            showToast('กรุณาเลือกไฟล์ PDF หรือใส่ URL ของเอกสาร');
            return;
        }
        if (selectedDocumentFile && url) {
            showToast('กรุณาเลือกไฟล์ PDF หรือ URL อย่างใดอย่างหนึ่ง');
            return;
        }
        if (getElementById('documentType').value === 'other' && !otherCategory) {
            showToast('กรุณาระบุชื่อประเภทเอกสาร');
            return;
        }
        if (url && !/^https?:\/\//i.test(url)) {
            showToast('URL ต้องขึ้นต้นด้วย http:// หรือ https://');
            return;
        }
        const newVersion = Boolean(existingDocument && selectedDocumentFile);
        const documentId = newVersion ? createId('doc') : existingDocument ? existingDocument.id : createId('doc');
        const documentRecord = {
            ...(existingDocument || {}),
            id: documentId,
            title,
            category: getElementById('documentType').value,
            otherCategory,
            documentDate: normalizeWhitespace(getElementById('documentDate').value),
            referenceNo: '',
            sourceUrl: selectedDocumentFile ? '' : url,
            fileName: selectedDocumentFile
                ? selectedDocumentFile.name
                : (existingDocument?.fileName || 'ลิงก์ Google Drive'),
            notes: normalizeWhitespace(getElementById('documentNotes').value),
            programIds: existingDocument ? [...(existingDocument.programIds || [])] : [],
            sourceType: selectedDocumentFile ? 'local' : (existingDocument?.sourceType || 'url'),
            uploadedAt: existingDocument?.uploadedAt || new Date().toISOString(),
            uploadedBy: existingDocument?.uploadedBy || currentUser.username,
            isDeleted: false,
            updatedAt: new Date().toISOString(),
            updatedBy: currentUser.username
        };
        if (newVersion) {
            documentRecord.title = title;
            documentRecord.previousVersionId = existingDocument.id;
            documentRecord.versionNo = (existingDocument.versionNo || 1) + 1;
            documentRecord.programIds = [...(existingDocument.programIds || [])];
        }
        try {
            if (selectedDocumentFile)
                await storePdfFile(documentId, selectedDocumentFile);
        }
        catch (error) {
            showToast('ไม่สามารถจัดเก็บ PDF ในเบราว์เซอร์ได้');
            return;
        }
        if (newVersion || !existingDocument)
            documents.push(documentRecord);
        else
            documents = documents.map(storedDocument => storedDocument.id === documentId ? documentRecord : storedDocument);
        if (!persistDocuments())
            return;
        addAudit(newVersion ? 'เพิ่มเอกสารฉบับใหม่' : 'บันทึกเอกสารเข้าคลัง', `${documentRecord.title} · ${getDocumentCategoryLabel(documentRecord.category)}`);
        closeModal('documentModal');
        renderDocuments();
        renderDashboard();
        if (newVersion) {
            activeDocumentId = documentId;
            selectedCurriculumIds = new Set(documentRecord.programIds);
            showWorkspaceView('document-detail');
        }
        else if (existingDocument) {
            showToast('บันทึกรายละเอียดเอกสารแล้ว');
        }
        else {
            showToast('เพิ่มเอกสารแล้ว · ขั้นตอนถัดไปเลือกหรือเพิ่มหลักสูตรที่เกี่ยวข้อง');
            openDocumentDetail(documentId);
        }
    }
    function renderCurriculumSuggestions() {
        const facultyValues = [...new Set([...OFFICIAL_FACULTIES, 'สถาบันวิจัยวลัยรุกขเวช', 'สำนักศึกษาทั่วไป'])].sort((firstFaculty, secondFaculty) => firstFaculty.localeCompare(secondFaculty, 'th'));
        const programValues = [...new Set(getActiveCurricula().map(curriculumRecord => normalizeWhitespace(curriculumRecord.program)).filter(Boolean))].sort((firstProgram, secondProgram) => firstProgram.localeCompare(secondProgram, 'th'));
        getElementById('facultySuggestions').innerHTML = facultyValues.map(value => `<option value="${escapeHtml(value)}"></option>`).join('');
        getElementById('programSuggestions').innerHTML = programValues.map(value => `<option value="${escapeHtml(value)}"></option>`).join('');
        getElementById('degreeSuggestions').innerHTML = DEGREE_OPTIONS.map(value => `<option value="${escapeHtml(value)}"></option>`).join('');
    }
    function populateCurriculumFilters() {
        const faculties = [...new Set(getActiveCurricula().map(curriculumRecord => normalizeWhitespace(curriculumRecord.faculty)).filter(Boolean))].sort((firstFaculty, secondFaculty) => firstFaculty.localeCompare(secondFaculty, 'th'));
        const degrees = [...new Set(getActiveCurricula().map(curriculumRecord => normalizeWhitespace(curriculumRecord.degree)).filter(Boolean))].sort((firstDegree, secondDegree) => firstDegree.localeCompare(secondDegree, 'th'));
        const selectedFaculty = getElementById('curriculumFaculty').value;
        const selectedDegree = getElementById('curriculumDegree').value;
        getElementById('curriculumFaculty').innerHTML = '<option value="">ทุกคณะ/หน่วยงาน</option>' + faculties.map(faculty => `<option value="${escapeHtml(faculty)}">${escapeHtml(faculty)}</option>`).join('');
        getElementById('curriculumDegree').innerHTML = '<option value="">ทุกระดับ</option>' + degrees.map(degree => `<option value="${escapeHtml(degree)}">${escapeHtml(degree)}</option>`).join('');
        getElementById('curriculumFaculty').value = faculties.includes(selectedFaculty) ? selectedFaculty : '';
        getElementById('curriculumDegree').value = degrees.includes(selectedDegree) ? selectedDegree : '';
    }
    function renderCurriculumList() {
        populateCurriculumFilters();
        const searchQuery = normalizeWhitespace(
            getElementById('curriculumSearch').value
        ).toLocaleLowerCase('th');
        const selectedFaculty = getElementById('curriculumFaculty').value;
        const selectedDegree = getElementById('curriculumDegree').value;

        const filteredCurricula = getActiveCurricula()
            .filter(curriculumRecord => {
                const hasRequiredDetails =
                    normalizeWhitespace(curriculumRecord.faculty) &&
                    normalizeWhitespace(curriculumRecord.program);
                const matchesSearch = !searchQuery || [
                    curriculumRecord.faculty,
                    curriculumRecord.program,
                    curriculumRecord.degree,
                    curriculumRecord.gpCertified,
                    curriculumRecord.kksCertified
                ].join(' ').toLocaleLowerCase('th').includes(searchQuery);
                const matchesFaculty = !selectedFaculty || curriculumRecord.faculty === selectedFaculty;
                const matchesDegree = !selectedDegree || curriculumRecord.degree === selectedDegree;

                return hasRequiredDetails &&
                    matchesSearch && matchesFaculty && matchesDegree;
            })
            .sort((firstCurriculum, secondCurriculum) =>
                (Number(firstCurriculum.rowNo) || 0) - (Number(secondCurriculum.rowNo) || 0)
            );
        const pageCount = Math.max(1, Math.ceil(filteredCurricula.length / curriculumPageSize));
        if (curriculumPage > pageCount)
            curriculumPage = pageCount;
        const start = (curriculumPage - 1) * curriculumPageSize;
        const visibleCurricula = filteredCurricula.slice(start, start + curriculumPageSize);
        getElementById('curriculumCountLabel').textContent = `พบ ${formatNumber(filteredCurricula.length)} หลักสูตร`;
        getElementById('curriculumRows').innerHTML = visibleCurricula.map((curriculumRecord, index) => {
            const linkedDocuments = getDocumentsForCurriculum(curriculumRecord.internalId);
            const gpDocuments = linkedDocuments.filter(documentRecord => documentRecord.category === 'gp');
            const kksDocuments = linkedDocuments.filter(documentRecord => documentRecord.category === 'kks');
            const displayNo = start + index + 1;
            const courseName = curriculumRecord.program || 'ไม่ระบุชื่อหลักสูตร';
            return `<tr><td><span class="workspace-course-row-number">${formatNumber(displayNo)}</span></td><td><div class="workspace-course-faculty" title="${escapeHtml(curriculumRecord.faculty || 'ไม่ระบุคณะ')}">${escapeHtml(curriculumRecord.faculty || 'ไม่ระบุคณะ')}</div></td><td><div class="workspace-course-name-wrap"><button class="workspace-btn-link workspace-course-name" title="${escapeHtml(courseName)}" aria-label="เปิดรายละเอียด ${escapeHtml(courseName)}" data-open-course="${escapeHtml(curriculumRecord.internalId)}">${escapeHtml(courseName)}</button><small class="workspace-course-source">${curriculumRecord.sourceRow ? 'แถว Excel ' + escapeHtml(curriculumRecord.sourceRow) : 'เพิ่มในระบบ'}</small></div></td><td>${escapeHtml(curriculumRecord.degree || '—')}</td><td>${renderCategoryDocumentButton(curriculumRecord.internalId, 'gp', gpDocuments)}</td><td>${renderCategoryDocumentButton(curriculumRecord.internalId, 'kks', kksDocuments)}</td><td><div class="row-actions"><button class="btn btn-outline btn-sm" aria-label="ดูหลักสูตร" title="ดูหลักสูตร" data-open-course="${escapeHtml(curriculumRecord.internalId)}"><i class="bi bi-eye" aria-hidden="true"></i></button><button class="btn btn-outline btn-sm" aria-label="แก้ไขหลักสูตร" title="แก้ไขหลักสูตร" data-edit-course="${escapeHtml(curriculumRecord.internalId)}"><i class="bi bi-pencil" aria-hidden="true"></i></button></div></td></tr>`;
        }).join('');
        getElementById('curriculaEmpty').classList.toggle('hidden', visibleCurricula.length > 0);
        getElementById('curriculumRows').closest('table').classList.toggle('hidden', visibleCurricula.length === 0);
        getElementById('curriculumRange').textContent = filteredCurricula.length ? `แสดง ${formatNumber(start + 1)}–${formatNumber(Math.min(start + curriculumPageSize, filteredCurricula.length))} จาก ${formatNumber(filteredCurricula.length)} รายการ` : 'ไม่พบรายการ';
        const pageTokens = pageCount <= 7 ? Array.from({ length: pageCount }, (unusedPageValue, pageIndex) => pageIndex + 1) : curriculumPage <= 4 ? [1, 2, 3, 4, 5, '…', pageCount] : curriculumPage >= pageCount - 3 ? [1, '…', pageCount - 4, pageCount - 3, pageCount - 2, pageCount - 1, pageCount] : [1, '…', curriculumPage - 1, curriculumPage, curriculumPage + 1, '…', pageCount];
        const pageButton = (page, label = String(page), disabled = false) => `<button class="page-btn ${label === String(page) && page === curriculumPage ? 'active' : ''}" data-course-page="${page}" aria-label="${label === '«' ? 'ไปหน้าแรก' : label === '‹' ? 'ไปหน้าก่อนหน้า' : label === '›' ? 'ไปหน้าถัดไป' : label === '»' ? 'ไปหน้าสุดท้าย' : 'ไปหน้า ' + page}" ${disabled ? 'disabled' : ''}>${label}</button>`;
        const visibleTokens = pageCount > 7 ? pageTokens.filter((page, index) => page !== pageCount || index !== pageTokens.length - 1) : pageTokens;
        const jumpControl = pageCount > 7 ? `<form class="page-jump-form" id="coursePageJumpForm" aria-label="ไปยังหน้าที่ระบุ"><input class="page-jump-input" type="number" name="page" min="1" max="${pageCount}" step="1" required placeholder="หน้า" aria-label="กรอกหมายเลขหน้า"><span class="page-count-total">/ ${pageCount}</span></form>` : '';
        getElementById('curriculumPagination').innerHTML = pageButton(1, '«', curriculumPage === 1) + pageButton(Math.max(1, curriculumPage - 1), '‹', curriculumPage === 1) + visibleTokens.map(pageToken => pageToken === '…' ? '<span class="pagination-ellipsis" aria-hidden="true">…</span>' : pageButton(pageToken)).join('') + jumpControl + pageButton(Math.min(pageCount, curriculumPage + 1), '›', curriculumPage === pageCount) + pageButton(pageCount, '»', curriculumPage === pageCount);
    }
    function renderCategoryDocumentButton(curriculumId, category, categoryDocuments) {
        if (!categoryDocuments.length)
            return '<span class="workspace-no-link">ยังไม่มีเอกสาร</span>';
        const label = categoryDocuments.length === 1 ? 'เปิดเอกสาร' : `ดูเอกสาร ${formatNumber(categoryDocuments.length)} ฉบับ`;
        return `<button class="btn btn-outline btn-sm workspace-course-document-button" data-course-documents="${escapeHtml(curriculumId)}" data-doc-category="${category}"><span class="workspace-document-button-icon"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i></span>${label}</button>`;
    }
    function openCurriculumDetail(curriculumId) {
        if (!getActiveCurriculum(curriculumId))
            return;
        if (activeCurriculumId !== curriculumId)
            pendingUnlinkDocumentIds.clear();
        activeCurriculumId = curriculumId;
        showWorkspaceView('course-detail');
    }
    function renderCurriculumDetail() {
        const curriculumRecord = getActiveCurriculum(activeCurriculumId);
        if (!curriculumRecord) {
            showWorkspaceView('curricula');
            return;
        }
        getElementById('courseDetailTitle').textContent = curriculumRecord.program || 'ไม่ระบุชื่อหลักสูตร';
        getElementById('courseDetailSubtitle').textContent = `${curriculumRecord.faculty || 'ไม่ระบุคณะ'} · ${curriculumRecord.degree || 'ไม่ระบุระดับ'} · ลำดับ ${curriculumRecord.rowNo}`;
        getElementById('courseSourceBadge').textContent = curriculumRecord.isManual ? 'เพิ่มในระบบ' : curriculumRecord.history?.length ? 'มีการแก้ไขข้อมูล' : 'ข้อมูลต้นทาง';
        getElementById('courseInfoFields').innerHTML = [['faculty', 'คณะ/หน่วยงาน'], ['program', 'หลักสูตร-สาขาวิชา'], ['degree', 'ระดับปริญญา'], ['academicCommittee', 'คณะกรรมการวิชาการ'], ['councilApproved', 'สภาฯ อนุมัติ'], ['ministryAcknowledged', 'ทบวงฯ / สกอ. / อว. รับทราบ'], ['gpCertified', 'ก.พ. รับรอง'], ['kksCertified', 'ก.ค.ศ. รับรอง'], ['remarks', 'หมายเหตุ'], ['sourceRow', 'แถวต้นทางใน Excel']].map(([key, label]) => `<div class="workspace-field-read ${key === 'program' || key === 'remarks' ? 'wide' : ''}"><span>${label}</span><strong>${escapeHtml(key === 'sourceRow' ? (curriculumRecord.sourceRow || 'เพิ่มในระบบ') : (curriculumRecord[key] || '—'))}</strong></div>`).join('');
        const original = curriculumRecord.originalData || {};
        const compareFields = [['rowNo', 'A · ลำดับข้อมูล'], ...CURRICULUM_FIELDS.map(([key, label], fieldIndex) => [key, String.fromCharCode(66 + fieldIndex) + ' · ' + label]), ['gpUrl', 'K · ลิงก์ ก.พ.'], ['kksUrl', 'L · ลิงก์ ก.ค.ศ.']];
        getElementById('originalCompareRows').innerHTML = compareFields.map(([key, label]) => `<div class="workspace-compare-row"><div><span>ต้นฉบับ · ${label}</span><strong>${escapeHtml(original[key] || '—')}</strong></div><div><span>ข้อมูลปัจจุบัน</span><strong>${escapeHtml(curriculumRecord[key] || '—')}</strong></div></div>`).join('');
        const historyEntries = [...(curriculumRecord.history || [])].reverse();
        getElementById('courseChangeHistory').innerHTML = historyEntries.map(historyEntry => {
            const changes = historyEntry.changes.filter(fieldChange => fieldChange.key !== 'previousVersionId');
            const legacyEvidenceDocument = getActiveDocument(historyEntry.evidenceDocumentId);
            const evidenceLinks = ['gp', 'kks'].map(category => {
                const documentId = historyEntry.evidenceDocumentIds?.[category] ||
                    (legacyEvidenceDocument?.category === category ? legacyEvidenceDocument.id : '');
                const evidenceDocument = getActiveDocument(documentId);
                return evidenceDocument?.category === category
                    ? ` · <button class="workspace-btn-link" data-open-evidence="${escapeHtml(evidenceDocument.id)}">เปิดเอกสาร ${getDocumentCategoryLabel(category)}</button>`
                    : '';
            }).join('') + (legacyEvidenceDocument && !['gp', 'kks'].includes(legacyEvidenceDocument.category)
                ? ` · <button class="workspace-btn-link" data-open-evidence="${escapeHtml(legacyEvidenceDocument.id)}">เปิดเอกสารหลักฐาน</button>`
                : '');
            return changes.length ? `<div class="workspace-history-item"><strong>${new Date(historyEntry.at).toLocaleString('th-TH')}</strong> · ${escapeHtml(historyEntry.displayName || historyEntry.username)}<br>${changes.map(fieldChange => `${escapeHtml(fieldChange.label)}: “${escapeHtml(fieldChange.before || '—')}” → “${escapeHtml(fieldChange.after || '—')}”`).join('<br>')}${evidenceLinks}</div>` : '';
        }).filter(Boolean).join('') || '<div class="workspace-empty-inline">ยังไม่มีประวัติการแก้ไขข้อมูล</div>';
        const linkedDocuments = getDocumentsForCurriculum(curriculumRecord.internalId);
        const currentDocuments = linkedDocuments.filter(documentRecord => isCurrentDocumentForCurriculum(documentRecord, curriculumRecord.internalId, linkedDocuments));
        const historyDocuments = linkedDocuments.filter(documentRecord => !currentDocuments.includes(documentRecord));
        const renderDocumentRows = items => items.map(documentRecord => {
            const pendingUnlink = pendingUnlinkDocumentIds.has(documentRecord.id);
            return `<div class="workspace-course-doc${pendingUnlink ? ' pending-unlink' : ''}"><div class="workspace-pdf-icon"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i></div><div class="workspace-course-doc-main"><strong>${escapeHtml(documentRecord.title)}</strong><small>${escapeHtml(documentRecord.category === 'other' && documentRecord.otherCategory ? documentRecord.otherCategory : getDocumentCategoryLabel(documentRecord.category))} · ${escapeHtml(documentRecord.fileName || 'Google Drive')}</small>${pendingUnlink ? '<small class="workspace-course-doc-pending">รอบันทึกการนำออก</small>' : ''}</div><button class="btn btn-outline btn-sm" data-open-document="${escapeHtml(documentRecord.id)}">เปิด</button>${pendingUnlink ? `<button class="btn btn-outline btn-sm" data-cancel-unlink-document="${escapeHtml(documentRecord.id)}">ยกเลิก</button>` : `<button class="btn btn-outline btn-sm" data-unlink-document="${escapeHtml(documentRecord.id)}">นำออก</button>`}</div>`;
        }).join('');
        getElementById('courseDocumentsList').innerHTML = linkedDocuments.length ? `<div class="workspace-document-status-group"><h3>เอกสารปัจจุบัน</h3>${currentDocuments.length ? renderDocumentRows(currentDocuments) : '<div class="workspace-empty-inline">ไม่มีเอกสารปัจจุบัน</div>'}</div><div class="workspace-document-status-group"><h3>ประวัติเอกสาร</h3>${historyDocuments.length ? renderDocumentRows(historyDocuments) : '<div class="workspace-empty-inline">ยังไม่มีประวัติเอกสาร</div>'}</div>` : '<div class="workspace-empty-inline">ยังไม่มีเอกสารเชื่อมโยงกับหลักสูตรนี้</div>';
        getElementById('saveCourseDocumentChanges').classList.toggle('hidden', pendingUnlinkDocumentIds.size === 0);
    }
    function savePendingCourseDocumentUnlinks() {
        const curriculumRecord = getActiveCurriculum(activeCurriculumId);
        if (!curriculumRecord || !pendingUnlinkDocumentIds.size)
            return;
        const documentsToUnlink = [...pendingUnlinkDocumentIds]
            .map(getActiveDocument)
            .filter(documentRecord => documentRecord && (documentRecord.programIds || []).includes(curriculumRecord.internalId));
        if (!documentsToUnlink.length) {
            pendingUnlinkDocumentIds.clear();
            renderCurriculumDetail();
            return;
        }
        const previousProgramIds = documentsToUnlink.map(documentRecord => [documentRecord, [...documentRecord.programIds]]);
        documentsToUnlink.forEach(documentRecord => {
            documentRecord.programIds = documentRecord.programIds.filter(curriculumId => curriculumId !== curriculumRecord.internalId);
        });
        if (!persistDocuments()) {
            previousProgramIds.forEach(([documentRecord, programIds]) => { documentRecord.programIds = programIds; });
            renderCurriculumDetail();
            return;
        }
        pendingUnlinkDocumentIds.clear();
        documentsToUnlink.forEach(documentRecord => {
            addAudit('ยกเลิกการเชื่อมโยงเอกสาร', `${documentRecord.title} — ${curriculumRecord.program || ''}`);
        });
        renderCurriculumDetail();
        renderDashboard();
        showToast('บันทึกการนำเอกสารออกแล้ว');
    }
    function openCurriculumForm(curriculumId) {
        const existingCurriculum = curriculumId ? getActiveCurriculum(curriculumId) : null;
        editingCurriculumId = existingCurriculum ? existingCurriculum.internalId : null;
        isCreatingCurriculumFromDocument = !existingCurriculum && currentView === 'document-detail';
        getElementById('curriculumForm').reset();
        getElementById('curriculumEditId').value = existingCurriculum ? existingCurriculum.internalId : '';
        getElementById('curriculumModalTitle').textContent = existingCurriculum ? 'แก้ไขข้อมูลหลักสูตร' : 'เพิ่มหลักสูตรใหม่';
        const mapping = { editFaculty: 'faculty', editProgram: 'program', editDegree: 'degree', editAcademicCommittee: 'academicCommittee', editCouncilApproved: 'councilApproved', editMinistryAcknowledged: 'ministryAcknowledged', editGpCertified: 'gpCertified', editKksCertified: 'kksCertified', editRemarks: 'remarks' };
        Object.entries(mapping).forEach(([input, key]) => getElementById(input).value = existingCurriculum ? toText(existingCurriculum[key]) : '');
        const populateEvidenceSelect = (selectId, category) => {
            const categoryLabel = getDocumentCategoryLabel(category);
            const options = documents
                .filter(documentRecord => !documentRecord.isDeleted && documentRecord.category === category)
                .sort((firstDocument, secondDocument) => toText(firstDocument.title).localeCompare(toText(secondDocument.title), 'th'))
                .map(documentRecord => `<option value="${escapeHtml(documentRecord.id)}">${escapeHtml(documentRecord.title)}</option>`)
                .join('');
            getElementById(selectId).innerHTML = `<option value="">ไม่ระบุเอกสาร ${categoryLabel}</option>${options}`;
        };
        populateEvidenceSelect('editEvidenceGpDocId', 'gp');
        populateEvidenceSelect('editEvidenceKksDocId', 'kks');
        if (existingCurriculum) {
            getElementById('editOriginalHint').classList.remove('hidden');
            getElementById('editOriginalHint').innerHTML = `ค่าเดิมจาก Excel จะคงอยู่ในประวัติต้นฉบับ · แถวต้นทาง ${escapeHtml(existingCurriculum.sourceRow || 'ไม่มี')} · การแก้ไขทุกช่องจะบันทึกผู้แก้ไขและวันเวลา`;
        }
        else
            getElementById('editOriginalHint').classList.add('hidden');
        renderCurriculumSuggestions();
        DATE_INPUTS.forEach(inputId => {
            const picker = getElementById(inputId + 'Picker');
            const field = inputId.charAt(4).toLowerCase() + inputId.slice(5);
            if (picker)
                picker.value = pickerDateFromValue(existingCurriculum?.[field] || '');
        });
        openModal('curriculumModal');
    }
    function saveCurriculumForm(event) {
        event.preventDefault();
        const curriculumId = getElementById('curriculumEditId').value;
        const existingCurriculum = curriculumId ? getActiveCurriculum(curriculumId) : null;
        const values = {
            faculty: normalizeWhitespace(getElementById('editFaculty').value),
            program: normalizeWhitespace(getElementById('editProgram').value),
            degree: normalizeWhitespace(getElementById('editDegree').value),
            academicCommittee: normalizeSixDigitThaiDate(getElementById('editAcademicCommittee').value),
            councilApproved: normalizeSixDigitThaiDate(getElementById('editCouncilApproved').value),
            ministryAcknowledged: normalizeSixDigitThaiDate(getElementById('editMinistryAcknowledged').value),
            gpCertified: normalizeSixDigitThaiDate(getElementById('editGpCertified').value),
            kksCertified: normalizeSixDigitThaiDate(getElementById('editKksCertified').value),
            remarks: normalizeWhitespace(getElementById('editRemarks').value)
        };
        if (!values.faculty || !values.program) {
            showToast('กรุณาระบุคณะและชื่อหลักสูตร');
            return;
        }
        if (!existingCurriculum) {
            const possibleDuplicate = getActiveCurricula().find(existingCurriculum => normalizeWhitespace(existingCurriculum.faculty).toLocaleLowerCase('th') === values.faculty.toLocaleLowerCase('th') && normalizeWhitespace(existingCurriculum.program).toLocaleLowerCase('th') === values.program.toLocaleLowerCase('th') && normalizeWhitespace(existingCurriculum.degree).toLocaleLowerCase('th') === values.degree.toLocaleLowerCase('th'));
            if (possibleDuplicate && !confirm(`พบรายการที่มีชื่อคณะ หลักสูตร และระดับเดียวกันอยู่แล้ว\n\n${possibleDuplicate.faculty}\n${possibleDuplicate.program}\n${possibleDuplicate.degree || 'ไม่ระบุระดับ'}\n\nต้องการเพิ่มเป็นอีกรายการหรือไม่?\n\nหมายเหตุ: กรณีเป็นหลักสูตรฉบับปรับปรุงที่เป็นคนละรุ่น สามารถเพิ่มเป็นรายการใหม่ได้`))
                return;
        }
        if (existingCurriculum) {
            const changes = [];
            CURRICULUM_FIELDS.forEach(([key, label]) => {
                if (toText(existingCurriculum[key]) !== toText(values[key]))
                    changes.push({ key, label, before: toText(existingCurriculum[key]), after: toText(values[key]) });
            });
            if (changes.length) {
                const evidenceDocumentIds = {
                    gp: getElementById('editEvidenceGpDocId').value || null,
                    kks: getElementById('editEvidenceKksDocId').value || null
                };
                existingCurriculum.history = existingCurriculum.history || [];
                existingCurriculum.history.push({ at: new Date().toISOString(), username: currentUser.username, displayName: currentUser.displayName, evidenceDocumentIds, changes });
                Object.assign(existingCurriculum, values);
                existingCurriculum.updatedAt = new Date().toISOString();
                existingCurriculum.updatedBy = currentUser.username;
                persistCurricula();
                renderCurriculumSuggestions();
                addAudit('แก้ไขข้อมูลหลักสูตร', `${existingCurriculum.faculty} — ${existingCurriculum.program} · ${changes.length} ช่อง`);
            }
            closeModal('curriculumModal');
            renderCurriculumList();
            renderCurriculumDetail();
            renderDataQualityReview();
            renderDashboard();
            showToast(changes.length ? 'บันทึกการแก้ไขแล้ว' : 'ไม่มีข้อมูลเปลี่ยนแปลง');
        }
        else {
            const rowNo = String(Math.max(0, ...curriculumRecords.map(curriculumRecord => Number(curriculumRecord.rowNo) || 0)) + 1);
            const record = { ...values, rowNo, internalId: createId('manual-course'), sourceRow: null, sourceSheet: null, sourceType: 'manual', sourceFile: '', originalData: { ...values, rowNo, gpUrl: '', kksUrl: '' }, gpUrl: '', kksUrl: '', history: [], isManual: true, isDeleted: false, createdAt: new Date().toISOString(), createdBy: currentUser.username };
            curriculumRecords.push(record);
            persistCurricula();
            renderCurriculumSuggestions();
            addAudit('เพิ่มหลักสูตรใหม่', `${record.faculty} — ${record.program}`);
            closeModal('curriculumModal');
            renderCurriculumList();
            renderDataQualityReview();
            renderDashboard();
            showToast('เพิ่มหลักสูตรใหม่แล้ว');
            if (isCreatingCurriculumFromDocument && activeDocumentId) {
                recentCurriculumIds.add(record.internalId);
                renderDocumentDetailView();
            }
            else {
                pendingUnlinkDocumentIds.clear();
                activeCurriculumId = record.internalId;
                showWorkspaceView('course-detail');
            }
            isCreatingCurriculumFromDocument = false;
        }
    }
    function deleteCurriculumRecord() {
        const record = getActiveCurriculum(activeCurriculumId);
        if (!record)
            return;
        if (!confirm(`ลบ “${record.program || 'หลักสูตรนี้'}” ออกจากข้อมูลใน Browser หรือไม่?\n\nการลบนี้ไม่แก้ไฟล์ Excel และรายการจะกลับมาเมื่อกด “อ่าน Excel ใหม่”`))
            return;
        record.isDeleted = true;
        record.deletedAt = new Date().toISOString();
        record.deletedBy = currentUser.username;
        pendingUnlinkDocumentIds.clear();
        documents.forEach(doc => {
            if ((doc.programIds || []).includes(record.internalId))
                doc.programIds = doc.programIds.filter(curriculumId => curriculumId !== record.internalId);
        });
        persistCurricula();
        persistDocuments();
        addAudit('ลบหลักสูตรจาก Browser', `${record.faculty} — ${record.program}`);
        activeCurriculumId = null;
        renderDashboard();
        renderDocuments();
        renderCurriculumList();
        renderDataQualityReview();
        showWorkspaceView('curricula');
        showToast('ลบหลักสูตรออกจากข้อมูลใน Browser แล้ว');
    }
    function buildDataQualityIssues() {
        const list = getActiveCurricula(), issues = [];
        const groups = new Map();
        list.forEach(curriculumRecord => {
            const missing = [];
            if (!normalizeWhitespace(curriculumRecord.faculty))
                missing.push('ไม่ระบุคณะ/หน่วยงาน');
            if (!normalizeWhitespace(curriculumRecord.program))
                missing.push('ไม่ระบุชื่อหลักสูตร');
            if (!normalizeWhitespace(curriculumRecord.degree))
                missing.push('ไม่ระบุระดับปริญญา');
            if (missing.length)
                issues.push({ type: 'missing', record: curriculumRecord, title: `${curriculumRecord.program || 'รายการไม่มีชื่อหลักสูตร'}`, detail: `${missing.join(' · ')} · แถว Excel ${curriculumRecord.sourceRow || '—'}` });
            const key = [curriculumRecord.faculty, curriculumRecord.program, curriculumRecord.degree].map(fieldValue => normalizeWhitespace(fieldValue).toLocaleLowerCase('th')).join('|');
            if (normalizeWhitespace(curriculumRecord.program)) {
                if (!groups.has(key))
                    groups.set(key, []);
                groups.get(key).push(curriculumRecord);
            }
            const degree = normalizeWhitespace(curriculumRecord.degree);
            if (degree && (/ปริิ|ตรีี|ตรีีี|โท่|เอก่/.test(degree) || /[\u0E31-\u0E4E]{2,}/.test(degree)))
                issues.push({ type: 'degree', record: curriculumRecord, title: curriculumRecord.program, detail: `ระดับปริญญา “${degree}” อาจมีการสะกดหรืออักขระซ้ำ` });
            if (normalizeWhitespace(curriculumRecord.gpCertified).toLowerCase() === 'download' && !normalizeWhitespace(curriculumRecord.gpUrl))
                issues.push({ type: 'download', record: curriculumRecord, title: curriculumRecord.program, detail: 'ก.พ. ระบุ download แต่ไม่มี URL เอกสารในคอลัมน์ K' });
            if (normalizeWhitespace(curriculumRecord.kksCertified).toLowerCase() === 'download' && !normalizeWhitespace(curriculumRecord.kksUrl))
                issues.push({ type: 'download', record: curriculumRecord, title: curriculumRecord.program, detail: 'ก.ค.ศ. ระบุ download แต่ไม่มี URL เอกสารในคอลัมน์ L' });
            [['gpUrl', curriculumRecord.gpUrl], ['kksUrl', curriculumRecord.kksUrl]].forEach(([key, url]) => {
                if (normalizeWhitespace(url) && (!/^https?:\/\//i.test(normalizeWhitespace(url)) || /sharingg$/i.test(normalizeWhitespace(url))))
                    issues.push({ type: 'url', record: curriculumRecord, title: curriculumRecord.program, detail: /sharingg$/i.test(normalizeWhitespace(url)) ? `ลิงก์ ${key === 'gpUrl' ? 'ก.พ.' : 'ก.ค.ศ.'} ลงท้ายด้วย sharingg ควรตรวจสอบ URL` : `ลิงก์ ${key === 'gpUrl' ? 'ก.พ.' : 'ก.ค.ศ.'} ไม่ได้ขึ้นต้นด้วย http:// หรือ https://` });
            });
        });
        groups.forEach(group => {
            if (group.length > 1)
                group.forEach(curriculumRecord => issues.push({ type: 'duplicate', record: curriculumRecord, title: curriculumRecord.program, detail: `พบชื่อคณะ + หลักสูตร + ระดับซ้ำ ${group.length} รายการ · ลำดับ ${group.map(duplicateCurriculum => duplicateCurriculum.rowNo).join(', ')}` }));
        });
        return issues;
    }
    function renderDataQualityReview() {
        const issues = buildDataQualityIssues();
        const counts = { missing: 0, duplicate: 0, degree: 0, download: 0, url: 0 };
        issues.forEach(issue => counts[issue.type]++);
        getElementById('qualityStats').innerHTML = [['missing', 'ข้อมูลไม่ครบ'], ['duplicate', 'อาจซ้ำ'], ['degree', 'ระดับปริญญา'], ['download', 'download ไม่มี URL'], ['url', 'URL ผิดรูปแบบ']].map(([k, label]) => `<div class="workspace-quality-stat"><strong>${formatNumber(counts[k])}</strong><span>${label}</span></div>`).join('');
        const filter = getElementById('qualityFilter').value;
        const filtered = issues.filter(issue => filter === 'all' || issue.type === filter).slice(0, 120);
        const labels = { missing: 'ข้อมูลไม่ครบ', duplicate: 'อาจซ้ำ', degree: 'ตรวจสอบการสะกด', download: 'ตรวจสอบไฟล์', url: 'ตรวจสอบ URL' };
        getElementById('qualityRows').innerHTML = filtered.length ? filtered.map(issue => `<div class="workspace-issue-row"><div class="workspace-issue-mark"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></div><div class="workspace-issue-main"><strong>${escapeHtml(issue.title || 'รายการหลักสูตร')}</strong><small>${escapeHtml(issue.detail)}</small></div><span class="workspace-issue-type">${labels[issue.type]}</span><button class="btn btn-outline btn-sm" data-edit-issue="${escapeHtml(issue.record.internalId)}">ตรวจสอบ</button></div>`).join('') : '<div class="workspace-empty-inline">ไม่พบรายการตามเงื่อนไขที่เลือก</div>';
        const suggestionsHtml = additionalCurriculumSuggestions.length ? additionalCurriculumSuggestions.map(item => { const name = normalizeWhitespace(item.program); const match = getActiveCurricula().find(suggestedCurriculum => normalizeWhitespace(suggestedCurriculum.program).toLocaleLowerCase('th') === name.toLocaleLowerCase('th')); return `<div class="workspace-issue-row"><div class="workspace-pdf-icon">${match ? 'พบ' : 'ใหม่'}</div><div class="workspace-issue-main"><strong>${escapeHtml(name)}</strong><small>จากชีต ${escapeHtml(item.sourceSheet || 'ชื่อหลักสูตรที่เพิ่มมา')} · แถว ${escapeHtml(item.sourceRow || item.sourceNo || '—')} ${match ? '· พบชื่อในทะเบียนแล้ว' : '· ยังไม่พบชื่อเดียวกันในทะเบียน'}</small></div>${match ? `<button class="btn btn-outline btn-sm" data-open-course="${escapeHtml(match.internalId)}">เปิดรายการ</button>` : `<button class="btn btn-outline btn-sm" data-create-suggestion="${escapeHtml(name)}">ตรวจสอบเพื่อเพิ่ม</button>`}</div>`; }).join('') : '<div class="workspace-empty-inline">ไม่มีรายการจากชีตเพิ่มเติม</div>';
        getElementById('qualitySuggestionRows').innerHTML = suggestionsHtml;
        updateNavigationCounts();
    }
    async function reloadExcelSourceData() {
        try {
            const fresh = await fetchCurriculumSourceData();
            if (fresh.metadata?.source !== 'xlsx') {
                showToast('ยังไม่พบไฟล์ .xlsx ในโฟลเดอร์ data · ตรวจสอบว่าเปิดระบบผ่าน start-local.bat');
                return;
            }
            const importedCount = (fresh.records || []).length;
            const message = `พบไฟล์ ${fresh.sourceFile || fresh.metadata?.sourceFile || 'Excel'} จำนวน ${formatNumber(importedCount)} หลักสูตร\n\nการอ่านใหม่จะแทนที่รายการหลักสูตรและการแก้ไขใน Browser ด้วยข้อมูลจาก Excel ฉบับนี้ รายการที่เพิ่มหรือแก้ไขไว้เฉพาะใน Browser จะหายไป\n\nเอกสาร PDF และเอกสารที่ผู้ใช้เพิ่มไว้จะยังคงอยู่\n\nดำเนินการต่อหรือไม่?`;
            if (!confirm(message))
                return;
            const previousDocs = documents;
            curriculumRecords = (fresh.records || []).map(normalizeImportedCurriculum);
            const imported = curriculumRecords;
            additionalCurriculumSuggestions = Array.isArray(fresh.additionalProgrammeSuggestions) ? fresh.additionalProgrammeSuggestions : [];
            const activeIds = new Set(imported.map(curriculumRecord => curriculumRecord.internalId));
            const userDocs = previousDocs.filter(storedDocument => storedDocument.sourceType !== 'legacy').map(userDocument => ({
                ...userDocument,
                programIds: (userDocument.programIds || []).filter(curriculumId => activeIds.has(curriculumId))
            }));
            documents = [...createLegacyDocumentRecords(imported), ...userDocs];
            sourceInfo = { ...(fresh.metadata || {}), source: 'xlsx', sourceFile: fresh.sourceFile || fresh.metadata?.sourceFile || '' };
            persistCurricula();
            persistDocuments();
            renderCurriculumSuggestions();
            writeStoredJson(STORAGE_KEYS.source, sourceInfo);
            addAudit('อ่านข้อมูล Excel ใหม่', `${sourceInfo.sourceFile || 'ไฟล์ Excel'} · ${imported.length} หลักสูตร`);
            curriculumPage = 1;
            if (activeCurriculumId && !activeIds.has(activeCurriculumId))
                activeCurriculumId = null;
            if (currentView === 'course-detail' && !activeCurriculumId)
                showWorkspaceView('curricula');
            renderDashboard();
            renderDocuments();
            renderCurriculumList();
            renderDataQualityReview();
            showToast(`อัปเดตข้อมูลจาก Excel แล้ว ${formatNumber(imported.length)} หลักสูตร`);
        }
        catch (error) {
            showToast('อ่านไฟล์ Excel ไม่สำเร็จ: ' + error.message);
        }
    }
    function renderUserManagement() {
        if (!isAdmin())
            return;
        getElementById('userRows').innerHTML = users.map(user => `<tr><td><strong>${escapeHtml(user.username)}</strong></td><td>${escapeHtml(user.displayName)}</td><td><span class="role-pill ${user.role === 'admin' ? 'admin' : ''}">${user.role === 'admin' ? 'IT Administrator' : 'Staff'}</span></td><td><span class="status-pill ${user.active ? '' : 'inactive'}">${user.active ? 'ใช้งาน' : 'ระงับบัญชี'}</span></td></tr>`).join('');
    }
    function saveUser(event) {
        event.preventDefault();
        const username = normalizeWhitespace(getElementById('newUsername').value);
        const displayName = normalizeWhitespace(getElementById('newDisplayName').value);
        const password = getElementById('newPassword').value;
        const role = getElementById('newRole').value;
        if (users.some(existingUser => existingUser.username.toLowerCase() === username.toLowerCase())) {
            showToast('ชื่อผู้ใช้นี้มีอยู่แล้ว');
            return;
        }
        users.push({ id: createId('user'), username, displayName, password, role, active: true });
        writeStoredJson(STORAGE_KEYS.users, users);
        renderUserSwitcher();
        addAudit('เพิ่มผู้ใช้งาน', `${username} · ${role}`);
        closeModal('userModal');
        getElementById('userForm').reset();
        renderUserManagement();
        showToast('เพิ่มผู้ใช้งานแล้ว');
    }
    function renderAuditLog() {
        if (!isAdmin())
            return;
        getElementById('auditRows').innerHTML = [...auditEntries].reverse().map(auditEntry => `<tr><td>${new Date(auditEntry.at).toLocaleString('th-TH')}</td><td>${escapeHtml(auditEntry.displayName)}<div class="recent-sub">${escapeHtml(auditEntry.username)}</div></td><td>${escapeHtml(auditEntry.action)}</td><td>${escapeHtml(auditEntry.detail)}</td></tr>`).join('');
    }
    function renderSystemSettings() {
        if (!isAdmin())
            return;
    }
    async function clearStoredPdfFiles() {
        try {
            const database = await openPdfDatabase();
            await new Promise((resolve, reject) => {
                const transaction = database.transaction(DB_STORE, 'readwrite');
                transaction.objectStore(DB_STORE).clear();
                transaction.oncomplete = resolve;
                transaction.onerror = () => reject(transaction.error);
                transaction.onabort = () => reject(transaction.error || new Error('ไม่สามารถล้างไฟล์ PDF ได้'));
            });
        }
        catch (error) {
            throw new Error('ล้างไฟล์ PDF ใน Browser ไม่สำเร็จ: ' + error.message);
        }
    }
    async function clearLocalPrototypeData() {
        if (!confirm('ยืนยันล้างข้อมูลที่บันทึกใน Browser นี้หรือไม่? การดำเนินการนี้จะลบรายการหลักสูตร เอกสาร PDF การแก้ไข และประวัติทั้งหมดในเครื่องนี้'))
            return;
        Object.values(STORAGE_KEYS).forEach(key => localStorage.removeItem(key));
        Object.values(LEGACY_STORAGE_KEYS).forEach(key => localStorage.removeItem(key));
        localStorage.removeItem(DB_MIGRATION_MARKER);
        try {
            await clearStoredPdfFiles();
            window.location.reload();
        }
        catch (error) {
            showToast(error.message);
        }
    }
    initialize();
})();
