document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('menuToggle');
    const navWrap = document.getElementById('navWrap');

    if (toggleBtn && navWrap) {
        toggleBtn.addEventListener('click', () => {
            const expanded = toggleBtn.getAttribute('aria-expanded') === 'true';
            toggleBtn.setAttribute('aria-expanded', String(!expanded));
            navWrap.classList.toggle('open');
        });
    }

    const checkBtn = document.getElementById('checkHealthBtn');
    const resultBox = document.getElementById('healthResult');

    if (checkBtn && resultBox) {
        checkBtn.addEventListener('click', async () => {
            const endpoint = checkBtn.getAttribute('data-endpoint');
            if (!endpoint) return;

            resultBox.style.display = 'block';
            resultBox.textContent = 'Memeriksa...';

            try {
                const res = await fetch(endpoint, { headers: { Accept: 'application/json' } });
                const data = await res.json();
                resultBox.textContent = JSON.stringify(data, null, 2);
            } catch (err) {
                resultBox.textContent = JSON.stringify({ status: 'error', message: String(err) }, null, 2);
            }
        });
    }
});
