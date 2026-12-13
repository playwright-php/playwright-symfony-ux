(() => {
    // Installed once per document: before application scripts in the browser context.
    if (window.__PLAYWRIGHT_SYMFONY_UX__) return;
    const bridge = { version: 1, errors: [] };
    window.__PLAYWRIGHT_SYMFONY_UX__ = bridge;
    window.addEventListener('error', (event) => {
        // A resource error carries no message, only the element that asked for it.
        const resource = event.target instanceof Element ? (event.target.src || event.target.href || event.target.localName) : null;
        bridge.errors.push(event.message || `An application resource failed to load: ${resource ?? 'unknown'}.`);
    }, true);
    window.addEventListener('unhandledrejection', (event) => {
        bridge.errors.push(String(event.reason));
    });
})();
