@if (session('success'))
    <div class="alert alert-success mb-4" role="status">
        <i class="fa-solid fa-circle-check alert-icon" aria-hidden="true"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-error mb-4" role="alert">
        <i class="fa-solid fa-circle-exclamation alert-icon" aria-hidden="true"></i>
        <div>{{ session('error') }}</div>
    </div>
@endif

@if ($errors->any() && ! isset($suppressDefaultErrors))
    <div class="alert alert-error mb-4" role="alert">
        <i class="fa-solid fa-triangle-exclamation alert-icon" aria-hidden="true"></i>
        <div>
            <strong>Periksa kembali isianmu:</strong>
            <ul class="mt-2" style="padding-inline-start:18px;list-style:disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
