<div class="gf-toasts">
    @foreach (['success' => 'check-circle', 'error' => 'exclamation-triangle'] as $type => $icon)
        @if (session($type))
            <div class="toast" data-flash role="{{ $type === 'error' ? 'alert' : 'status' }}" aria-atomic="true" data-bs-delay="{{ $type === 'error' ? 10000 : 5000 }}">
                <div class="toast-body d-flex align-items-start gap-2">
                    <i class="bi bi-{{ $icon }}-fill {{ $type === 'error' ? 'text-danger' : 'text-success' }}" aria-hidden="true"></i>
                    <span class="flex-grow-1">{{ session($type) }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        @endif
    @endforeach
</div>
