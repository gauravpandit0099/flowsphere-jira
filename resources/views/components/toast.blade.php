{{-- centered floating toast container --}}
@if(session('success') || session('status') || session('error'))
    <div class="fs-toast-wrap" role="status" aria-live="polite">
        @if(session('success'))
            <div class="fs-toast fs-toast-success" data-toast>
                <span class="fs-toast-dot">✓</span>
                <span>{{ session('success') }}</span>
                <button type="button" class="fs-toast-close" data-toast-close aria-label="Close">×</button>
            </div>
        @endif

        @if(session('status'))
            <div class="fs-toast fs-toast-info" data-toast>
                <span class="fs-toast-dot">ℹ</span>
                <span>{{ session('status') }}</span>
                <button type="button" class="fs-toast-close" data-toast-close aria-label="Close">×</button>
            </div>
        @endif

        @if(session('error'))
            <div class="fs-toast fs-toast-error" data-toast>
                <span class="fs-toast-dot">!</span>
                <span>{{ session('error') }}</span>
                <button type="button" class="fs-toast-close" data-toast-close aria-label="Close">×</button>
            </div>
        @endif
    </div>
@endif
