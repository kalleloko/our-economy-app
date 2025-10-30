<div class="modal" id="modal" tabindex="-1" role="dialog">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="list-unstyled">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="modal-dialog" role="document">
        <form id="modal-form" class="modal-content" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"></h5>
            </div>
            <div class="modal-body"></div>
            <div class="modal-footer"></div>
        </form>
    </div>
</div>
