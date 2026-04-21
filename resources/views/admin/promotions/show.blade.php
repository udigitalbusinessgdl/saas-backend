@extends('admin.layouts.app')

@section('title', 'Promoción')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.promotions.index') }}" class="text-slate-400 hover:text-slate-700 transition-colors">Promociones</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">{{ $promotion->esTranslation?->title ?? $promotion->slug }}</span>
    </nav>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">

    {{-- Flash --}}
    @if(session('success'))
        <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Cabecera --}}
    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">
                {{ $promotion->esTranslation?->title ?? '—' }}
            </h1>
            @if($promotion->esTranslation?->subtitle)
                <p class="text-sm text-slate-500 mt-0.5">{{ $promotion->esTranslation->subtitle }}</p>
            @endif
            <p class="text-xs text-slate-400 font-mono mt-1">{{ $promotion->slug }}</p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            @include('admin.partials._status-badge', ['status' => $promotion->status])
        </div>
    </div>

    {{-- Acciones editoriales --}}
    <div class="flex items-center gap-3">
        @can('update', $promotion)
            <a href="{{ route('admin.promotions.edit', $promotion) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2
                      text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 transition-colors">
                Editar
            </a>
        @endcan

        @if($promotion->isDraft())
            @can('publish', $promotion)
                <form method="POST" action="{{ route('admin.promotions.publish', $promotion) }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-4 py-2
                                   text-sm font-medium text-white shadow-sm hover:bg-green-700 transition-colors">
                        Publicar
                    </button>
                </form>
            @endcan
        @elseif($promotion->isPublished())
            @can('archive', $promotion)
                <form method="POST" action="{{ route('admin.promotions.archive', $promotion) }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-4 py-2
                                   text-sm font-medium text-white shadow-sm hover:bg-amber-600 transition-colors">
                        Archivar
                    </button>
                </form>
            @endcan
        @endif
    </div>

    {{-- Datos principales --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm divide-y divide-slate-100">

        <div class="grid grid-cols-3 gap-4 px-6 py-4">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Prioridad</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $promotion->priority }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Tipo</p>
                <p class="mt-1 text-sm text-slate-700">{{ $promotion->kind ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Vigencia activa</p>
                <p class="mt-1 text-sm text-slate-700">{{ $promotion->isActive() ? 'Sí' : 'No' }}</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 px-6 py-4">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Inicio</p>
                <p class="mt-1 text-sm text-slate-700">{{ $promotion->start_at?->format('d/m/Y H:i') ?? 'Sin restricción' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Fin</p>
                <p class="mt-1 text-sm text-slate-700">{{ $promotion->end_at?->format('d/m/Y H:i') ?? 'Sin restricción' }}</p>
            </div>
        </div>

        @if($promotion->cta_url || $promotion->button_label)
        <div class="px-6 py-4">
            <p class="text-xs font-medium text-slate-500 uppercase tracking-wide mb-2">CTA</p>
            @if($promotion->button_label)
                <p class="text-sm text-slate-700">Botón: <span class="font-medium">{{ $promotion->button_label }}</span></p>
            @endif
            @if($promotion->cta_url)
                <p class="text-sm text-slate-500 font-mono break-all">{{ $promotion->cta_url }}</p>
            @endif
        </div>
        @endif

        @if($promotion->esTranslation?->description)
        <div class="px-6 py-4">
            <p class="text-xs font-medium text-slate-500 uppercase tracking-wide mb-2">Descripción</p>
            <p class="text-sm text-slate-700 whitespace-pre-wrap">{{ $promotion->esTranslation->description }}</p>
        </div>
        @endif

    </div>

    {{-- Media --}}
    @if($promotion->media)
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide mb-4">Banner / Imagen</h2>
        <div class="flex items-center gap-4">
            @if($promotion->media->isImage())
                <img src="{{ $promotion->media->publicUrl() }}"
                     alt="{{ $promotion->media->alt_text }}"
                     class="h-24 w-24 object-cover rounded-lg border border-slate-200 shadow-sm">
            @endif
            <div class="text-sm text-slate-600">
                <p class="font-medium text-slate-800">{{ $promotion->media->filename }}</p>
                <p class="text-xs text-slate-400">{{ $promotion->media->mime_type }} · {{ $promotion->media->humanSize() }}</p>
                @if($promotion->media->alt_text)
                    <p class="text-xs text-slate-500 mt-1">Alt: {{ $promotion->media->alt_text }}</p>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- Productos vinculados --}}
    @if($promotion->products->isNotEmpty())
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide mb-4">
            Productos vinculados ({{ $promotion->products->count() }})
        </h2>
        <ul class="divide-y divide-slate-100">
            @foreach($promotion->products as $product)
                <li class="py-2.5 flex items-center justify-between">
                    <span class="text-sm text-slate-700">{{ $product->esTranslation?->name ?? '—' }}</span>
                    <span class="text-xs text-slate-400 font-mono">{{ $product->slug }}</span>
                </li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Auditoría --}}
    @if($auditLogs->isNotEmpty())
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide mb-4">Historial reciente</h2>
        <ul class="space-y-2">
            @foreach($auditLogs as $log)
                <li class="flex items-center justify-between text-xs text-slate-500">
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 font-medium
                                 bg-slate-100 text-slate-700">{{ $log->action }}</span>
                    <span>{{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i') }}</span>
                </li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Meta --}}
    <div class="text-xs text-slate-400 space-y-0.5 pb-4">
        <p>Creada el {{ $promotion->created_at->format('d/m/Y H:i') }}
           @if($promotion->createdBy) por {{ $promotion->createdBy->name }} @endif
        </p>
        @if($promotion->published_at)
            <p>Publicada el {{ $promotion->published_at->format('d/m/Y H:i') }}</p>
        @endif
    </div>

</div>
@endsection
