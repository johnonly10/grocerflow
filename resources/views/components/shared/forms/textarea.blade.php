@props(['name', 'label', 'value' => null, 'hint' => null])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <textarea id="{{ $name }}" name="{{ $name }}"
        @if ($hint || $errors->has($name)) aria-describedby="{{ $name }}-help" @endif
        {{ $attributes->merge(['rows' => 4])->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    <x-shared.forms.help :$name :$hint />
</div>
