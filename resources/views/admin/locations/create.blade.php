@extends('admin.layouts.app')

@section('title', 'Nueva sucursal')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.locations.index') }}" class="text-slate-400 hover:text-slate-700 transition-colors">Sucursales</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Nueva</span>
    </nav>
@endsection

@section('content')
<div class="max-w-3xl">
    <h1 class="text-xl font-semibold text-slate-900 mb-6">Nueva sucursal</h1>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form method="POST" action="{{ route('admin.locations.store') }}" novalidate>
            @csrf
            <div class="space-y-5">
                {{-- Contenido editorial (traducible) --}}
                <x-admin.translatable-tabs :fields="[
                    ['name' => 'name',        'label' => 'Nombre',      'required' => true, 'maxlength' => 200],
                    ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 5000],
                    ['name' => 'hours_text',  'label' => 'Horario',     'type' => 'textarea', 'rows' => 2, 'maxlength' => 1500],
                ]" />

                @include('admin.partials._form-group', ['name' => 'address', 'label' => 'Dirección', 'value' => old('address'), 'required' => true])

                <div class="grid grid-cols-3 gap-5">
                    @include('admin.partials._form-group', ['name' => 'city', 'label' => 'Ciudad', 'value' => old('city')])
                    @include('admin.partials._form-group', ['name' => 'state', 'label' => 'Estado', 'value' => old('state')])
                    @include('admin.partials._form-group', ['name' => 'country_code', 'label' => 'País ISO', 'value' => old('country_code', 'MX')])
                </div>

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', ['name' => 'lat', 'label' => 'Latitud', 'type' => 'number', 'value' => old('lat')])
                    @include('admin.partials._form-group', ['name' => 'lng', 'label' => 'Longitud', 'type' => 'number', 'value' => old('lng')])
                </div>

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', ['name' => 'maps_url', 'label' => 'Google Maps URL', 'type' => 'url', 'value' => old('maps_url')])
                    @include('admin.partials._form-group', ['name' => 'whatsapp_url', 'label' => 'WhatsApp URL', 'type' => 'url', 'value' => old('whatsapp_url')])
                </div>

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', ['name' => 'phone', 'label' => 'Teléfono principal', 'value' => old('phone')])
                    @include('admin.partials._form-group', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => old('email')])
                </div>

                @include('admin.partials._form-group', ['name' => 'phones_raw', 'label' => 'Teléfonos (uno por línea)', 'type' => 'textarea', 'value' => old('phones_raw'), 'rows' => 3])

                <div class="grid grid-cols-2 gap-5">
                    @include('admin.partials._form-group', ['name' => 'slug', 'label' => 'Slug', 'value' => old('slug')])
                    @include('admin.partials._form-group', ['name' => 'sort_order', 'label' => 'Orden', 'type' => 'number', 'value' => old('sort_order', '0')])
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_primary" value="1" {{ old('is_primary') ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Marcar como sucursal principal
                </label>
            </div>

            <div class="mt-6 flex items-center justify-between pt-5 border-t border-slate-100">
                <a href="{{ route('admin.locations.index') }}" class="text-sm text-slate-500 hover:text-slate-700 transition-colors">Cancelar</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">Guardar sucursal</button>
            </div>
        </form>
    </div>
</div>
@endsection
