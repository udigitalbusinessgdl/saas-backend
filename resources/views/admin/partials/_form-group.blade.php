{{--
    Uso:
    @include('admin.partials._form-group', [
        'name'     => 'name',
        'label'    => 'Nombre',
        'type'     => 'text',     // opcional, defecto 'text'
        'value'    => old('name', $model->name ?? ''),
        'required' => true,       // opcional
        'help'     => 'Texto de ayuda', // opcional
    ])
--}}
@php $type    = $type    ?? 'text'; @endphp
@php $required = $required ?? false; @endphp

<div>
    <label for="{{ $name }}"
           class="block text-sm font-medium text-slate-700 mb-1.5">
        {{ $label }}
        @if($required)
            <span class="text-red-500 ml-0.5">*</span>
        @endif
    </label>

    @if($type === 'textarea')
        <textarea id="{{ $name }}"
                  name="{{ $name }}"
                  rows="{{ $rows ?? 4 }}"
                  {{ $required ? 'required' : '' }}
                  class="block w-full rounded-lg border px-3 py-2 text-sm text-slate-900
                         placeholder-slate-400 shadow-sm transition
                         {{ $errors->has($name)
                             ? 'border-red-400 focus:ring-red-400 focus:border-red-400'
                             : 'border-slate-300 focus:ring-indigo-500 focus:border-indigo-500' }}
                         focus:outline-none focus:ring-2">{{ $value ?? '' }}</textarea>
    @else
        <input id="{{ $name }}"
               type="{{ $type }}"
               name="{{ $name }}"
               value="{{ $value ?? '' }}"
               {{ $required ? 'required' : '' }}
               @isset($placeholder) placeholder="{{ $placeholder }}" @endisset
               class="block w-full rounded-lg border px-3 py-2 text-sm text-slate-900
                      placeholder-slate-400 shadow-sm transition
                      {{ $errors->has($name)
                          ? 'border-red-400 focus:ring-red-400 focus:border-red-400'
                          : 'border-slate-300 focus:ring-indigo-500 focus:border-indigo-500' }}
                      focus:outline-none focus:ring-2">
    @endif

    @error($name)
        <p class="mt-1.5 text-xs text-red-600 flex items-center gap-1">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            {{ $message }}
        </p>
    @enderror

    @isset($help)
        <p class="mt-1 text-xs text-slate-500">{{ $help }}</p>
    @endisset
</div>
