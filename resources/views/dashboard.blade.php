@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        @if($pageTitle)
            <div class="col-md-12">
                <h1 class="mb-3">{{ $pageTitle }}</h1>
            </div>
        @endif
        <div class="col-md-12">
            <livewire:chart class="mb-5" :chartData="$chartData" />
        </div>
        <div id="transactionModal" class="modal fade">whh</div>
        <div class="col-md-12">
            <div class="mb-3">
                <div class="row mb-3">
                    <div class="col-md-9 text-end">Summa inkomster:</div>
                    <div class="col-md-3 text-end">
                        <div class="h4 mb-0">
                            <strong>{{ $stats['incomes']['total'] }}</strong>
                        </div>
                        <small>{{ $stats['incomes']['count'] }} transaktioner, medel: {{ $stats['incomes']['avg'] }}</small>
                    </div>
                    {{-- <div class="col-md-2">
                        </div> --}}
                </div>
                <div class="row">
                    <div class="col-md-9 text-end">Summa utgifter:</div>
                    <div class="col-md-3 text-end">
                        <div class="h4 mb-0">
                            <strong>{{ $stats['expenses']['total'] }}</strong>
                        </div>
                        <small>{{ $stats['expenses']['count'] }} transaktioner, mede:l {{ $stats['expenses']['avg'] }}</small>
                    </div>
                    {{-- <div class="col-md-2">
                        </div> --}}
                </div>
            </div>
            @include('shared.search')
            @include('shared.common-transaction-filters')

            {!! $pagination !!}
            <livewire:table class="mb-5" :data="$table" />
            {!! $pagination !!}
        </div>
    </div>
</div>
@endsection
