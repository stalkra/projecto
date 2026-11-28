const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initTabs();
    initKanban();
    initConfirmations();
    initAcceptanceCriteria();
    initCopyButtons();
    initAutoSubmit();
    initReplyToggles();
});

function initSidebar() {
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    if (!toggle || !sidebar) {
        return;
    }

    const close = () => {
        sidebar.classList.add('-translate-x-full');
        backdrop?.classList.add('hidden');
    };

    toggle.addEventListener('click', () => {
        sidebar.classList.toggle('-translate-x-full');
        backdrop?.classList.toggle('hidden');
    });

    backdrop?.addEventListener('click', close);
}

function initTabs() {
    const containers = document.querySelectorAll('[data-tabs]');

    containers.forEach((container) => {
        const buttons = container.querySelectorAll('[data-tab-target]');
        const panels = container.querySelectorAll('[data-tab-panel]');

        const activate = (name, pushState = true) => {
            buttons.forEach((button) => {
                button.classList.toggle('tab-active', button.dataset.tabTarget === name);
            });
            panels.forEach((panel) => {
                panel.classList.toggle('hidden', panel.dataset.tabPanel !== name);
            });

            if (pushState) {
                history.replaceState(null, '', `#${name}`);
            }
        };

        buttons.forEach((button) => {
            button.addEventListener('click', () => activate(button.dataset.tabTarget));
        });

        const initial = window.location.hash.replace('#', '');
        const names = [...buttons].map((button) => button.dataset.tabTarget);

        if (initial && names.includes(initial)) {
            activate(initial, false);
        } else if (names.length > 0) {
            activate(names[0], false);
        }
    });
}

function initKanban() {
    const board = document.querySelector('[data-kanban]');

    if (!board) {
        return;
    }

    let dragged = null;

    board.querySelectorAll('[data-kanban-card]').forEach((card) => {
        if (card.dataset.draggable !== 'true') {
            return;
        }

        card.addEventListener('dragstart', (event) => {
            dragged = card;
            card.classList.add('opacity-40');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', card.dataset.ticketKey);
        });

        card.addEventListener('dragend', () => {
            card.classList.remove('opacity-40');
            dragged = null;
        });
    });

    board.querySelectorAll('[data-kanban-column]').forEach((column) => {
        column.addEventListener('dragover', (event) => {
            if (!dragged) {
                return;
            }
            event.preventDefault();
            column.classList.add('ring-2', 'ring-indigo-500/50');
        });

        column.addEventListener('dragleave', () => {
            column.classList.remove('ring-2', 'ring-indigo-500/50');
        });

        column.addEventListener('drop', async (event) => {
            event.preventDefault();
            column.classList.remove('ring-2', 'ring-indigo-500/50');

            if (!dragged) {
                return;
            }

            const key = dragged.dataset.ticketKey;
            const status = column.dataset.status;
            const previousStatus = dragged.dataset.status;

            if (status === previousStatus) {
                return;
            }

            const target = column.querySelector('[data-kanban-cards]');
            target?.appendChild(dragged);
            updateColumnCounts(board);

            try {
                const response = await fetch(`/tickets/${encodeURIComponent(key)}/status`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ status }),
                });

                if (!response.ok) {
                    throw new Error('Status update failed');
                }

                dragged.dataset.status = status;
                updateColumnCounts(board);
            } catch (error) {
                window.location.reload();
            }
        });
    });
}

function updateColumnCounts(board) {
    board.querySelectorAll('[data-kanban-column]').forEach((column) => {
        const count = column.querySelectorAll('[data-kanban-card]').length;
        const badge = column.querySelector('[data-kanban-count]');
        if (badge) {
            badge.textContent = count;
        }
    });
}

function initConfirmations() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
}

function initAcceptanceCriteria() {
    const list = document.querySelector('[data-acceptance-list]');

    if (!list) {
        return;
    }

    const addButton = document.querySelector('[data-acceptance-add]');

    addButton?.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2';
        row.innerHTML = `
            <input type="text" name="acceptance_criteria[]" class="input" placeholder="Describe an acceptance criterion">
            <button type="button" class="btn-ghost btn-xs" data-acceptance-remove aria-label="Remove criterion">✕</button>
        `;
        list.appendChild(row);
        row.querySelector('input')?.focus();
    });

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-acceptance-remove]');
        if (!button) {
            return;
        }
        const rows = list.querySelectorAll(':scope > div');
        if (rows.length <= 1) {
            const input = button.parentElement?.querySelector('input');
            if (input) {
                input.value = '';
            }
            return;
        }
        button.parentElement?.remove();
    });
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const value = button.dataset.copy;
            try {
                await navigator.clipboard.writeText(value);
                const original = button.textContent;
                button.textContent = 'Copied';
                setTimeout(() => {
                    button.textContent = original;
                }, 1500);
            } catch (error) {
                window.prompt('Copy the value below', value);
            }
        });
    });
}

function initAutoSubmit() {
    document.querySelectorAll('[data-auto-submit]').forEach((select) => {
        select.addEventListener('change', () => select.form?.submit());
    });
}

function initReplyToggles() {
    document.querySelectorAll('[data-reply-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const id = button.dataset.replyToggle;
            const form = document.getElementById(`reply-form-${id}`);
            form?.classList.toggle('hidden');
            form?.querySelector('textarea')?.focus();
        });
    });
}
