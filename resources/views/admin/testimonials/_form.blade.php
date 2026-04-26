@props([
    'testimonial' => null,
])

@php
    $values = [
        'customer_name'   => old('customer_name',   $testimonial?->customer_name),
        'customer_title'  => old('customer_title',  $testimonial?->customer_title),
        'rating'          => old('rating',          $testimonial?->rating ?? 5),
        'body'            => old('body',            $testimonial?->esTranslation?->body),
        'sort_order'      => old('sort_order',      $testimonial?->sort_order ?? 0),
        'avatar_media_id' => old('avatar_media_id', $testimonial?->avatar_media_id),
    ];
@endphp

<div>
    <label class="form-label">
        Nombre del cliente <span class="required-mark">*</span>
    </label>
    <input type="text" name="customer_name" value="{{ $values['customer_name'] }}" required maxlength="200"
           class="form-input" placeholder="Ej. María González">
    @error('customer_name') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div>
    <label class="form-label">Título / contexto</label>
    <input type="text" name="customer_title" value="{{ $values['customer_title'] }}" maxlength="200"
           class="form-input" placeholder="Ej. Novia feliz 2025">
    <p class="form-help">Opcional. Aparece debajo del nombre, contexto del testimonio.</p>
    @error('customer_title') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div>
    <label class="form-label">
        Calificación
    </label>
    <select name="rating" class="form-select">
        @for($i = 5; $i >= 1; $i--)
            <option value="{{ $i }}" @selected((int) $values['rating'] === $i)>
                {{ str_repeat('★', $i) . str_repeat('☆', 5 - $i) }} ({{ $i }}/5)
            </option>
        @endfor
    </select>
    <p class="form-help">Opcional. Por defecto 5 estrellas.</p>
    @error('rating') <p class="form-error">{{ $message }}</p> @enderror
</div>

<div>
    <label class="form-label">
        Testimonio <span class="required-mark">*</span>
    </label>
    <textarea name="body" rows="5" required maxlength="2000" class="form-textarea"
              placeholder="Las palabras del cliente sobre tu producto o servicio.">{{ $values['body'] }}</textarea>
    @error('body') <p class="form-error">{{ $message }}</p> @enderror
</div>

@include('admin.partials._media-picker', [
    'name'    => 'avatar_media_id',
    'label'   => 'Foto del cliente',
    'current' => $values['avatar_media_id'],
    'help'    => 'Opcional. Aparece junto al testimonio.',
])

<div>
    <label class="form-label">Orden</label>
    <input type="number" name="sort_order" value="{{ $values['sort_order'] }}" min="0"
           class="form-input">
    <p class="form-help">Menor número = aparece primero.</p>
    @error('sort_order') <p class="form-error">{{ $message }}</p> @enderror
</div>
