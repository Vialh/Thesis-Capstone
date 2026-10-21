@props(['id', 'label', 'autocomplete' => 'new-password'])
<div class="password-entry">
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="password-control">
        <input id="{{ $id }}" type="password" name="{{ $id }}" autocomplete="{{ $autocomplete }}" required @if($id !== 'current_password') minlength="8" maxlength="255" @endif>
        <button type="button" data-toggle-password="{{ $id }}" aria-controls="{{ $id }}" aria-pressed="false" aria-label="Show {{ strtolower($label) }}">Show</button>
    </div>
</div>
