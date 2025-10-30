@php($id = $debtorType . '-' . $debtorId)

<div class="form-check ps-0">
    <input
        class="form-check-input eko-badge-checkbox"
        type="checkbox"
        name="debtors[{{ $id }}]"
        id="{{ $id }}"
        value="{{ $id }}"
        {{ $isChecked ? 'checked' : '' }}
        data-bs-toggle="collapse"
        data-bs-target="#collapse-{{ $id }}"
        aria-expanded="{{ $isChecked ? 'true' : 'false'}}"
        aria-controls="collapse-{{ $id }}" />
    <label class="badge bg-{{ $debtorType === 'user' ? 'warning' : 'danger' }} rounded-pill px-3 mb-1" for="{{ $id }}">
        <h6 class="mb-0">{!! $label !!}</h6>
        {!! $afterLabel ?? '' !!}
    </label>
    <div class="gx-1 mb-4 {{ $isChecked ? 'show' : 'collapse'}}" id="collapse-{{ $id }}">
        <div class="input-group input-group-sm">
            <input
                id="share-{{ $id }}"
                type="number"
                step="0.01"
                min="{{ $transaction->amount < 0 ? $transaction->amount : 0 }}"
                max="{{ $transaction->amount < 0 ? 0 : $transaction->amount }}"
                name="amount[{{ $id }}]"
                value="{{ old('amount')[$id] ?? $amount }}"
                class="form-control form-control-sm"
                placeholder="Del av beloppet ({{ $transaction->amount }})" />
                <span class="input-group-text">kr</span>
        </div>
        <label for="share-{{ $id }}" class="col-form-label-sm">Del av beloppet ({{ $transaction->amount }})</label>
    </div>
</div>
