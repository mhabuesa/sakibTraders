(() => {
    const script = document.currentScript;
    const dialog = document.getElementById('installPrompt');
    const laterButton = document.getElementById('installPromptLater');
    const installButton = document.getElementById('installPromptInstall');
    const errorMessage = document.getElementById('installPromptError');
    const triggers = document.querySelectorAll('[data-install-trigger]');
    let installEvent = null;
    let dismissed = false;

    if ('serviceWorker' in navigator && script?.dataset.serviceWorker) {
        navigator.serviceWorker.register(script.dataset.serviceWorker).catch((error) => {
            console.error('Unable to register the app service worker:', error);
        });
    }

    if (!dialog || !laterButton || !installButton || !errorMessage || typeof dialog.showModal !== 'function') return;

    function setTriggersVisible(visible) {
        triggers.forEach((trigger) => { trigger.hidden = !visible; });
    }

    function openDialog() {
        if (!dialog.open) dialog.showModal();
    }

    function dismissedThisSession() {
        try {
            return dismissed || sessionStorage.getItem('installPromptDismissed') === 'true';
        } catch (error) {
            console.warn('Unable to read install prompt preference:', error);
            return dismissed;
        }
    }

    function dismiss() {
        dismissed = true;
        try {
            sessionStorage.setItem('installPromptDismissed', 'true');
        } catch (error) {
            console.warn('Unable to save install prompt preference:', error);
        }
        if (dialog.open) dialog.close();
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installEvent = event;
        if (!window.matchMedia('(display-mode: standalone)').matches && !navigator.standalone) {
            setTriggersVisible(true);
            if (dismissedThisSession()) return;
            installButton.disabled = false;
            errorMessage.hidden = true;
            openDialog();
        }
    });

    triggers.forEach((trigger) => trigger.addEventListener('click', () => {
        if (!installEvent) return;
        installButton.disabled = false;
        errorMessage.hidden = true;
        openDialog();
    }));

    laterButton.addEventListener('click', dismiss);
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        dismiss();
    });

    installButton.addEventListener('click', async () => {
        if (!installEvent) return;

        const promptEvent = installEvent;
        installEvent = null;
        setTriggersVisible(false);
        try {
            const result = promptEvent.prompt();
            dialog.close();
            await result;
            dismiss();
        } catch (error) {
            console.error('Unable to open the app installation prompt:', error);
            installButton.disabled = true;
            errorMessage.textContent = errorMessage.dataset.message;
            errorMessage.hidden = false;
            openDialog();
        }
    });

    window.addEventListener('appinstalled', () => {
        installEvent = null;
        setTriggersVisible(false);
        dismiss();
    });
})();
