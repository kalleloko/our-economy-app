@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        @if ($inputFileTable)
            <script>
                window.uploadTransactionFormData = @json($jsFormData);
            </script>
            <div class="col-md-12">
                <h2>Transaktioner i filen</h2>
                <p>
                    Hittade {{ count($inputFileTable['rows']) }} rader. Välj vilka kolumner som ska sparas.
                </p>
            </div>
            <form data-form="upload-transactions" class="row mb-5" action="{{ route('handle-upload-form') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <input type="hidden" name="form_step" value="store_transactions" />
                {{-- <input type="hidden" name="input_file_data" value="@json($inputFileTable))" /> --}}
                <input type="hidden" name="input_file_data" value="@php
                    echo htmlspecialchars(json_encode($inputFileTable));
                @endphp" />
                <div class="col-md-12 mb-5">
                    <livewire:table :data="$inputFileTable" :end-at="10"/>
                </div>
                <div data-content="status"></div>
                <div class="col-md-6 mb-3">
                    <div class="container">
                        <h5 class="row">Välj Konto</h5>
                        <h6 class="row">Mina konton</h6>
                        @foreach ($accounts['own'] as $account)
                            @include('partials.account-radio-input', [
                                'id' => $account['id'],
                                'name' => $account['name'],
                                'subTitle' => $account['bank'],
                                'includeDefaultSelector' => true,
                                'isSelected' => $account->isUsersDefaultAccount()
                            ])
                        @endforeach
                        @include('partials.account-radio-input', [
                            'id' => 0,
                            'name' => 'Skapa nytt konto...',
                            'subTitle' => 'Åt ' . auth()->user()->name,
                            'showNewAccountInputs' => true,
                            'includeDefaultSelector' => true
                        ])
                        <div id="new-account-inputs" class="row new-account-inputs collapse">
                            <div class="form-floating mb-3 gx-1">
                                <input id="new_account_name" type="text" name="new_account_name" class="form-control @error('new_account_name') is-invalid @enderror" />
                                <label for="new_account_name" class="px-3">Kontonamn (nr)</label>
                            </div>
                            <div class="form-floating mb-3 gx-1">
                                <input id="new_account_bank" type="text" name="new_account_bank" class="form-control @error('new_account_bank') is-invalid @enderror" />
                                <label for="new_account_bank" class="px-3">Bankens namn</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <h6 class="row mt-3">Andras konton</h6>
                    @foreach ($accounts['shared'] as $account)
                        @include('partials.account-radio-input', [
                            'id' => $account['id'],
                            'name' => $account['name'],
                            'subTitle' => $account['owner']['name'] . ', ' . $account['bank']
                        ])
                    @endforeach
                </div>

                <div class="col">
                    <input type="submit" class="btn btn-success" value="Spara transaktioner" />
                </div>
            </form>
        @endif
        <div class="col-md-12">
            <form class="row" action="{{ route('handle-upload-form') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="form_step" value="check_file" />
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="file" name="user_file" class="form-control pt-3 @error('user_file') is-invalid @enderror" />
                    </div>
                </div>
                <div class="col">
                    <button class="btn btn-success mt-2">@if ($inputFileTable['rows'] ?? []) Eller ladda upp annan fil @else Ladda upp fil @endif</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
