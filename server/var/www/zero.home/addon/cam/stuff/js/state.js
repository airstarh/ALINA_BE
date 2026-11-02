export function chooseDefaultCamera(catalogue) {
    const cameras = Array.isArray(catalogue?.cameras) ? catalogue.cameras : [];
    const configured = cameras.some((camera) => camera.id === catalogue?.default);
    return configured ? catalogue.default : (cameras[0]?.id || '');
}

export function showCatalogueWarning(element, catalogue) {
    const warning = typeof catalogue?.warning === 'string' && catalogue.warning !== ''
        ? catalogue.warning
        : null;
    element.hidden = warning === null;
    element.textContent = warning === null ? '' : `Storage: ${warning}`;
    element.dataset.kind = warning === null ? 'neutral' : 'error';
}

export function defaultConnectedSection() {
    return 'live';
}

export function markActiveSection(buttons, activeSection) {
    for (const button of buttons) {
        const isActive = button.dataset.sectionId === activeSection;
        button.classList.toggle('is-active', isActive);
        if (isActive) {
            button.setAttribute('aria-current', 'page');
            const group = button.closest?.('details');
            if (group) group.open = true;
        }
        else button.removeAttribute('aria-current');
    }
}

export function setSectionButtonsBusy(buttons, busy) {
    for (const button of buttons) button.disabled = busy;
}

export class SelectionGuard {
    #generation = 0;

    begin(cameraId) {
        return Object.freeze({cameraId, generation: ++this.#generation});
    }

    isCurrent(token) {
        return token?.generation === this.#generation;
    }
}
