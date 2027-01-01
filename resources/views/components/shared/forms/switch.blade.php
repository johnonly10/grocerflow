@props(['name', 'label', 'checked' => false])

<div class="form-check form-switch mb-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input id="{{ $name }}" name="{{ $name }}" type="checkbox" role="switch" value="1" class="form-check-input" @checked(old($name, $checked))>
    <label for="{{ $name }}" class="form-check-label">{{ $label }}</label>
</div>
