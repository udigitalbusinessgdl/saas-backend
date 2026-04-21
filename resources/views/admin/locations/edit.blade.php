@extends('admin.layouts.app')

@section('title', 'Editar sucursal')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.locations.index') }}" class="text-slate-400 hover:text-slate-700 transition-colors">Sucursales</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">{{ $location->esTranslation?->name ?? 'Editar' }}</span>
    </nav>
@endsection

@section('content')
<div class="max-w-3xl">
    <h1 class="text-xl font-semibold text-slate-900 mb-6">Editar sucursal</h1>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form method="POST" action="{{ route('admin.locations.update', $location) }}" novalidate>
            @csrf
            @method('PUT')

            <div class="space-y-5">
                @include('admin.partials._form-group', ['name' => 'name', 'label' => 'Nombre (ES)', 'value' => old('name', $location->esTranslation?->name), 'required' => true])
                @include('admin.partials._form-group', ['name' => 'description', 'label' => 'Descripción (ES)', 'type' => 'textarea', 'value' => old('description', $location->esTranslation?->description), 'rows' => 3])
                @include('admin.partials._form-group', ['name' => 'hours_text', 'label' => 'Horario (ES)', 'type' => 'textarea', 'value' => old('hours_text', $location->esTranslation?->hours_text), 'rows' => 2])

                @include('admin.partials._form-group', ['name' => 'address', 'label' => 'Dirección', 'value' => old('address', $location->address), 'required' => true])

                <div class="grid grid-cols-3 gap-5">
                    @include('admin.partials._form-group', ['name' => 'city', 'label' => 'Ciudad', 'value' => old('city', $location->city)])
                    @include('admin.partials._form-group', ['name' => 'state', 'label' => 'Estado', 'value' => old('state', $location->state)])
                    @include('admin.partials._form-group', ['name' => 'country_code', 'label' => 'País ISO', 'value' => old('country_code', $location->country_code)])
                </div>

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', ['name' => 'lat', 'label' => 'Latitud', 'type' => 'number', 'value' => old('lat', $location->lat)])
                    @include('admin.partials._form-group', ['name' => 'lng', 'label' => 'Longitud', 'type' => 'number', 'value' => old('lng', $location->lng)])
                </div>

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', ['name' => 'maps_url', 'label' => 'Google Maps URL', 'type' => 'url', 'value' => old('maps_url', $location->maps_url)])
                    @include('admin.partials._form-group', ['name' => 'whatsapp_url', 'label' => 'WhatsApp URL', 'type' => 'url', 'value' => old('whatsapp_url', $location->whatsapp_url)])
                </div>

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', ['name' => 'phone', 'label' => 'Teléfono principal', 'value' => old('phone', $location->phone)])
                    @include('admin.partials._form-group', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => old('email', $location->email)])
                </div>

                @include('admin.partials._form-group', ['name' => 'phones_raw', 'label' => 'Teléfonos (uno por línea)', 'type' => 'textarea', 'value' => old('phones_raw', implode(PHP_EOL, $location->phones ?? [])), 'rows' => 3])

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', ['name' => 'slug', 'label' => 'Slug', 'value' => old('slug', $location->slug)])
                    @include('admin.partials._form-group', ['name' => 'sort_order', 'label' => 'Orden', 'type' => 'number', 'value' => old('sort_order', $location->sort_order)])
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_primary" value="1" {{ old('is_primary', $location->is_primary) ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Marcar como sucursal principal
                </label>
            </div>

            <div class="mt-6 flex items-center justify-between pt-5 border-t border-slate-100">
                <a href="{{ route('admin.locations.index') }}" class="text-sm text-slate-500 hover:text-slate-700 transition-colors">Volver al listado</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
@endsection
