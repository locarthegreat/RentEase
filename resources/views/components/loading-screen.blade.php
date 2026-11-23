<script>
    // An action (login, saving a record, ...) navigated from the previous page:
    // keep the loading screen visible while this page loads so the animation runs
    // until the action is finished. The fallbacks below hide it even when the
    // application bundle fails to load.
    (function continueLoadingScreen() {
        try {
            if (!sessionStorage.getItem('rentease-loading')) {
                return;
            }

            sessionStorage.removeItem('rentease-loading');
        } catch (error) {
            return;
        }

        const hideLoadingScreen = () => document.documentElement.classList.remove('loading-screen-active');

        document.documentElement.classList.add('loading-screen-active');
        window.addEventListener('load', hideLoadingScreen);
        window.setTimeout(hideLoadingScreen, 20000);
    })();
</script>
<div class="loading-screen" data-loading-screen>
    <div class="loading-screen-panel" role="status" aria-live="polite">
        <span class="loading-screen-emblem" aria-hidden="true">
            <i class="bi bi-buildings"></i>
            <span class="loading-screen-ring"></span>
        </span>
        <strong class="loading-screen-title">Loading, please wait&hellip;</strong>
        <p class="loading-screen-message" data-loading-screen-message>Please wait.</p>
    </div>
</div>
