// KPI modal highlight (ativo enquanto modal está aberto)
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.kpi-clickable').forEach(card => {
        const target = card.getAttribute('data-bs-target');
        const modal = document.querySelector(target);

        if (!modal) return;

        card.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                card.click();
            }
        });

        modal.addEventListener('show.bs.modal', () => {
            card.classList.add('is-active');
        });

        modal.addEventListener('hidden.bs.modal', () => {
            card.classList.remove('is-active');
        });
    });
});
// Mover o cartão original preserva os filtros, os eventos e a instância Leaflet.
document.addEventListener('DOMContentLoaded', () => {
    const dashboard = document.querySelector('.cop-dashboard');
    if (!dashboard) return;

    dashboard.querySelector('#copReset').addEventListener('click', () => window.copMapReadOnly?.fitContain());
    dashboard.querySelectorAll('[data-expand]').forEach(button => {
        const card = button.closest('.cop-card');
        const title = button.title;
        const icon = button.querySelector('i');
        const dialog = document.createElement('dialog');
        dialog.className = 'cop-expanded' + (card.closest('.cop-bottom') ? ' cop-bottom' : '');
        dialog.setAttribute('aria-label', button.dataset.expand);
        const placeholder = document.createElement('div');

        function updateButton(expanded) {
            button.title = expanded ? 'Voltar ao painel' : title;
            button.setAttribute('aria-label', button.title);
            icon.classList.toggle('fa-compress', expanded);
            icon.classList.toggle('fa-expand', !expanded);
        }

        button.addEventListener('click', () => {
            if (dialog.open) {
                dialog.close();
                return;
            }
            card.replaceWith(placeholder);
            dialog.append(card);
            dashboard.append(dialog);
            updateButton(true);
            dialog.showModal();
            button.focus();
        });
        dialog.addEventListener('close', () => {
            placeholder.replaceWith(card);
            dialog.remove();
            updateButton(false);
            button.focus({preventScroll: true});
        });
    });
});

// Substituir só os dados. O mapa, filtros, janelas e controlos mantêm o estado.
async function refreshPanel(signal) {
    const response = await fetch(window.location.href, {
        signal, cache: 'no-store', headers: {'X-COP-Refresh': '1'}
    });
    if (response.redirected) {
        window.location.assign(response.url);
        throw new Error('Sessão terminada');
    }
    if (!response.ok) throw new Error('HTTP ' + response.status);

    const next = new DOMParser().parseFromString(await response.text(), 'text/html');
    const timestamp = next.querySelector('.cop-dashboard')?.dataset.generated;
    if (!timestamp) throw new Error('Resposta do painel inválida');
    const regions = ['.cop-systems-list', '.cop-request-kpis'];
    for (const card of document.querySelectorAll('.cop-topbar [data-bs-target]:not(#meteoCard)')) {
        const target = card.dataset.bsTarget;
        regions.push('[data-bs-target="' + target + '"]', target + ' .cop-modal-body');
    }
    for (const list of document.querySelectorAll('[data-cop-list]')) {
        regions.push('[data-cop-list="' + list.dataset.copList + '"]');
    }
    for (const panel of document.querySelectorAll('.cop-support-panels [data-support-panel]')) {
        regions.push('[data-support-panel="' + panel.dataset.supportPanel + '"]');
    }
    const updates = regions.map(selector => {
        const current = document.querySelector(selector);
        const replacement = next.querySelector(selector);
        if (!current || !replacement) throw new Error('Região indisponível: ' + selector);
        return [current, replacement];
    });
    for (const [current, replacement] of updates) {
        const scroll = current.querySelector('.cop-modal-table-scroll');
        const offset = scroll?.scrollTop;
        current.replaceChildren(...replacement.childNodes);
        if (offset) {
            const table = current.querySelector('.cop-modal-table-scroll');
            if (table) table.scrollTop = offset;
        }
    }
    return timestamp;
}

function startDashboardRefresh(urls) {
    let lastPanel = document.querySelector('.cop-dashboard').dataset.generated;
    let lastComplete = null;
    const clock = new Intl.DateTimeFormat('pt-PT', {
        timeZone: 'Europe/Lisbon', hour: '2-digit', minute: '2-digit', second: '2-digit'
    });

    async function update(initial = false) {
        const abort = new AbortController();
        const timeout = setTimeout(() => abort.abort(), 20000);
        const {signal} = abort;
        const jobs = {
            Painel: initial ? Promise.resolve(lastPanel) : refreshPanel(signal),
            Mapa: window.copMapReadOnly.reload(signal),
            METAR: refreshWeather('metar', urls.metar, signal),
            TAF: refreshWeather('taf', urls.taf, signal)
        };
        const results = await Promise.allSettled(Object.values(jobs));
        clearTimeout(timeout);
        const failures = Object.keys(jobs).filter((key, i) => !results[i].value);
        if (results[0].value) lastPanel = results[0].value;
        if (!failures.length) lastComplete = lastPanel;
        const partial = failures.length > 0;
        const stamp = lastComplete || lastPanel;
        for (const label of document.querySelectorAll('[data-sync-time]')) {
            label.dateTime = stamp;
            label.textContent = (lastComplete ? 'Atualizado ' : 'Painel ') + clock.format(new Date(stamp))
                + (partial ? ' · Falha: ' + failures.join(', ') : '');
            label.title = (lastComplete ? 'Última atualização completa' : 'Última leitura do painel')
                + ' (Lisboa) · ' + new Date(stamp).toLocaleString('pt-PT', {timeZone: 'Europe/Lisbon'});
            label.classList.toggle('is-partial', partial);
        }
        setTimeout(update, 30000);
    }
    update(true);
}
