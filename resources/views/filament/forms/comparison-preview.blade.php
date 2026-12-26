{{-- Under App\Filament\Forms\ComparisonEditor: what is wrong with the pasted table, else the table as visitors read it. --}}
@if ($problems)
    <ul class="list-disc ps-5 text-danger-600 dark:text-danger-400" data-comparison-problems>
        @foreach ($problems as $problem)
            <li>{{ $problem }}</li>
        @endforeach
    </ul>
@elseif ($table)
    <p class="mb-2">Khách sẽ thấy như sau. Giá tự lấy từ Bảng giá; gói để trống mọi dòng thì không vào bảng.</p>
    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
        <table class="w-full text-sm text-gray-950 dark:text-white" data-comparison-preview>
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr>
                    <th class="px-3 py-2"></th>
                    @foreach ($table['plans'] as $plan)<th class="px-3 py-2 text-center font-semibold">{{ $plan->name }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                <tr class="border-t border-gray-200 dark:border-white/10">
                    <th class="px-3 py-2 text-start font-medium">Giá</th>
                    @foreach ($table['plans'] as $plan)<td class="px-3 py-2 text-center">{{ $plan->priceText() }}</td>@endforeach
                </tr>
                @foreach ($table['rows'] as $row)
                    <tr class="border-t border-gray-200 dark:border-white/10">
                        <th class="px-3 py-2 text-start font-medium">{{ $row['label'] }}</th>
                        @foreach ($row['cells'] as $cell)<td class="px-3 py-2 text-center">{{ $cell === true ? '✓' : ($cell ?? '—') }}</td>@endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <p>Dán nguyên bảng AI trả về, hoặc bảng chép từ Excel, Google Sheets. Cột đầu là điều so sánh, mỗi cột sau là một gói. Để trống thì trang giá không có bảng so sánh.</p>
@endif
