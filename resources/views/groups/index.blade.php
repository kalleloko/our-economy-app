@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <livewire:table class="mb-5" :data="$groups" />
    </div>
    <div class="justify-content-center">
        <form class="row" action="{{ route('groups.store') }}" method="POST">
            @csrf
            <h1 class=" mb-3 fw-normal">Skapa ny grupp</h1>
            <div class="form-floating mb-3 col-md-6 gx-1">
                <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control mb-3" placeholder="Gruppnamn" />
                <label for="name">Gruppnamn</label>
            </div>
            <div class="form-floating mb-3 col-md-6">
                @foreach ($users as $user)
                    <div class="container">
                        <div class="row">
                            <div class="form-check col-md-6">
                                <input type="checkbox" class="form-check-input" name="users[]" id="user-{{ $user->id }}" value="{{ $user->id }}" @if (is_array(old('users')) && in_array($user->id, old('users'))) checked @endif>
                                <label class="form-check-label" for="user-{{ $user->id }}">
                                    {{ $user->name }}
                                </label>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input id="share-{{ $user->id }}" type="number" min="1" name="share[{{ $user->id }}]" value="{{ old('share')[$user->id] ?? '1' }}" class="form-control form-control-sm" placeholder="Andel" />
                                    <label for="share-{{ $user->id }}" class="col-form-label-sm">Andel</label>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="form-floating mb-3 col-md-6">
                <button type="submit" class="btn btn-primary">Skapa ny grupp</button>
            </div>
        </form>
    </div>
</div>
@endsection
