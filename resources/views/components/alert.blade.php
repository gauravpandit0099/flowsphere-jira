@if(session('success'))
    <div class="fs-alert fs-alert-success" role="status">
        <span>✓ {{ session('success') }}</span>
    </div>
@endif

@if(session('status'))
    <div class="fs-alert fs-alert-info" role="status">
        <span>{{ session('status') }}</span>
    </div>
@endif

@if($errors->any())
    <div class="fs-alert fs-alert-error" role="alert">
        <span>{{ $errors->first() }}</span>
    </div>
@endif
