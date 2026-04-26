{{-- Uso: @include('admin.partials._status-badge', ['status' => $model->status]) --}}
@php
    /** @var \App\Enums\ContentStatus $status */
    [$class, $label] = match ($status) {
        \App\Enums\ContentStatus::Draft     => ['chip chip--draft',     'Borrador'],
        \App\Enums\ContentStatus::Published => ['chip chip--published', 'Publicado'],
        \App\Enums\ContentStatus::Archived  => ['chip chip--archived',  'Archivado'],
        default                             => ['chip chip--neutral',   '—'],
    };
@endphp
<span class="{{ $class }}">{{ $label }}</span>
