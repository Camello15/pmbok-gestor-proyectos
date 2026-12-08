@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false])
@php($id = 'f-'.str_replace(['[', ']'], '-', $name))
@php($describedBy = collect([$hint ? $id.'-hint' : null, $errors->has($name) ? $id.'-error' : null])->filter()->implode(' '))
<div>
    <label for="{{ $id }}" class="form-label">{{ $label }}@if($required) <span aria-hidden="true" class="text-red-700">*</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="4" class="form-input" @if($required) required @endif
            @error($name) aria-invalid="true" @enderror
            @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" class="form-input" @if($required) required @endif
            @error($name) aria-invalid="true" @enderror
            @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes }}>
    @endif
    @if ($hint)
        <p id="{{ $id }}-hint" class="form-hint">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $id }}-error" class="form-error">{{ $message }}</p>
    @enderror
</div>
