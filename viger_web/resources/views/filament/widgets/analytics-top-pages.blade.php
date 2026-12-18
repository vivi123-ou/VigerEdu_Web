<x-filament-widgets::widget>
    <x-filament::section heading="Trang được xem nhiều nhất">
        <x-slot name="afterHeader">
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="period">
                    @foreach ($periods as $days => $label)
                        <option value="{{ $days }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </x-slot>

        @if (empty($pages))
            <p class="text-sm text-gray-500">Chưa có số liệu trong khoảng thời gian này.</p>
        @else
            <div style="overflow-x:auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="py-2 pe-3 font-medium">Trang</th>
                            <th class="py-2 px-3 font-medium text-right">Lượt xem</th>
                            <th class="py-2 ps-3 font-medium text-right">Người dùng</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pages as $page)
                            <tr class="border-t border-gray-100 dark:border-white/10">
                                <td class="py-2 pe-3">
                                    <a href="{{ url($page['path']) }}" target="_blank" rel="noopener" class="font-medium hover:underline">{{ \Illuminate\Support\Str::limit($page['title'] ?: $page['path'], 60) }}</a>
                                    <div class="text-xs text-gray-500" style="overflow-wrap:anywhere">{{ $page['path'] }}</div>
                                </td>
                                <td class="py-2 px-3 text-right tabular-nums">{{ number_format($page['views'], 0, ',', '.') }}</td>
                                <td class="py-2 ps-3 text-right tabular-nums">{{ number_format($page['users'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
