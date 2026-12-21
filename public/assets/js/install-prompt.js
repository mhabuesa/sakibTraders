(() => {
    const dialog = document.getElementById('installPrompt');
    const laterButton = document.getElementById('installPromptLater');
    const installButton = document.getElementById('installPromptInstall');
    const errorMessage = document.getElementById('installPromptError');
    let installEvent = null;
    let dismissed = false;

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
        if (!dismissedThisSession() && !window.matchMedia('(display-mode: standalone)').matches) {
            installButton.disabled = false;
            errorMessage.hidden = true;
            dialog.showModal();
        }
    });

    laterButton.addEventListener('click', dismiss);
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        dismiss();
    });

    installButton.addEventListener('click', async () => {
        if (!installEvent) return;

        const promptEvent = installEvent;
        installEvent = null;
        try {
            const result = promptEvent.prompt();
            dialog.close();
            await result;
            dismiss();
        } catch (error) {
            console.error('Unable to open the app installation prompt:', error);
            installButton.disabled = true;
            errorMessage.textContent = 'Installation could not be started. Please try again later.';
            errorMessage.hidden = false;
            if (!dialog.open) dialog.showModal();
        }
    });

    window.addEventListener('appinstalled', () => {
        installEvent = null;
        dismiss();
    });
})();
