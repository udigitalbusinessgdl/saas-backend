{{--
    Modal global de confirmación. Sustituye al `confirm()` nativo del navegador
    para que los diálogos destructivos tengan estilos congruentes con el resto
    de la app.

    Se renderiza una sola vez por layout (admin / super-admin) y se invoca via
    atributo `data-confirm` en cualquier <form> o <a>:

        <form data-confirm="¿Archivar este lead?"
              data-confirm-variant="danger"
              data-confirm-action="Archivar"
              data-confirm-title="¿Archivar lead?">

    Atributos soportados:
      - data-confirm          (mensaje, requerido)
      - data-confirm-variant  ("danger" | "warn" | "primary"; default "danger")
      - data-confirm-action   (texto del botón OK; default "Confirmar")
      - data-confirm-title    (título del modal; default "Confirmar acción")

    El handler vive en resources/js/app.js y captura submits/clicks con
    `data-confirm`. El usuario puede cancelar con ESC, click fuera del card,
    o el botón Cancelar.

    Nota: Blade NO soporta comentarios anidados — un de forma normal interno cerraría
    el bloque externo y el resto se renderizaría como texto literal en la
    página. Por eso aquí no se documenta inline con forma normal, sino
    listando los atributos abajo del ejemplo.
--}}
<dialog id="confirm-modal" class="confirm-modal" aria-labelledby="confirm-modal-title">
    <div class="confirm-modal-card">
        <div class="flex items-start gap-3">
            <div data-confirm-icon class="confirm-modal-icon confirm-modal-icon--danger">
                {{-- Icono se actualiza vía JS según variant; default: alert (danger) --}}
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 9v3.75m9.303 3.376c.866 1.5-.217 3.374-1.948 3.374H4.645c-1.732 0-2.813-1.875-1.948-3.374L9.4 3.751c.866-1.5 3.032-1.5 3.898 0l8.005 12.751zM12 15.75h.008v.008H12v-.008z"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h3 id="confirm-modal-title" data-confirm-title
                    class="text-base font-semibold text-slate-900">
                    Confirmar acción
                </h3>
                <p data-confirm-message class="text-sm text-slate-600 mt-1 whitespace-pre-line"></p>
            </div>
        </div>

        <div class="mt-5 flex items-center justify-end gap-2">
            <button type="button" data-confirm-cancel class="btn-secondary">Cancelar</button>
            <button type="button" data-confirm-ok class="btn-danger">Confirmar</button>
        </div>
    </div>
</dialog>
