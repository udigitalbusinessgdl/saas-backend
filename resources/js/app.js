// ─────────────────────────────────────────────────────────────────────────────
// Confirm modal global
//
// Intercepta cualquier <form> o <a> con atributo `data-confirm` y muestra el
// modal estilizado en lugar del confirm() nativo. Si el usuario confirma,
// re-dispara el submit/click marcando el elemento con `data-confirm-confirmed`
// para que el handler lo deje pasar.
//
// Atributos soportados en el trigger:
//   data-confirm           — mensaje (requerido para activar)
//   data-confirm-title     — título del modal (default: "Confirmar acción")
//   data-confirm-action    — texto del botón OK (default: "Confirmar")
//   data-confirm-variant   — danger | warn | primary (default: danger)
// ─────────────────────────────────────────────────────────────────────────────

(function () {
    const dlg = document.getElementById('confirm-modal');
    if (!dlg) return;

    const titleEl   = dlg.querySelector('[data-confirm-title]');
    const messageEl = dlg.querySelector('[data-confirm-message]');
    const okBtn     = dlg.querySelector('[data-confirm-ok]');
    const cancelBtn = dlg.querySelector('[data-confirm-cancel]');
    const iconWrap  = dlg.querySelector('[data-confirm-icon]');

    const ICONS = {
        danger:  '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9.303 3.376c.866 1.5-.217 3.374-1.948 3.374H4.645c-1.732 0-2.813-1.875-1.948-3.374L9.4 3.751c.866-1.5 3.032-1.5 3.898 0l8.005 12.751zM12 15.75h.008v.008H12v-.008z"/></svg>',
        warn:    '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.732 0 2.813-1.875 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.008v.008H12v-.008z"/></svg>',
        primary: '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>',
    };

    let pendingTrigger = null;

    function open(trigger, options) {
        pendingTrigger = trigger;
        const variant = options.variant || 'danger';

        titleEl.textContent   = options.title || 'Confirmar acción';
        messageEl.textContent = options.message || '';
        okBtn.textContent     = options.action || 'Confirmar';

        // Color del botón OK según variant
        okBtn.className = (
            variant === 'warn'    ? 'btn-warn'    :
            variant === 'primary' ? 'btn-primary' :
                                    'btn-danger'
        );

        // Icono + color del icono según variant
        iconWrap.className = 'confirm-modal-icon confirm-modal-icon--' + variant;
        iconWrap.innerHTML = ICONS[variant] || ICONS.danger;

        if (typeof dlg.showModal === 'function') {
            dlg.showModal();
            // Foco al OK: el usuario ya hizo click en la acción destructiva,
            // lo más natural es que ENTER confirme. ESC sigue cancelando.
            okBtn.focus();
        } else {
            // Fallback para navegadores sin <dialog>: confirm() nativo.
            if (window.confirm(options.message || '¿Confirmar?')) {
                doConfirm();
            } else {
                pendingTrigger = null;
            }
        }
    }

    function close() {
        pendingTrigger = null;
        if (dlg.open) dlg.close();
    }

    function doConfirm() {
        const t = pendingTrigger;
        pendingTrigger = null;
        if (!t) { close(); return; }
        // Marcar como confirmado para que el handler lo deje pasar la 2ª vez.
        t.dataset.confirmConfirmed = '1';
        if (t.tagName === 'FORM') {
            t.submit();
        } else if (t.tagName === 'A') {
            window.location.href = t.href;
        }
        close();
    }

    okBtn.addEventListener('click', doConfirm);
    cancelBtn.addEventListener('click', close);

    // ESC dispara el evento `cancel` del <dialog>; limpiamos el pendingTrigger.
    dlg.addEventListener('cancel', () => {
        pendingTrigger = null;
    });

    // Click en el backdrop (afuera del card) cierra.
    dlg.addEventListener('click', (e) => {
        if (e.target === dlg) close();
    });

    // Intercepta submits con data-confirm.
    document.addEventListener('submit', (e) => {
        const form = e.target.closest('form[data-confirm]');
        if (!form) return;
        if (form.dataset.confirmConfirmed === '1') {
            delete form.dataset.confirmConfirmed;
            return;
        }
        e.preventDefault();
        open(form, {
            title:   form.dataset.confirmTitle,
            message: form.dataset.confirm,
            action:  form.dataset.confirmAction,
            variant: form.dataset.confirmVariant,
        });
    }, true);

    // Intercepta clicks en links con data-confirm.
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[data-confirm]');
        if (!a) return;
        if (a.dataset.confirmConfirmed === '1') {
            delete a.dataset.confirmConfirmed;
            return;
        }
        e.preventDefault();
        open(a, {
            title:   a.dataset.confirmTitle,
            message: a.dataset.confirm,
            action:  a.dataset.confirmAction,
            variant: a.dataset.confirmVariant,
        });
    }, true);
})();
