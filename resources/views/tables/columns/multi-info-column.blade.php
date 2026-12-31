<div {{ $getExtraAttributeBag()->class(['fi-ta-text fi-ta-text-has-descriptions', 'fi-wrapped' => $canWrap()]) }}>
    @foreach ($getRows() as $row)
        <div @class([
            'fi-ta-text-item fi-size-sm',
            'fi-ta-text-description' => $row['description'],
            'fi-font-' . $row['weight'] => $row['weight'] !== null,
        ])>
            @if ($row['icon'])
                {{ \Filament\Support\generate_icon_html($row['icon']) }}
            @endif
            @if ($row['url'])
                <a class="fi-link" href="{{ $row['url'] }}" @if ($shouldOpenUrlInNewTab()) target="_blank" rel="noopener noreferrer" @endif>
                    {{ $row['text'] }}
                </a>
            @else
                {{ $row['text'] }}
            @endif
        </div>
    @endforeach
</div>
