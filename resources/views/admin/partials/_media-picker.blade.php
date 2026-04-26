{{--
    Picker de un sólo MediaAsset (radio).

    Uso:
    @include('admin.partials._media-picker', [
        'name'     => 'featured_media_id',
        'label'    => 'Imagen destacada',
        'current'  => $post->featured_media_id,
        'help'     => 'Opcional',
    ])

    Lista hasta 60 imágenes activas del tenant. Para librerías más grandes,
    en sprint posterior se puede reemplazar por un buscador.
--}}
@php
    $current = $current ?? null;
    $help    = $help ?? null;
    $images  = \App\Models\MediaAsset::query()
        ->whereNull('deleted_at')
        ->where('mime_type', 'like', 'image/%')
        ->orderByDesc('created_at')
        ->limit(60)
        ->get();
@endphp

<div>
    <label class="form-label">{{ $label }}</label>

    @if($help)
        <p class="form-help mb-2">{{ $help }}</p>
    @endif

    @if($images->isEmpty())
        <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 text-sm text-slate-500">
            No hay imágenes en la librería.
            <a href="{{ route('admin.media.create') }}" class="text-indigo-600 underline">Subir una</a>.
        </div>
    @else
        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2 max-h-72 overflow-y-auto p-2 border border-slate-200 rounded-lg bg-slate-50">
            <label class="aspect-square flex items-center justify-center rounded-md border-2 cursor-pointer transition-colors text-xs text-slate-500 text-center
                          {{ $current === null ? 'border-indigo-500 bg-white' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                <input type="radio" name="{{ $name }}" value="" class="sr-only"
                       {{ $current === null ? 'checked' : '' }}>
                Sin imagen
            </label>

            @foreach($images as $image)
                @php $selected = (int) $current === $image->id; @endphp
                <label class="relative aspect-square rounded-md overflow-hidden border-2 cursor-pointer transition-colors
                              {{ $selected ? 'border-indigo-500' : 'border-slate-200 hover:border-slate-300' }}"
                       title="{{ $image->filename }}">
                    <input type="radio" name="{{ $name }}" value="{{ $image->id }}" class="sr-only"
                           {{ $selected ? 'checked' : '' }}>
                    <img src="{{ $image->publicUrl() }}"
                         alt="{{ $image->alt_text ?? $image->filename }}"
                         class="w-full h-full object-cover" loading="lazy">
                    @if($selected)
                        <div class="absolute top-1 right-1 w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center shadow">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                    @endif
                </label>
            @endforeach
        </div>
    @endif

    @error($name) <p class="form-error">{{ $message }}</p> @enderror
</div>
