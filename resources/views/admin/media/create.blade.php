@extends('admin.layouts.app')

@section('title', 'Subir archivo')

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

    <h1 class="text-xl font-semibold text-slate-900">Subir archivo</h1>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form method="POST"
              action="{{ route('admin.media.store') }}"
              enctype="multipart/form-data"
              novalidate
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
                                Arrastra una imagen aquí o
                                <span class="text-indigo-600 font-medium">haz clic para seleccionar</span>
                            </span>
                            <span class="text-xs text-slate-400">JPG, PNG, WebP, GIF — máx. 10 MB</span>
                        </div>

                        {{-- Preview (shown after file selected) --}}
                        <div id="drop-preview" class="hidden w-full h-full relative">
                            <img id="preview-img"
                                 src=""
                                 alt="Preview"
                                 class="w-full h-full object-contain rounded-xl">
                            <div id="preview-name"
                                 class="absolute bottom-2 left-0 right-0 text-center text-xs
                                        text-slate-600 bg-white/80 py-0.5 mx-2 rounded"></div>
                        </div>

                        <input id="file"
                               type="file"
                               name="file"
                               accept="image/jpeg,image/png,image/webp,image/gif"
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
    const input       = document.getElementById('file');
    const label       = document.getElementById('drop-label');
    const placeholder = document.getElementById('drop-placeholder');
    const preview     = document.getElementById('drop-preview');
    const previewImg  = document.getElementById('preview-img');
    const previewName = document.getElementById('preview-name');

    input.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;

        previewName.textContent = file.name;

        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function (e) {
                previewImg.src = e.target.result;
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

    // Drag-over highlight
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
