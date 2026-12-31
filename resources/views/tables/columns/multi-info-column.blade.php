<div {{ $getExtraAttributeBag()->class(['fi-ta-text fi-ta-text-has-descriptions', 'fi-wrapped' => $canWrap()]) }}>
    @foreach ($getRows() as $row)
        <div @class([
            'fi-ta-text-item fi-size-sm',
            'fi-ta-text-description' => $row['description'],
            'fi-font-' . $row['weight'] => $row['weight'] !== null,
        ])>
            @if ($row['url'])
                @php($newTab = $shouldOpenUrlInNewTab())
                <x-filament::link
                    :href="$row['url']"
                    :icon="$row['icon']"
                    :weight="$row['weight']"
                    color="primary"
                    size="sm"
                    :target="$newTab ? '_blank' : null"
                    :rel="$newTab ? 'noopener noreferrer' : null"
                >
                    {{ $row['text'] }}
                </x-filament::link>
            @else
                @if ($row['icon'])
                    {{ \Filament\Support\generate_icon_html($row['icon']) }}
                @endif
                {{ $row['text'] }}
            @endif
        </div>
    @endforeach
</div>
