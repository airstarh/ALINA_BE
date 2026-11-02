import {CameraApi, CameraApiError} from './api.js?v=20261014-2';
import {
    defaultConnectedSection,
    markActiveSection,
    SelectionGuard,
    setSectionButtonsBusy,
    showCatalogueWarning,
} from './state.js?v=20261102-1';
import {renderTree} from './tree.js?v=20261005-4';
import {renderEditableMenu} from './menu.js?v=20261013-1';
import {renderAccessForm} from './access-form.js?v=20261009-4';
import {renderLiveForm} from './live-form.js?v=20261016-5';
import {renderHomeForm} from './home-form.js?v=20261016-5';
import {renderSmtpForm} from './smtp-form.js?v=20261006-1';
import {renderServiceForm} from './service-form.js?v=20261009-11';

const api = new CameraApi('./stuff/php/api.php');
const guard = new SelectionGuard();

const elements = {
    home: document.querySelector('#home-button'),
    form: document.querySelector('#camera-form'),
    select: document.querySelector('#camera-select'),
    connect: document.querySelector('#connect-button'),
    reboot: document.querySelector('#reboot-button'),
    status: document.querySelector('#connection-status'),
    warning: document.querySelector('#application-warning'),
    operationStatuses: document.querySelector('#operation-statuses'),
    dashboard: document.querySelector('#dashboard'),
    identity: document.querySelector('#camera-identity'),
    sections: document.querySelector('#section-list'),
    title: document.querySelector('#section-title'),
    content: document.querySelector('#section-content'),
    refresh: document.querySelector('#refresh-section'),
    loadAll: document.querySelector('#load-all'),
    sidebar: document.querySelector('#camera-sidebar'),
    sidebarToggle: document.querySelector('#sidebar-toggle'),
};

let activeCamera = '';
let activeSection = '';
let disposeActiveView = () => {};
let cameraCatalogue = new Map();
let cameraList = [];
const operationStatusRows = new Map();
const narrowSidebarQuery = window.matchMedia?.('(max-width: 780px)') ?? {
    matches: false,
    addEventListener() {},
    removeEventListener() {},
};
let sidebarExpanded = true;

const setSidebarExpanded = (expanded) => {
    sidebarExpanded = expanded;
    const toggleAvailable = activeCamera !== '' && narrowSidebarQuery.matches;
    elements.sidebarToggle.hidden = !toggleAvailable;
    elements.sidebarToggle.setAttribute('aria-expanded', String(toggleAvailable && expanded));
    elements.sidebarToggle.textContent = expanded ? 'Hide menu' : 'Show menu';
    elements.dashboard.classList.toggle('sidebar-collapsed', toggleAvailable && !expanded);
};

const showCameraSidebar = () => {
    elements.sidebar.hidden = false;
    setSidebarExpanded(!narrowSidebarQuery.matches);
};

const hideCameraSidebar = () => {
    elements.sidebar.hidden = true;
    elements.sidebarToggle.hidden = true;
    elements.sidebarToggle.setAttribute('aria-expanded', 'false');
    elements.dashboard.classList.toggle('sidebar-collapsed', false);
};

const collapseSidebarOnNarrowScreen = () => {
    if (activeCamera && narrowSidebarQuery.matches) setSidebarExpanded(false);
};

const clearActiveView = () => {
    disposeActiveView();
    disposeActiveView = () => {};
};

const setActiveSection = (sectionId) => {
    activeSection = sectionId;
    markActiveSection(elements.sections.querySelectorAll('.section-button'), sectionId);
};

const setBusy = (busy) => {
    elements.connect.disabled = busy;
    elements.reboot.disabled = busy || !activeCamera;
    elements.select.disabled = busy;
    elements.refresh.disabled = busy || !activeSection;
    elements.loadAll.disabled = busy || !activeCamera;
    setSectionButtonsBusy(elements.sections.querySelectorAll('.section-button'), busy);
    document.body.classList.toggle('is-loading', busy);
};

const showStatus = (message, kind = 'neutral') => {
    elements.status.textContent = `App: ${message}`;
    elements.status.dataset.kind = kind;
};

const clearOperationStatuses = () => {
    operationStatusRows.clear();
    elements.operationStatuses.replaceChildren();
};

const showOperationStatus = ({cameraId, key, label, message, kind = 'neutral'}) => {
    const rowKey = `${cameraId}:${key}`;
    let row = operationStatusRows.get(rowKey);
    if (!row) {
        row = document.createElement('p');
        row.className = 'operation-status';
        operationStatusRows.set(rowKey, row);
        elements.operationStatuses.append(row);
    }
    const camera = cameraCatalogue.get(cameraId);
    const prefix = activeSection === 'home' && camera ? `${camera.name} / ` : '';
    row.textContent = `${prefix}${label}: ${message}`;
    row.dataset.kind = kind;
};

const showError = (error) => {
    if (error?.name === 'AbortError') return;
    const message = error instanceof CameraApiError ? error.message : 'Unexpected camera error.';
    showStatus(message, 'error');
};

const showTree = (value) => {
    elements.content.replaceChildren(renderTree(value));
};

const renderIdentity = (status) => {
    elements.identity.replaceChildren(renderTree(status));
};

const loadSection = async (sectionId, sectionName, token) => {
    collapseSidebarOnNarrowScreen();
    clearActiveView();
    setActiveSection(sectionId);
    elements.title.textContent = sectionName;
    elements.content.textContent = 'Loading configuration…';
    setBusy(true);
    try {
        const data = await api.config(activeCamera, sectionId);
        if (!guard.isCurrent(token)) return;
        showTree(data);
        showStatus(`${sectionName} loaded.`, 'ok');
    } catch (error) {
        if (guard.isCurrent(token)) showError(error);
    } finally {
        if (guard.isCurrent(token)) setBusy(false);
    }
};

const loadAccess = async (token) => {
    collapseSidebarOnNarrowScreen();
    clearActiveView();
    setActiveSection('access');
    elements.title.textContent = 'All points';
    elements.content.textContent = 'Discovering camera access points…';
    setBusy(true);
    try {
        const data = await api.accessPoints(activeCamera);
        if (!guard.isCurrent(token)) return;
        const cameraId = activeCamera;
        elements.content.replaceChildren(renderAccessForm(data, document, {
            onSave: async (values) => {
                if (cameraId !== activeCamera || !guard.isCurrent(token)) throw new Error('Camera selection changed. Reload this form.');
                setBusy(true);
                try {
                    const saved = await api.saveAccess(cameraId, values);
                    if (cameraId === activeCamera && guard.isCurrent(token)) showStatus(saved.message, saved.complete === false ? 'error' : 'ok');
                    return saved;
                } catch (error) {
                    showError(error);
                    throw error;
                } finally {
                    if (cameraId === activeCamera) setBusy(false);
                }
            },
        }));
        showStatus('Camera access points discovered.', 'ok');
    } catch (error) {
        if (guard.isCurrent(token)) {
            elements.content.textContent = 'Access discovery failed. Use Refresh to try again.';
            showError(error);
        }
    } finally {
        if (guard.isCurrent(token)) setBusy(false);
    }
};

const loadSmtp = async (token) => {
    collapseSidebarOnNarrowScreen();
    clearActiveView();
    setActiveSection('smtp');
    elements.title.textContent = 'Email / SMTP';
    elements.content.textContent = 'Loading SMTP configuration…';
    setBusy(true);
    try {
        const data = await api.smtp(activeCamera);
        if (!guard.isCurrent(token)) return;
        const render = (model) => renderSmtpForm(model, {
            onReload: () => loadSmtp(guard.begin(activeCamera)),
            onSave: async (payload) => {
                const saveToken = guard.begin(activeCamera);
                setBusy(true);
                showStatus('Saving SMTP configuration…');
                try {
                    const saved = await api.saveSmtp(activeCamera, payload);
                    if (!guard.isCurrent(saveToken)) return;
                    elements.content.replaceChildren(render(saved));
                    showStatus('SMTP configuration saved and verified.', 'ok');
                } catch (error) {
                    if (guard.isCurrent(saveToken)) showError(error);
                } finally {
                    if (guard.isCurrent(saveToken)) setBusy(false);
                }
            },
            onTest: async () => {
                const testToken = guard.begin(activeCamera);
                setBusy(true);
                showStatus('Asking the camera to send a test email…');
                try {
                    await api.testSmtp(activeCamera);
                    if (guard.isCurrent(testToken)) {
                        showStatus('Camera accepted the SMTP test request. Check the configured recipient inbox.', 'ok');
                    }
                } catch (error) {
                    if (guard.isCurrent(testToken)) showError(error);
                } finally {
                    if (guard.isCurrent(testToken)) setBusy(false);
                }
            },
        });
        elements.content.replaceChildren(render(data));
        showStatus('SMTP configuration loaded.', 'ok');
    } catch (error) {
        if (guard.isCurrent(token)) showError(error);
    } finally {
        if (guard.isCurrent(token)) setBusy(false);
    }
};

const loadEditor = async (editorId, editorName, token) => {
    collapseSidebarOnNarrowScreen();
    clearActiveView();
    const sectionId = `editor:${editorId}`;
    setActiveSection(sectionId);
    elements.title.textContent = editorName;
    elements.content.textContent = `Loading ${editorName} configuration…`;
    setBusy(true);
    try {
        const data = await api.editor(activeCamera, editorId);
        if (!guard.isCurrent(token)) return;
        const render = (model) => renderServiceForm(model, {
            cameraId: activeCamera,
            onReload: () => loadEditor(editorId, editorName, guard.begin(activeCamera)),
            onWifiSearch: editorId === 'wifi'
                ? () => api.wifiAccessPoints(activeCamera)
                : null,
            onFtpTest: editorId === 'ftp' ? async () => {
                const testToken = guard.begin(activeCamera);
                setBusy(true);
                showStatus('Asking the camera to test its saved FTP connection…');
                try {
                    await api.testFtp(activeCamera);
                    if (guard.isCurrent(testToken)) {
                        const message = 'Camera accepted the FTP test request. Event uploads are separate.';
                        showStatus(message, 'ok');
                        return {ok: true, message};
                    }
                } catch (error) {
                    if (guard.isCurrent(testToken)) {
                        showError(error);
                        return {
                            ok: false,
                            message: error instanceof CameraApiError
                                ? error.message : 'Unexpected camera error.',
                        };
                    }
                } finally {
                    if (guard.isCurrent(testToken)) setBusy(false);
                }
            } : null,
            onSave: async (payload) => {
                const saveToken = guard.begin(activeCamera);
                setBusy(true);
                showStatus(`Saving ${editorName} configuration…`);
                try {
                    const saved = await api.saveEditor(activeCamera, editorId, payload);
                    if (!guard.isCurrent(saveToken)) return;
                    elements.content.replaceChildren(render(saved));
                    showStatus(`${editorName} configuration saved and verified.`, 'ok');
                } catch (error) {
                    if (guard.isCurrent(saveToken)) showError(error);
                } finally {
                    if (guard.isCurrent(saveToken)) setBusy(false);
                }
            },
        });
        elements.content.replaceChildren(render(data));
        showStatus(`${editorName} configuration loaded.`, 'ok');
    } catch (error) {
        if (guard.isCurrent(token)) showError(error);
    } finally {
        if (guard.isCurrent(token)) setBusy(false);
    }
};

const loadLive = () => {
    collapseSidebarOnNarrowScreen();
    clearActiveView();
    setActiveSection('live');
    clearOperationStatuses();
    elements.title.textContent = 'Live';
    const view = renderLiveForm({
        cameraId: activeCamera,
        prepareEndpoint: './stuff/php/live-stream.php',
        recordEndpoint: './stuff/php/live-stream.php',
        snapshotEndpoint: './stuff/php/live-stream.php',
        relaySocketPath: '/cam-stream/api/ws',
        autoStart: true,
        loadPtz: () => api.ptzCapabilities(activeCamera),
        onPtzCommand: (command) => api.ptzCommand(activeCamera, command),
        talkback: cameraCatalogue.get(activeCamera)?.talkback === true,
        requestTalkToken: () => api.talkToken(activeCamera),
        onStatus: showOperationStatus,
    });
    disposeActiveView = view.destroy;
    elements.content.replaceChildren(view.element);
    elements.refresh.disabled = false;
    showStatus(`${activeCamera} live-video page loaded.`, 'ok');
};

const loadHome = () => {
    clearActiveView();
    clearOperationStatuses();
    api.abortActive();
    guard.begin('');
    activeCamera = '';
    activeSection = 'home';
    elements.select.value = '';
    elements.reboot.disabled = true;
    hideCameraSidebar();
    elements.dashboard.hidden = false;
    elements.dashboard.classList.toggle('is-home', true);
    elements.title.textContent = 'Home';
    const view = renderHomeForm({
        cameras: cameraList,
        prepareEndpoint: './stuff/php/live-stream.php',
        recordEndpoint: './stuff/php/live-stream.php',
        snapshotEndpoint: './stuff/php/live-stream.php',
        relaySocketPath: '/cam-stream/api/ws',
        requestTalkToken: cameraId => api.talkToken(cameraId),
        onGoLive: cameraId => {
            elements.select.value = cameraId;
            void connect();
        },
        onStatus: showOperationStatus,
    });
    disposeActiveView = view.destroy;
    elements.content.replaceChildren(view.element);
    elements.refresh.disabled = false;
    showStatus('All configured cameras loaded.', 'ok');
};

const renderSections = (editors, sections) => {
    elements.sections.replaceChildren();
    elements.sections.append(...renderEditableMenu(editors, document, {
        onAccess: () => loadAccess(guard.begin(activeCamera)),
        onLive: loadLive,
        onSmtp: () => loadSmtp(guard.begin(activeCamera)),
        onEditor: (id, name) => loadEditor(id, name, guard.begin(activeCamera)),
    }));
    const readOnly = document.createElement('details');
    readOnly.className = 'section-menu-group section-menu-readonly';
    const divider = document.createElement('summary');
    divider.className = 'section-group-heading';
    divider.textContent = 'Read-only configuration';
    readOnly.append(divider);
    const items = document.createElement('div');
    items.className = 'section-group-items';
    readOnly.append(items);
    elements.sections.append(readOnly);
    for (const section of sections) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'section-button';
        button.dataset.sectionId = section.id;
        button.textContent = section.name;
        button.addEventListener('click', () => {
            loadSection(section.id, section.name, guard.begin(activeCamera));
        });
        items.append(button);
    }
};

const connect = async () => {
    clearActiveView();
    const cameraId = elements.select.value;
    if (!cameraId) {
        loadHome();
        return;
    }
    const token = guard.begin(cameraId);
    api.abortActive();
    activeCamera = cameraId;
    setActiveSection('');
    elements.dashboard.hidden = true;
    elements.dashboard.classList.toggle('is-home', false);
    showCameraSidebar();
    showStatus('Connecting to camera…');
    setBusy(true);

    try {
        const status = await api.status(cameraId);
        if (!guard.isCurrent(token)) return;
        renderIdentity(status);
        const editors = await api.editors(cameraId);
        if (!guard.isCurrent(token)) return;
        const sections = await api.sections(cameraId);
        if (!guard.isCurrent(token)) return;
        renderSections(editors, sections);
        elements.dashboard.hidden = false;
        if (defaultConnectedSection() === 'live') loadLive();
    } catch (error) {
        if (guard.isCurrent(token)) showError(error);
    } finally {
        if (guard.isCurrent(token)) setBusy(false);
    }
};

elements.form.addEventListener('submit', (event) => {
    event.preventDefault();
    connect();
});

elements.home.addEventListener('click', loadHome);

elements.sidebarToggle.addEventListener('click', () => {
    setSidebarExpanded(!sidebarExpanded);
});

narrowSidebarQuery.addEventListener?.('change', () => {
    if (!activeCamera) {
        hideCameraSidebar();
        return;
    }
    setSidebarExpanded(!narrowSidebarQuery.matches);
});

elements.reboot.addEventListener('click', async () => {
    if (!activeCamera || !window.confirm('Reboot the selected camera now? It will be unavailable temporarily.')) {
        return;
    }
    const token = guard.begin(activeCamera);
    setBusy(true);
    showStatus('Sending reboot command…');
    try {
        await api.reboot(activeCamera);
        if (!guard.isCurrent(token)) return;
        elements.dashboard.hidden = true;
        showStatus('Reboot accepted. Wait for the camera to start, then click Connect.', 'ok');
    } catch (error) {
        if (guard.isCurrent(token)) showError(error);
    } finally {
        if (guard.isCurrent(token)) setBusy(false);
    }
});

elements.refresh.addEventListener('click', () => {
    if (activeSection === 'home') {
        loadHome();
        return;
    }
    if (activeSection === 'live') {
        loadLive();
        return;
    }
    if (activeSection === 'access') {
        loadAccess(guard.begin(activeCamera));
        return;
    }
    if (activeSection === 'smtp') {
        loadSmtp(guard.begin(activeCamera));
        return;
    }
    if (activeSection.startsWith('editor:')) {
        const selected = [...elements.sections.querySelectorAll('.section-button')]
            .find((button) => button.dataset.sectionId === activeSection);
        loadEditor(
            activeSection.slice('editor:'.length),
            selected?.textContent || activeSection,
            guard.begin(activeCamera)
        );
        return;
    }
    const selected = [...elements.sections.querySelectorAll('.section-button')]
        .find((button) => button.dataset.sectionId === activeSection);
    loadSection(activeSection, selected?.textContent || activeSection, guard.begin(activeCamera));
});

elements.loadAll.addEventListener('click', async () => {
    collapseSidebarOnNarrowScreen();
    clearActiveView();
    const token = guard.begin(activeCamera);
    setActiveSection('all');
    elements.title.textContent = 'All sections';
    elements.content.textContent = 'Loading all configuration sections…';
    setBusy(true);
    try {
        const data = await api.config(activeCamera, 'all');
        if (!guard.isCurrent(token)) return;
        showTree(data);
        showStatus('All sections loaded.', 'ok');
    } catch (error) {
        if (guard.isCurrent(token)) showError(error);
    } finally {
        if (guard.isCurrent(token)) setBusy(false);
    }
});

const initialize = async () => {
    setBusy(true);
    try {
        const catalogue = await api.listCameras();
        cameraList = catalogue.cameras;
        cameraCatalogue = new Map(catalogue.cameras.map(camera => [camera.id, camera]));
        elements.select.replaceChildren();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Select a camera';
        elements.select.append(placeholder);
        for (const camera of catalogue.cameras) {
            const option = document.createElement('option');
            option.value = camera.id;
            option.textContent = camera.name;
            elements.select.append(option);
        }
        elements.select.value = '';
        loadHome();
        showCatalogueWarning(elements.warning, catalogue);
    } catch (error) {
        showError(error);
    } finally {
        setBusy(false);
    }
};

initialize();
