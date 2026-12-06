{{-- Mensaje de confirmación tras guardar. --}}
@if (session('status'))
    <p class="mb-6 rounded-lg bg-ok/10 p-3 text-sm text-ok" role="status">{{ session('status') }}</p>
@endif
