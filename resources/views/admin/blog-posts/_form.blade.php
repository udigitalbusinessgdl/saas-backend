@props([
    'post' => null,
])

@php
    $values = [
        'title'            => old('title',            $post?->esTranslation?->title),
        'subtitle'         => old('subtitle',         $post?->esTranslation?->subtitle),
        'body'             => old('body',             $post?->esTranslation?->body),
        'slug'             => old('slug',             $post?->slug),
        'meta_title'       => old('meta_title',       $post?->esTranslation?->meta_title),
        'meta_description' => old('meta_description', $post?->esTranslation?->meta_description),
        'featured_media_id'=> old('featured_media_id', $post?->featured_media_id),
    ];
    $hasSeoOld = old('meta_title') !== null || old('meta_description') !== null;
@endphp

<div>
    <label class="form-label">
        Título <span class="required-mark">*</span>
    </label>
    <input type="text" name="title" value="{{ $values['title'] }}" required maxlength="200"
           class="form-input" placeholder="Ej. Cómo elegir el pastel para tu boda">
    @error('title') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div>
    <label class="form-label">Subtítulo</label>
    <input type="text" name="subtitle" value="{{ $values['subtitle'] }}" maxlength="300"
           class="form-input" placeholder="Una línea breve que acompañe al título">
    @error('subtitle') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div>
    <label class="form-label">Contenido</label>
    <textarea name="body" rows="12" class="form-textarea"
              placeholder="Escribe el cuerpo del post. Acepta HTML básico.">{{ $values['body'] }}</textarea>
    <p class="form-help">Acepta HTML básico (p, h2, ul, a, img). Se renderiza tal cual en el sitio público.</p>
    @error('body') <p class="form-error">{{ $message }}</p> @enderror
</div>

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

<details class="form-card-section" @if($hasSeoOld || $errors->hasAny(['meta_title', 'meta_description'])) open @endif>
    <summary class="cursor-pointer list-none flex items-center gap-2 text-sm font-medium text-slate-700">
        <svg class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
        Avanzado / SEO
    </summary>

    <div class="mt-4 space-y-4">
        <div>
            <label class="form-label">Meta título</label>
            <input type="text" name="meta_title" value="{{ $values['meta_title'] }}" maxlength="200"
                   class="form-input">
            <p class="form-help">Título que aparece en buscadores. Si lo dejas vacío, usa el título del post.</p>
            @error('meta_title') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="form-label">Meta descripción</label>
            <textarea name="meta_description" rows="3" maxlength="500" class="form-textarea">{{ $values['meta_description'] }}</textarea>
            <p class="form-help">120-160 caracteres recomendados.</p>
            @error('meta_description') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>
</details>
