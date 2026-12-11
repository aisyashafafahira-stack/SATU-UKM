<div class="stat-grid">
    @foreach ($stats as $item)
        <div class="stat-card">
            <span class="stat-label">{{ $item['label'] }}</span>
            <strong class="stat-value">{{ $item['value'] }}</strong>
        </div>
    @endforeach
</div>
