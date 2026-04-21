@extends('admin.layouts.app')

@section('title', 'Precio — ' . ($product->esTranslation?->name ?? $product->slug))

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.products.index') }}"
           class="text-slate-400 hover:text-slate-700 transition-colors">Productos</a>
        <span class="text-slate-300">/</span>
        <a href="{{ route('admin.products.edit', $product) }}"
           class="text-slate-400 hover:text-slate-700 transition-colors">
            {{ $product->esTranslation?->name ?? $product->slug }}
        </a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Precio</span>
    </nav>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">

    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold text-slate-900">Gestión de precio</h1>
        <a href="{{ route('admin.products.edit', $product) }}"
           class="text-sm text-slate-500 hover:text-slate-700 transition-colors">
            ← Volver al producto
        </a>
    </div>

    {{-- ── Precio actual ──────────────────────────────────────────────────── --}}
    @if($current)
        <div class="bg-indigo-600 rounded-xl p-6 text-white">
            <p class="text-indigo-200 text-xs font-semibold uppercase tracking-widest mb-1">
                Precio actual
            </p>
            <div class="flex items-end gap-3 mb-3">
                <span class="text-4xl font-bold tracking-tight">
                    ${{ number_format((float) $current->price_amount, 2) }}
                </span>
                <span class="text-indigo-300 text-lg mb-0.5">{{ $current->currency_code }}</span>
            </div>
            <div class="flex flex-wrap gap-x-5 gap-y-1 text-sm text-indigo-200">
                <span>Establecido {{ $current->created_at->diffForHumans() }}</span>
                @if($current->createdByUser)
                    <span>por {{ $current->createdByUser->name }}</span>
                @endif
                @if($current->notes)
                    <span class="italic">"{{ $current->notes }}"</span>
                @endif
            </div>
        </div>
    @else
        <div class="bg-slate-100 border-2 border-dashed border-slate-300 rounded-xl p-8 text-center">
            <p class="text-slate-500 text-sm">Este producto aún no tiene un precio establecido.</p>
            <p class="text-slate-400 text-xs mt-1">Usa el formulario de abajo para añadir el primer precio.</p>
        </div>
    @endif

    {{-- ── Formulario: actualizar precio ─────────────────────────────────── --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">
            {{ $current ? 'Actualizar precio' : 'Establecer precio inicial' }}
        </h2>

        <form method="POST"
              action="{{ route('admin.products.prices.store', $product) }}"
              novalidate>
            @csrf

            <div class="space-y-4">

                {{-- Monto --}}
                <div>
                    <label for="price_amount"
                           class="block text-sm font-medium text-slate-700 mb-1.5">
                        Nuevo precio
                        <span class="text-red-500 ml-0.5">*</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <span class="text-slate-400 text-sm font-medium">$</span>
                        <input id="price_amount"
                               type="number"
                               name="price_amount"
                               value="{{ old('price_amount') }}"
                               min="0.01"
                               step="0.01"
                               placeholder="{{ $current ? number_format((float) $current->price_amount, 2) : '0.00' }}"
                               required
                               class="block w-40 rounded-lg border px-3 py-2 text-sm text-slate-900
                                      shadow-sm transition focus:outline-none focus:ring-2
                                      {{ $errors->has('price_amount')
                                          ? 'border-red-400 focus:ring-red-400'
                                          : 'border-slate-300 focus:ring-indigo-500 focus:border-indigo-500' }}">

                        {{-- Moneda --}}
                        <select name="currency_code"
                                class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700
                                       shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                       focus:border-indigo-500 transition">
                            <option value="MXN" {{ old('currency_code', 'MXN') === 'MXN' ? 'selected' : '' }}>MXN</option>
                            <option value="USD" {{ old('currency_code') === 'USD' ? 'selected' : '' }}>USD</option>
                        </select>
                    </div>
                    @error('price_amount')
                        <p class="mt-1.5 text-xs text-red-600 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                      d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                      clip-rule="evenodd"/>
                            </svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Notas opcionales --}}
                <div>
                    <label for="notes"
                           class="block text-sm font-medium text-slate-700 mb-1.5">
                        Motivo del cambio
                        <span class="text-slate-400 font-normal">(opcional)</span>
                    </label>
                    <input id="notes"
                           type="text"
                           name="notes"
                           value="{{ old('notes') }}"
                           placeholder="Ej. Ajuste por inflación, Promoción de temporada…"
                           maxlength="500"
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                  text-slate-900 shadow-sm placeholder-slate-400 focus:outline-none
                                  focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    @error('notes')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="mt-5 flex items-center justify-between pt-5 border-t border-slate-100">
                <p class="text-xs text-slate-400">
                    El precio anterior quedará en el historial.
                </p>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5
                               text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Actualizar precio
                </button>
            </div>
        </form>
    </div>

    {{-- ── Historial ───────────────────────────────────────────────────────── --}}
    @if($history->count() > 0)
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-semibold text-slate-700">
                    Historial de precios
                    <span class="ml-1 text-slate-400 font-normal">({{ $history->count() }})</span>
                </h2>
            </div>

            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Precio</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Moneda</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Motivo</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Establecido</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Por</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($history as $entry)
                        <tr class="{{ $entry->is_current ? 'bg-indigo-50/40' : 'hover:bg-slate-50/50' }} transition-colors">
                            <td class="px-5 py-3.5">
                                <span class="text-sm font-semibold {{ $entry->is_current ? 'text-indigo-700' : 'text-slate-700' }}">
                                    ${{ number_format((float) $entry->price_amount, 2) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-sm text-slate-500">
                                {{ $entry->currency_code }}
                            </td>
                            <td class="px-5 py-3.5 text-sm text-slate-500 italic">
                                {{ $entry->notes ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-sm text-slate-500" title="{{ $entry->created_at->format('d/m/Y H:i:s') }}">
                                {{ $entry->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-5 py-3.5 text-sm text-slate-500">
                                {{ $entry->createdByUser?->name ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if($entry->is_current)
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs
                                                 font-medium bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200">
                                        Actual
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">Historial</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

</div>
@endsection
