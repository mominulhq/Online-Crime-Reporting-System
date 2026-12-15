/** Report form: anonymous switch, description counter, copy-to-clipboard for the reference code. */
(function () {
    'use strict';

    const anon = document.getElementById('is_anonymous');
    const fields = document.getElementById('reporterFields');
    if (anon && fields) {
        const sync = () => {
            fields.hidden = anon.checked;
            fields.querySelectorAll('input').forEach((i) => { i.disabled = anon.checked; });
        };
        anon.addEventListener('change', sync);
        sync();
    }

    const desc = document.getElementById('description');
    const count = document.getElementById('descCount');
    if (desc && count) {
        const update = () => { count.textContent = desc.value.trim().length; };
        desc.addEventListener('input', update);
        update();
    }

    document.addEventListener('click', async (ev) => {
        const btn = ev.target.closest('[data-copy]');
        if (!btn) return;
        const text = document.querySelector(btn.dataset.copy)?.textContent.trim();
        if (!text) return;
        try {
            await navigator.clipboard.writeText(text);
            btn.innerHTML = '<i class="bi bi-clipboard-check"></i> Copied';
        } catch (e) {
            btn.innerHTML = 'Select and copy the code';
        }
    });
})();
