@if (session('status'))
    <div class="form-status admin-feedback" role="status"><x-icon name="circle-check" /> {{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="form-errors admin-feedback" role="alert">
        <strong>Please review the following.</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
