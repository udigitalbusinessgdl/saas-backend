@props([
    'collaborator' => null,
])

@php
    $values = [
        'full_name'      => old('full_name',      $collaborator?->full_name),
        'role_label'     => old('role_label',     $collaborator?->role_label),
        'bio'            => old('bio',            $collaborator?->esTranslation?->bio),
        'slug'           => old('slug',           $collaborator?->slug),
        'email'          => old('email',          $collaborator?->email),
        'phone'          => old('phone',          $collaborator?->phone),
        'sort_order'     => old('sort_order',     $collaborator?->sort_order ?? 0),
        'photo_media_id' => old('photo_media_id', $collaborator?->photo_media_id),
        'social'         => old('social',         $collaborator?->social ?? []),
    ];
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label class="form-label">
            Nombre completo <span class="required-mark">*</span>
        </label>
        <input type="text" name="full_name" value="{{ $values['full_name'] }}" required maxlength="200"
               class="form-input" placeholder="Ej. María González">
        @error('full_name') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="form-label">
            Rol o cargo <span class="required-mark">*</span>
        </label>
        <input type="text" name="role_label" value="{{ $values['role_label'] }}" required maxlength="120"
               class="form-input" placeholder="Ej. Pastelera principal">
        @error('role_label') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

<div>
    <label class="form-label">Biografía</label>
    <textarea name="bio" rows="4" maxlength="2000" class="form-textarea"
              placeholder="Una breve descripción del colaborador.">{{ $values['bio'] }}</textarea>
    @error('bio') <p class="form-error">{{ $message }}</p> @enderror
</div>

@include('admin.partials._media-picker', [
    'name'    => 'photo_media_id',
    'label'   => 'Foto de perfil',
    'current' => $values['photo_media_id'],
    'help'    => 'Opcional. Aparece junto al nombre en el sitio público.',
])

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label class="form-label">Email</label>
        <input type="email" name="email" value="{{ $values['email'] }}" maxlength="200"
               class="form-input">
        @error('email') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="form-label">Teléfono</label>
        <input type="text" name="phone" value="{{ $values['phone'] }}" maxlength="50"
               class="form-input">
        @error('phone') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

<div class="form-card-section">
    <div>
        <h3 class="form-card-section-title">Redes sociales</h3>
        <p class="form-card-section-subtitle">URLs completas. Todas opcionales.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-3">
        <div>
            <label class="form-label">Facebook</label>
            <input type="url" name="social[facebook]" value="{{ data_get($values['social'], 'facebook') }}"
                   maxlength="255" class="form-input" placeholder="https://facebook.com/...">
            @error('social.facebook') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label">Instagram</label>
            <input type="url" name="social[instagram]" value="{{ data_get($values['social'], 'instagram') }}"
                   maxlength="255" class="form-input" placeholder="https://instagram.com/...">
            @error('social.instagram') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label">LinkedIn</label>
            <input type="url" name="social[linkedin]" value="{{ data_get($values['social'], 'linkedin') }}"
                   maxlength="255" class="form-input" placeholder="https://linkedin.com/in/...">
            @error('social.linkedin') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label">Twitter / X</label>
            <input type="url" name="social[twitter]" value="{{ data_get($values['social'], 'twitter') }}"
                   maxlength="255" class="form-input" placeholder="https://x.com/...">
            @error('social.twitter') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label class="form-label">Slug</label>
        <input type="text" name="slug" value="{{ $values['slug'] }}" maxlength="160"
               pattern="[a-z0-9-]+" class="form-input"
               placeholder="se-genera-automatico-si-lo-dejas-vacio">
        <p class="form-help">Si lo dejas vacío se genera del nombre.</p>
        @error('slug') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="form-label">Orden</label>
        <input type="number" name="sort_order" value="{{ $values['sort_order'] }}" min="0"
               class="form-input">
        <p class="form-help">Menor número = aparece primero.</p>
        @error('sort_order') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>
