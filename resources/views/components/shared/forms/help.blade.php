@props(['name', 'hint' => null])

@if ($errors->has($name))
    <div id="{{ $name }}-help" class="invalid-feedback">{{ $errors->first($name) }}</div>
@elseif ($hint)
    <div id="{{ $name }}-help" class="form-text">{{ $hint }}</div>
@endif
