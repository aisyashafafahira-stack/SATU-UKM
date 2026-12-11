<div class="toast-area">
    @if (session('success'))
        <div class="alert alert-success" role="alert">
            <span>{{ session('success') }}</span>
            <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">
            <span>{{ session('error') }}</span>
            <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Terdapat kesalahan pada isian:</strong>
                <ul class="alert-list">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="alert-close" data-dismiss="alert" aria-label="Tutup">&times;</button>
        </div>
    @endif
</div>
