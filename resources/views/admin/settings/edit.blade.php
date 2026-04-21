@extends('admin.layouts.app')

@section('title', 'Configuración de la página')

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <span class="text-slate-400">Admin</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Configuración de la página</span>
    </nav>
@endsection

@section('content')
<div class="max-w-3xl space-y-6">
    <h1 class="text-xl font-semibold text-slate-900">Configuración de la página</h1>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form method="POST" action="{{ route('admin.settings.update') }}" novalidate>
            @csrf
            @method('PUT')

            <div class="space-y-6">
                <div>
                    <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide mb-4">Contacto global</h2>
                    <div class="grid grid-cols-2 gap-5">
                        @include('admin.partials._form-group', ['name' => 'phone', 'label' => 'Teléfono', 'value' => old('phone', $settings['phone'] ?? null)])
                        @include('admin.partials._form-group', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => old('email', $settings['email'] ?? null)])
                    </div>
                    <div class="mt-5">
                        @include('admin.partials._form-group', ['name' => 'whatsapp', 'label' => 'WhatsApp principal URL', 'type' => 'url', 'value' => old('whatsapp', $settings['whatsapp'] ?? null)])
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-6">
                    <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide mb-4">Redes sociales</h2>
                    <div class="grid grid-cols-2 gap-5">
                        @include('admin.partials._form-group', ['name' => 'facebook', 'label' => 'Facebook URL', 'type' => 'url', 'value' => old('facebook', $settings['social']['facebook'] ?? null)])
                        @include('admin.partials._form-group', ['name' => 'instagram', 'label' => 'Instagram URL', 'type' => 'url', 'value' => old('instagram', $settings['social']['instagram'] ?? null)])
                        @include('admin.partials._form-group', ['name' => 'tiktok', 'label' => 'TikTok URL', 'type' => 'url', 'value' => old('tiktok', $settings['social']['tiktok'] ?? null)])
                        @include('admin.partials._form-group', ['name' => 'youtube', 'label' => 'YouTube URL', 'type' => 'url', 'value' => old('youtube', $settings['social']['youtube'] ?? null)])
                        @include('admin.partials._form-group', ['name' => 'x', 'label' => 'X/Twitter URL', 'type' => 'url', 'value' => old('x', $settings['social']['x'] ?? null)])
                    </div>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end pt-5 border-t border-slate-100">
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">Guardar configuración</button>
            </div>
        </form>
    </div>
</div>
@endsection
