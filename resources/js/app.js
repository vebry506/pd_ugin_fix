// Interaksi ringan untuk modal & dropdown tanpa ketergantungan framework CSS besar

function setModalState(modalName, isOpen) {
    const modal = document.querySelector(`[data-modal="${modalName}"]`);
    if (!modal) {
        return;
    }

    if (isOpen) {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    } else {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('.modal-backdrop.is-open')) {
            document.body.style.overflow = '';
        }
    }
}

window.addEventListener('open-modal', (event) => {
    if (event.detail) {
        setModalState(event.detail, true);
    }
});

window.addEventListener('close-modal', (event) => {
    if (event.detail) {
        setModalState(event.detail, false);
    }
});

document.addEventListener('click', (event) => {
    const openTrigger = event.target.closest('[data-modal-open]');
    if (openTrigger) {
        event.preventDefault();
        setModalState(openTrigger.getAttribute('data-modal-open'), true);
        return;
    }

    const closeTrigger = event.target.closest('[data-modal-close]');
    if (closeTrigger) {
        event.preventDefault();
        const modal = closeTrigger.closest('[data-modal]');
        if (modal) {
            setModalState(modal.getAttribute('data-modal'), false);
        }
        return;
    }

    if (event.target.matches('[data-modal]')) {
        setModalState(event.target.getAttribute('data-modal'), false);
        return;
    }

    const dropdownToggle = event.target.closest('[data-dropdown-toggle]');
    if (dropdownToggle) {
        event.preventDefault();
        const dropdown = dropdownToggle.closest('.dropdown');
        if (dropdown) {
            dropdown.classList.toggle('is-open');
        }
        return;
    }

    document.querySelectorAll('.dropdown.is-open').forEach((dropdown) => {
        if (!dropdown.contains(event.target)) {
            dropdown.classList.remove('is-open');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('.modal-backdrop.is-open').forEach((modal) => {
            setModalState(modal.getAttribute('data-modal'), false);
        });
    }
});
