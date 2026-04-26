@extends('admin.layouts.app')

@section('title', 'Subir archivo')

@php
    use App\Services\Media\MediaConstraints;
@endphp

@section('breadcrumb')
    <nav class="flex items-center gap-2 text-sm">
        <a href="{{ route('admin.media.index') }}"
           class="text-slate-400 hover:text-slate-700 transition-colors">Media</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-700 font-medium">Subir archivo</span>
    </nav>
@endsection

@section('content')
<div class="max-w-xl space-y-6">

    <div>
        <h1 class="text-xl font-semibold text-slate-900">Subir archivo</h1>
        <p class="text-sm text-slate-500 mt-1">
            <span class="font-mono font-medium">{{ $usage['count'] }} / {{ $usage['cap'] }}</span>
            archivos en tu librería · quedan <strong>{{ $usage['remaining'] }}</strong> slots
        </p>
    </div>

    @if($usage['reached'])
        <div class="bg-red-50 border border-red-200 text-red-900 text-sm px-4 py-3 rounded-lg flex items-start gap-3">
            <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <div>
                <strong>Tu librería llegó al máximo de {{ $usage['cap'] }} archivos.</strong>
                Para subir uno nuevo, primero
                <a href="{{ route('admin.media.index') }}" class="underline font-medium">elimina algún archivo</a>
                desde el listado.
            </div>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 {{ $usage['reached'] ? 'opacity-60 pointer-events-none' : '' }}">
        <form method="POST"
              action="{{ route('admin.media.store') }}"
              enctype="multipart/form-data"
              id="upload-form">
            @csrf

            <div class="space-y-5">

                {{-- Drop zone --}}
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">
                        Archivo
                        <span class="text-red-500 ml-0.5">*</span>
                    </label>

                    <label for="file"
                           class="flex flex-col items-center justify-center w-full h-48 rounded-xl
                                  border-2 border-dashed cursor-pointer transition-colors
                                  {{ $errors->has('file')
                                      ? 'border-red-400 bg-red-50'
                                      : 'border-slate-300 bg-slate-50 hover:border-indigo-400 hover:bg-indigo-50' }}"
                           id="drop-label">

                        {{-- Placeholder (hidden when preview shows) --}}
                        <div id="drop-placeholder" class="flex flex-col items-center gap-2 text-center px-4">
                            <svg class="w-10 h-10 text-slate-400" fill="none" stroke="currentColor"
                                 stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                            </svg>
                            <span class="text-sm text-slate-500">
                                Arrastra un archivo aquí o
                                <span class="text-indigo-600 font-medium">haz clic para seleccionar</span>
                            </span>
                            <span class="text-xs text-slate-400 text-center px-4">
                                Imágenes (JPG, PNG, WebP, GIF, AVIF) — máx. {{ MediaConstraints::MAX_IMAGE_SIZE_KB / 1024 }} MB
                                <br>
                                Videos (MP4, WebM, MOV) — máx. {{ MediaConstraints::MAX_VIDEO_SIZE_KB / 1024 }} MB
                            </span>
                        </div>

                        {{-- Preview (shown after file selected) --}}
                        <div id="drop-preview" class="hidden w-full h-full relative">
                            <img id="preview-img"
                                 src=""
                                 alt="Preview"
                                 class="w-full h-full object-contain rounded-xl">
                            <div id="preview-name"
                                 class="absolute bottom-2 left-0 right-0 text-center text-xs
                                        text-slate-700 bg-white/90 py-1 mx-2 rounded shadow-sm"></div>
                        </div>

                        <input id="file"
                               type="file"
                               name="file"
                               required
                               accept="{{ MediaConstraints::acceptAttribute() }}"
                               class="sr-only">
                    </label>

                    @error('file')
                        <p class="mt-1.5 text-xs text-red-600 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                      d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                      clip-rule="evenodd"/>
                            </svg>
                            {{ $message }}
                        </p>
                    @enderror

                    {{-- Aviso JS de tamaño antes del submit --}}
                    <p id="size-warning" class="hidden mt-1.5 text-xs text-red-600 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <span id="size-warning-text"></span>
                    </p>
                </div>

                {{-- Texto alternativo --}}
                <div>
                    <label for="alt_text"
                           class="block text-sm font-medium text-slate-700 mb-1.5">
                        Texto alternativo
                        <span class="text-slate-400 font-normal">(opcional)</span>
                    </label>
                    <input id="alt_text"
                           type="text"
                           name="alt_text"
                           value="{{ old('alt_text') }}"
                           placeholder="Describe la imagen para accesibilidad y SEO"
                           maxlength="255"
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                                  text-slate-900 shadow-sm placeholder-slate-400 focus:outline-none
                                  focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    @error('alt_text')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="mt-6 flex items-center justify-between pt-5 border-t border-slate-100">
                <a href="{{ route('admin.media.index') }}"
                   class="text-sm text-slate-500 hover:text-slate-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit"
                        id="submit-btn"
                        @disabled($usage['reached'])
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5
                               text-sm font-medium text-white shadow-sm hover:bg-indigo-700
                               transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                    </svg>
                    Subir archivo
                </button>
            </div>
        </form>
    </div>

</div>

<script>
(function () {
    const MAX_IMAGE_BYTES = {{ MediaConstraints::MAX_IMAGE_SIZE_KB * 1024 }};
    const MAX_VIDEO_BYTES = {{ MediaConstraints::MAX_VIDEO_SIZE_KB * 1024 }};

    const input          = document.getElementById('file');
    const submitBtn      = document.getElementById('submit-btn');
    const label          = document.getElementById('drop-label');
    const placeholder    = document.getElementById('drop-placeholder');
    const preview        = document.getElementById('drop-preview');
    const previewImg     = document.getElementById('preview-img');
    const previewName    = document.getElementById('preview-name');
    const sizeWarning    = document.getElementById('size-warning');
    const sizeWarningTxt = document.getElementById('size-warning-text');

    if (!input) return;

    input.addEventListener('change', function () {
        const file = this.files[0];
        sizeWarning.classList.add('hidden');
        submitBtn.disabled = false;

        if (!file) return;

        previewName.textContent = file.name;

        // Validación cliente del tamaño según tipo (UX). El server re-valida.
        const isVideo = file.type.startsWith('video/');
        const maxBytes = isVideo ? MAX_VIDEO_BYTES : MAX_IMAGE_BYTES;
        if (file.size > maxBytes) {
            const maxMb = Math.round(maxBytes / 1024 / 1024);
            const type = isVideo ? 'videos' : 'imágenes';
            sizeWarningTxt.textContent =
                `El archivo (${(file.size / 1024 / 1024).toFixed(1)} MB) supera el límite de ${maxMb} MB para ${type}.`;
            sizeWarning.classList.remove('hidden');
            submitBtn.disabled = true;
            return;
        }

        // Preview
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function (e) {
                previewImg.src = e.target.result;
                previewImg.style.display = 'block';
                placeholder.classList.add('hidden');
                preview.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        } else {
            placeholder.classList.add('hidden');
            preview.classList.remove('hidden');
            previewImg.style.display = 'none';
        }
    });

    ['dragenter', 'dragover'].forEach(function (ev) {
        label.addEventListener(ev, function (e) {
            e.preventDefault();
            label.classList.add('border-indigo-500', 'bg-indigo-50');
        });
    });

    ['dragleave', 'drop'].forEach(function (ev) {
        label.addEventListener(ev, function (e) {
            e.preventDefault();
            label.classList.remove('border-indigo-500', 'bg-indigo-50');
        });
    });

    label.addEventListener('drop', function (e) {
        const dt = e.dataTransfer;
        if (dt && dt.files.length) {
            input.files = dt.files;
            input.dispatchEvent(new Event('change'));
        }
    });
})();
</script>
@endsection
