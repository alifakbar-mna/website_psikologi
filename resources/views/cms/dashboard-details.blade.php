<p class="text-sm text-slate-500 leading-6">
    {{ $definition }}
</p>

<p class="text-xs text-slate-400 mt-2">
    Sepanjang waktu ·
    {{ number_format($records->total()) }}
    data saat dibuka
</p>

<div class="overflow-x-auto mt-4">
    <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 text-slate-500">
            <tr>
                @foreach($columns as $column)
                    <th class="p-3 font-semibold">
                        {{ $column }}
                    </th>
                @endforeach
            </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $value)
                        <td class="p-3 text-slate-600 align-top break-words">
                            {{ $value }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td
                        colspan="{{ count($columns) }}"
                        class="p-6 text-center text-slate-400"
                    >
                        Belum ada data.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="pagination pt-4">
    {{ $records->links() }}
</div>