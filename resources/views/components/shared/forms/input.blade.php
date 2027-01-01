@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($hint || $errors->has($name)) aria-describedby="{{ $name }}-help" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
    <x-shared.forms.help :$name :$hint />
</div>
