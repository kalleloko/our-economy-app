<div class="relative overflow-x-auto shadow-sm rounded {{ $class }}">
    <table {!! $main_attributes !!}>
        <thead class="text-xs text-gray-700 uppercase bg-gray-50">
        <tr>
            @foreach($columns as $key => $column)
            <th class="column-{{ $key }}">
                <div class="py-2 px-3 flex">
                    {!! $column !!}
                </div>
            </th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach(array_slice($data, $start_at, $end_at) as $row)
            <tr {!! $row['attributes'] ?? '' !!}>
                @foreach($columns as $key => $column)
                    <td class="column-{{ $key }}">
                        <div class="py-2 px-3 flex">
                            {!! $row['columns'][$key] ?? '' !!}
                        </div>
                    </td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

