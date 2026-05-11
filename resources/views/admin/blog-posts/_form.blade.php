@props([
    'post' => null,
])

@php
    $values = [
        'slug'              => old('slug', $post?->slug),
        'featured_media_id' => old('featured_media_id', $post?->featured_media_id),
    ];
    // Abrir SEO si hay errores en cualquier locale o si llegó old() con campos SEO.
    $hasSeoOld = collect(\App\Support\Locale::tenantSupported())
        ->some(fn ($l) => old("translations.$l.meta_title") !== null
                       || old("translations.$l.meta_description") !== null);
    $hasSeoErrors = collect(\App\Support\Locale::tenantSupported())
        ->some(fn ($l) => $errors->hasAny(["translations.$l.meta_title", "translations.$l.meta_description"]));
@endphp

{{-- Contenido editorial (traducible) --}}
<x-admin.translatable-tabs :model="$post" :fields="[
    ['name' => 'title',    'label' => 'Título',    'required' => true, 'maxlength' => 200, 'placeholder' => 'Ej. Cómo elegir el pastel para tu boda'],
    ['name' => 'subtitle', 'label' => 'Subtítulo', 'maxlength' => 300, 'placeholder' => 'Una línea breve que acompañe al título'],
    ['name' => 'body',     'label' => 'Contenido', 'type' => 'textarea', 'rows' => 12, 'help' => 'Acepta HTML básico (p, h2, ul, a, img). Se renderiza tal cual en el sitio público.'],
]" />

<div>
    <label class="form-label">Slug</label>
    <input type="text" name="slug" value="{{ $values['slug'] }}" maxlength="200"
           pattern="[a-z0-9-]+"
           class="form-input" placeholder="se-genera-automatico-si-lo-dejas-vacio">
    <p class="form-help">URL-friendly. Si lo dejas vacío se genera del título.</p>
    @error('slug') <p class="form-error">{{ $message }}</p> @enderror
</div>

@include('admin.partials._media-picker', [
    'name'    => 'featured_media_id',
    'label'   => 'Imagen destacada',
    'current' => $values['featured_media_id'],
    'help'    => 'Aparece como portada del post. Opcional.',
])

<details class="form-card-section" @if($hasSeoOld || $hasSeoErrors) open @endif>
    <summary class="cursor-pointer list-none flex items-center gap-2 text-sm font-medium text-slate-700">
        <svg class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
        Avanzado / SEO (por idioma)
    </summary>

    <div class="mt-4">
        <x-admin.translatable-tabs :model="$post" :fields="[
            ['name' => 'meta_title',       'label' => 'Meta título',      'maxlength' => 200, 'help' => 'Título que aparece en buscadores. Si lo dejas vacío, usa el título del post.'],
            ['name' => 'meta_description', 'label' => 'Meta descripción', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 500, 'help' => '120-160 caracteres recomendados.'],
        ]" />
    </div>
</details>
