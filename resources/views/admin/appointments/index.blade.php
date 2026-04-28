@extends('admin.layouts.app')

@section('title', 'Citas')

@section('breadcrumb')
    <span class="text-slate-700 text-sm font-medium">Citas</span>
@endsection

@section('content')
<div class="space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Citas</h1>
            <p class="page-subtitle">{{ $appointments->total() }} registros · {{ $counts['pending'] }} pendientes</p>
        </div>
    </div>

    {{-- ── Citas de hoy (recordatorio) ──────────────────────────────────────
         Siempre se muestra (con empty state cuando no hay) — es un punto fijo
         de atención del día, no algo que aparece/desaparece. --}}
    <div class="bg-gradient-to-br from-violet-50 to-violet-100/60 border border-violet-200 rounded-xl p-5">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-violet-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                </svg>
                <h2 class="text-sm font-semibold text-violet-900">Citas de hoy</h2>
                @if($appointmentsToday->isNotEmpty())
                    <span class="chip chip--info">{{ $appointmentsToday->count() }}</span>
                @endif
            </div>
            <span class="text-xs text-violet-700/80">Hoy · {{ today()->format('d/m/Y') }}</span>
        </div>

        @if($appointmentsToday->isEmpty())
            <p class="text-sm text-violet-800/80">No hay citas programadas en el sistema para hoy.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($appointmentsToday as $apt)
                    @php
                        $aptPhoneDigits = preg_replace('/\D+/', '', $apt->phone ?? '');
                        if (strlen($aptPhoneDigits) === 10) {
                            $aptPhoneDigits = '52' . $aptPhoneDigits;
                        }
                    @endphp
                    <div class="bg-white border border-violet-200/80 rounded-lg p-3 shadow-sm">
                        <div class="flex items-baseline justify-between gap-2 mb-1">
                            <span class="font-mono text-base font-bold text-violet-700">{{ $apt->requested_at->format('H:i') }}</span>
                            <span class="text-[11px] text-slate-400">{{ $apt->requested_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-sm font-medium text-slate-900 truncate">{{ $apt->name }}</p>
                        @if($apt->topic)
                            <p class="text-xs text-slate-500 truncate mt-0.5">{{ $apt->topic }}</p>
                        @endif
                        <div class="flex items-center gap-2 mt-2 pt-2 border-t border-slate-100">
                            <a href="{{ route('admin.appointments.show', $apt) }}"
                               class="text-xs font-medium text-violet-700 hover:text-violet-900">Ver →</a>
                            @if($apt->phone)
                                <a href="https://wa.me/{{ $aptPhoneDigits }}" target="_blank" rel="noopener noreferrer"
                                   title="WhatsApp"
                                   class="ml-auto inline-flex items-center gap-1 text-xs text-green-700 hover:text-green-800">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.626.712.226 1.36.194 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                    </svg>
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Filtros (reactivos: cualquier cambio re-envía el form) --}}
    <form method="GET" class="bg-white rounded-xl border border-slate-200 shadow-sm p-3 flex flex-wrap items-end gap-3">
        <div>
            <label class="form-label text-xs">Status</label>
            <select name="status" class="form-select w-44" onchange="this.form.submit()">
                <option value="">Todos ({{ $counts['all'] }})</option>
                <option value="pending"   @selected($statusFilter === 'pending')>Pendiente ({{ $counts['pending'] }})</option>
                <option value="completed" @selected($statusFilter === 'completed')>Realizada ({{ $counts['completed'] }})</option>
                <option value="cancelled" @selected($statusFilter === 'cancelled')>Cancelada ({{ $counts['cancelled'] }})</option>
            </select>
        </div>
        <div>
            <label class="form-label text-xs">Fecha desde</label>
            <input type="date" name="from" value="{{ $dateFrom }}" class="form-input w-40" onchange="this.form.submit()">
        </div>
        <div>
            <label class="form-label text-xs">Hasta</label>
            <input type="date" name="to" value="{{ $dateTo }}" class="form-input w-40" onchange="this.form.submit()">
        </div>
        <div>
            <label class="form-label text-xs">Buscar</label>
            <input type="text" name="q" value="{{ $search }}" placeholder="nombre o email..." class="form-input w-56">
        </div>
        @if(request()->hasAny(['status', 'from', 'to', 'q']))
            <a href="{{ route('admin.appointments.index') }}" class="btn-link">Limpiar</a>
        @endif
    </form>

    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="data-table-th">Cliente</th>
                    <th class="data-table-th">Asunto</th>
                    <th class="data-table-th">Fecha solicitada</th>
                    <th class="data-table-th">Status</th>
                    <th class="data-table-th text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($appointments as $apt)
                    @php $isOverdue = $apt->status === \App\Enums\AppointmentStatus::Pending && $apt->requested_at->isPast(); @endphp
                    <tr>
                        <td class="data-table-td">
                            <div class="font-medium text-slate-900">{{ $apt->name }}</div>
                            <div class="text-xs text-slate-400">{{ $apt->email }} · {{ $apt->phone }}</div>
                        </td>
                        <td class="data-table-td text-slate-600">
                            {{ $apt->topic ? \Illuminate\Support\Str::limit($apt->topic, 60) : '—' }}
                        </td>
                        <td class="data-table-td text-xs whitespace-nowrap">
                            <span class="{{ $isOverdue ? 'text-amber-700 font-medium' : 'text-slate-700' }}">
                                {{ $apt->requested_at->format('d/m/Y H:i') }}
                            </span>
                            @if($isOverdue)
                                <span class="block text-[11px] text-amber-600">⚠ Vencida</span>
                            @endif
                        </td>
                        <td class="data-table-td">
                            <span class="{{ $apt->status->chip() }}">{{ $apt->status->label() }}</span>
                        </td>
                        <td class="data-table-td">
                            <div class="row-actions">
                                @include('admin.partials._row-action', [
                                    'icon'    => 'view',
                                    'label'   => 'Ver detalle',
                                    'href'    => route('admin.appointments.show', $apt),
                                    'variant' => 'info',
                                ])
                                @can('delete', $apt)
                                    @include('admin.partials._row-action', [
                                        'icon'    => 'archive',
                                        'label'   => 'Archivar',
                                        'action'  => route('admin.appointments.destroy', $apt),
                                        'method'  => 'DELETE',
                                        'variant' => 'danger',
                                        'confirm' => '¿Archivar la cita de '.$apt->name.'?',
                                    ])
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="data-table-empty">No hay citas que coincidan con el filtro.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($appointments->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $appointments->links() }}</div>
        @endif
    </div>

</div>
@endsection
