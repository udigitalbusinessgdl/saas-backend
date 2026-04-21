{{-- Uso: @include('admin.partials._status-badge', ['status' => $model->status]) --}}
@php
/** @var \App\Enums\ContentStatus $status */
$cfg = match ($status) {
    \App\Enums\ContentStatus::Draft     => ['bg-slate-100 text-slate-700 ring-slate-200',    'Borrador'],
    \App\Enums\ContentStatus::Published => ['bg-green-100 text-green-700 ring-green-200',    'Publicado'],
    \App\Enums\ContentStatus::Archived  => ['bg-amber-100 text-amber-700 ring-amber-200',    'Archivado'],
    default                             => ['bg-slate-100 text-slate-600 ring-slate-200',    '—'],
};
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $cfg[0] }}">
    {{ $cfg[1] }}
</span>
