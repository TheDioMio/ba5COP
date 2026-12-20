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
