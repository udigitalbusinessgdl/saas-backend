@extends('admin.layouts.app')

@section('title', 'Librería de media')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-700 font-medium">Media</span>
    </nav>
@endsection

@section('content')
<div class="space-y-6">

    {{-- ── Cabecera ─────────────────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold text-slate-900">Librería de media</h1>
        @can('create', \App\Models\MediaAsset::class)
            <a href="{{ route('admin.media.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5
                      text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                Subir archivo
            </a>
        @endcan
    </div>

    {{-- ── Grid de assets ───────────────────────────────────────────────────── --}}
    @if($assets->isEmpty())
        <div class="bg-white border-2 border-dashed border-slate-300 rounded-xl py-20 text-center">
            <svg class="mx-auto w-12 h-12 text-slate-300 mb-4" fill="none" stroke="currentColor"
                 stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5M21 7.5V18a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18V7.5"/>
            </svg>
            <p class="text-slate-500 font-medium">No hay archivos subidos todavía.</p>
            <p class="text-slate-400 text-sm mt-1">
                <a href="{{ route('admin.media.create') }}" class="text-indigo-600 hover:underline">
                    Sube el primer archivo
                </a>
            </p>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach($assets as $asset)
                <div class="relative group {{ $asset->trashed() ? 'opacity-50' : '' }}">

                    {{-- Badge de eliminado --}}
                    @if($asset->trashed())
                        <div class="absolute top-2 left-2 z-10">
                            <span class="inline-flex items-center rounded-md bg-red-100 px-1.5 py-0.5
                                         text-xs font-medium text-red-700">
                                Eliminado
                            </span>
                        </div>
                    @endif

                    <a href="{{ $asset->trashed() ? '#' : route('admin.media.show', $asset) }}"
                       class="block bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden
                              {{ $asset->trashed() ? 'pointer-events-none' : 'hover:border-indigo-300 hover:shadow-md' }}
                              transition-all">

                        {{-- Thumbnail --}}
                        <div class="aspect-square bg-slate-100 flex items-center justify-center overflow-hidden">
                            @if($asset->isImage())
                                <img src="{{ $asset->publicUrl() }}"
                                     alt="{{ $asset->alt_text ?? $asset->filename }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                     loading="lazy">
                            @else
                                <svg class="w-10 h-10 text-slate-400" fill="none" stroke="currentColor"
                                     stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                                </svg>
                            @endif
                        </div>

                        {{-- Meta --}}
                        <div class="px-2.5 py-2">
                            <p class="text-xs font-medium text-slate-700 truncate" title="{{ $asset->filename }}">
                                {{ $asset->filename }}
                            </p>
                            <p class="text-xs text-slate-400 mt-0.5">{{ $asset->humanSize() }}</p>
                        </div>
                    </a>

                    {{-- Botón restaurar (solo para eliminados) --}}
                    @if($asset->trashed())
                        @can('restore', $asset)
                            <form method="POST"
                                  action="{{ route('admin.media.restore', $asset->id) }}"
                                  class="mt-1.5">
                                @csrf
                                <button type="submit"
                                        class="w-full rounded-lg border border-slate-300 px-2 py-1.5
                                               text-xs font-medium text-slate-600 hover:bg-slate-50
                                               hover:border-indigo-300 hover:text-indigo-700 transition-colors">
                                    Restaurar
                                </button>
                            </form>
                        @endcan
                    @endif

                </div>
            @endforeach
        </div>

        {{-- Paginación --}}
        @if($assets->hasPages())
            <div class="flex justify-center">
                {{ $assets->links() }}
            </div>
        @endif
    @endif

</div>
@endsection
