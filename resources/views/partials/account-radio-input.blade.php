@php
$showSelector = ($showNewAccountInputs ?? false) ? '.new-account-inputs:not(.show)' : '.new-account-inputs.show';
@endphp
<div class="row">
    <div class="form-check col-6">
        <input
            class="form-check-input @error('selected_account') is-invalid @enderror"
            type="radio"
            name="selected_account"
            id="account-{{ $id }}"
            data-bs-toggle="collapse"
            data-bs-target="{{ $showSelector }}"
            value="{{ $id }}"
            {{ ($isSelected ?? false) ? 'checked' : '' }}>
        {{-- wire:model="selected_account"> --}}
        <label class="form-check-label mb-2" for="account-{{ $id }}">
            {{ $name }}
            <br/><small>({{ $subTitle }})</small>
        </label>
    </div>
    @if( $includeDefaultSelector ?? false )
        <div class="form-check col-6">
            <input
                class="form-check-input @error('default_account') is-invalid @enderror"
                type="radio"
                name="default_account"
                id="default-account-{{ $id }}"
                value="{{ $id }}"
                {{ ($isSelected ?? false) ? 'checked' : '' }}>
            {{-- wire:model="default_account"> --}}
            <label class="form-check-label mb-2" for="default-account-{{ $id }}">
                <small>Använd som standardkonto</small>
            </label>
        </div>
    @endif
</div>
