<script>
    function watchAdminOrderChanges(version, refresh) {
        const changesUrl = @js(route('admin.orders.changes', absolute: false));
        let lastRefresh = Date.now();
        let timer;
        let request;

        async function check() {
            clearTimeout(timer);
            if (document.hidden || request) return;

            request = new AbortController();
            const timeout = setTimeout(() => request.abort(), 8000);
            let keepChecking = true;
            try {
                const options = {cache: 'no-store', signal: request.signal};
                const response = await fetch(changesUrl, {...options, headers: {Accept: 'application/json'}});
                if (response.redirected || [401, 403].includes(response.status)) {
                    keepChecking = false;
                    return;
                }
                if (!response.ok) return;

                const changes = await response.json();
                if (changes.version !== version || Date.now() - lastRefresh >= 30000) {
                    if (await refresh(options)) {
                        version = changes.version;
                        lastRefresh = Date.now();
                    }
                }
            } catch {
                // Keep the current list or details visible until the next check.
            } finally {
                clearTimeout(timeout);
                request = undefined;
                if (keepChecking && !document.hidden) timer = setTimeout(check, 3000);
            }
        }

        function pause() {
            clearTimeout(timer);
            request?.abort();
        }

        document.addEventListener('visibilitychange', () => document.hidden ? pause() : check());
        window.addEventListener('pagehide', pause);
        window.addEventListener('pageshow', event => {
            if (event.persisted) check();
        });
        check();
    }
</script>
