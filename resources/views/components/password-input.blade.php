@props(['id', 'label', 'autocomplete' => 'new-password'])
<div class="password-entry">
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="password-control">
        <input id="{{ $id }}" type="password" name="{{ $id }}" autocomplete="{{ $autocomplete }}" required @if($id !== 'current_password') minlength="8" maxlength="255" @endif>
    </div>
</div>
