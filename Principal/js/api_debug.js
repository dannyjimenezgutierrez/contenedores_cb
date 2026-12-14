/**
 * COMPASS BANK & TRUST - DIAGNÓSTICO DE API
 * Muestra el error real cuando una llamada a ../api/ no devuelve JSON válido.
 * Cargar DESPUÉS de admin.js. No modifica ningún otro comportamiento.
 */
(function () {
    const originalFetch = window.fetch.bind(window);

    window.fetch = async function (input, init) {
        const res = await originalFetch(input, init);

        try {
            const url = typeof input === 'string' ? input : ((input && input.url) || '');

            if (url.includes('/api/')) {
                const text = await res.clone().text();

                let isJson = true;
                try { JSON.parse(text); } catch (e) { isJson = false; }

                if (!isJson) {
                    const snippet = text
                        .replace(/<[^>]*>/g, ' ')
                        .replace(/\s+/g, ' ')
                        .trim()
                        .slice(0, 240);

                    window.__lastApiError = { url: url, status: res.status, body: text };
                    console.error('[API] Respuesta no JSON', res.status, url, text);

                    if (typeof window.showToast === 'function') {
                        window.showToast(
                            'API ' + res.status + ' (' + url.split('/').pop() + '): ' +
                            (snippet || 'respuesta vacía')
                        );
                    }
                }
            }
        } catch (e) {
            /* el diagnóstico nunca debe romper la aplicación */
        }

        return res;
    };
})();
