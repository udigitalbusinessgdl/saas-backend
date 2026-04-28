{{--
    Botón compacto de acción para datatables.

    Renderiza link (GET) o form (POST/DELETE/PUT/PATCH). Tooltip nativo via title.

    Uso:
    @include('admin.partials._row-action', [
        'icon'    => 'edit',                 // edit|view|publish|archive|restore|delete|download
        'label'   => 'Editar',               // tooltip
        'href'    => route('admin.x.edit'),  // si es link
        // o
        'action'  => route('admin.x.publish'), 'method' => 'POST',
        'variant' => 'info',                 // info|positive|warn|danger|neutral (default: neutral)
        'confirm' => '¿Eliminar?',           // opcional, solo en form
    ])
--}}
@php
    $variant = $variant ?? 'neutral';
    $variantClass = match ($variant) {
        'positive' => 'row-action--positive',
        'warn'     => 'row-action--warn',
        'danger'   => 'row-action--danger',
        'info'     => 'row-action--info',
        default    => '',
    };

    $paths = [
        // Lápiz (editar)
        'edit'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.687a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125l-3-3"/>',
        // Ojo (ver)
        'view'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
        // Check circle (publicar)
        'publish' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        // Caja (archivar)
        'archive' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>',
        // Rotación (restaurar / reactivar)
        'restore' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992V4.355m0 4.992l-3.181-3.183a8.25 8.25 0 00-13.803 3.7M3 16h.083a8.25 8.25 0 0013.803 3.7l3.181-3.182m0 0V11.5"/>',
        // Basura (eliminar)
        'delete'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>',
        // Flecha abajo (descargar)
        'download'=> '<path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>',
        // Más opciones (vertical dots)
        'more'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75a.75.75 0 110-1.5.75.75 0 010 1.5zM12 12.75a.75.75 0 110-1.5.75.75 0 010 1.5zM12 18.75a.75.75 0 110-1.5.75.75 0 010 1.5z"/>',
        // Llave (reset password)
        'key'     => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/>',
        // Pausa
        'pause'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25v13.5m-7.5-13.5v13.5"/>',
        // Play
        'play'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z"/>',
    ];
    $iconSvg = $paths[$icon ?? 'view'] ?? $paths['view'];
@endphp

@if(! empty($href))
    <a href="{{ $href }}"
       class="row-action {{ $variantClass }}"
       title="{{ $label ?? '' }}"
       aria-label="{{ $label ?? '' }}">
        <svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"
             xmlns="http://www.w3.org/2000/svg">{!! $iconSvg !!}</svg>
    </a>
@else
    <form method="POST" action="{{ $action }}" class="inline"
          @if(!empty($confirm))
              data-confirm="{{ $confirm }}"
              data-confirm-variant="{{ $variant ?? 'danger' }}"
              data-confirm-action="{{ $confirmAction ?? ($label ?? 'Confirmar') }}"
          @endif>
        @csrf
        @if(($method ?? 'POST') !== 'POST')
            @method($method)
        @endif
        <button type="submit"
                class="row-action {{ $variantClass }}"
                title="{{ $label ?? '' }}"
                aria-label="{{ $label ?? '' }}">
            <svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"
                 xmlns="http://www.w3.org/2000/svg">{!! $iconSvg !!}</svg>
        </button>
    </form>
@endif
