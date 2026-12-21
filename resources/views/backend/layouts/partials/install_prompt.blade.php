<style>
    .install-prompt {
        width: min(420px, calc(100% - 32px));
        padding: 32px;
        border: 0;
        border-radius: 20px;
        color: #333e48;
        text-align: center;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .2);
    }

    .install-prompt::backdrop {
        background: rgba(25, 20, 30, .6);
    }

    .install-prompt__icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 72px;
        height: 72px;
        margin: 0 auto 20px;
        border-radius: 18px;
        background: #edf3e6;
        color: #245b3c;
        font-size: 30px;
    }

    .install-prompt h2 {
        margin-bottom: 12px;
        font-size: 23px;
        font-weight: 700;
    }

    .install-prompt p {
        margin-bottom: 24px;
        color: #68747e;
        line-height: 1.6;
    }

    .install-prompt__actions {
        display: flex;
        gap: 12px;
    }

    .install-prompt__actions button {
        flex: 1;
        padding: 12px 16px;
        border: 0;
        border-radius: 10px;
        font-weight: 700;
        cursor: pointer;
    }

    .install-prompt__later {
        background: #f2f3f5;
        color: #49535c;
    }

    .install-prompt__install {
        background: #245b3c;
        color: #fff;
    }

    .install-prompt__error {
        color: #b42318 !important;
    }

    [data-install-trigger][hidden], .install-prompt__error[hidden] {
        display: none !important;
    }

    .install-prompt__actions button:focus-visible {
        outline: 3px solid #d5a928;
        outline-offset: 3px;
    }

    @media (max-width: 440px) {
        .install-prompt__actions {
            flex-direction: column-reverse;
        }
    }
</style>

<dialog class="install-prompt" id="installPrompt" aria-labelledby="installPromptTitle"
    aria-describedby="installPromptDescription">
    <div class="install-prompt__icon" aria-hidden="true">
        <img src="{{ asset('assets/img/app-icon-192.png') }}" width="72" height="72" alt="">
    </div>
    <h2 id="installPromptTitle">{{ __('install.title') }}</h2>
    <p id="installPromptDescription">
        {{ __('install.description') }}
    </p>
    <p class="install-prompt__error" id="installPromptError" role="alert" data-message="{{ __('install.error') }}" hidden></p>
    <div class="install-prompt__actions">
        <button class="install-prompt__later" id="installPromptLater" type="button">{{ __('install.later') }}</button>
        <button class="install-prompt__install" id="installPromptInstall" type="button">{{ __('install.install') }}</button>
    </div>
</dialog>
