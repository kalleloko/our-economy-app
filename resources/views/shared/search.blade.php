<form class="col-6" method="GET" action="{{ route('dashboard') }}">
    @foreach (request()->except(['search', 'page']) as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}" />
    @endforeach

    <div class="input-group mb-3">
        <input type="text" class="form-control" name="search" placeholder="Sök" value="{{ request()->query('search') }}">
        @if (request()->has('search'))
            <div class="input-group-append">
                <a class="btn btn-outline-secondary" href="{{ route('dashboard', request()->except(['search', 'page'])) }}" class="btn btn-secondary">&times; Rensa</a>
            </div>
        @endif
    </div>

</form>
