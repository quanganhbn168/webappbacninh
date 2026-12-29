{{-- The plans of a service and how they compare. Each plan is at #goi-{id}: "Xem chi tiết" elsewhere leads there. --}}
@if ($service->plans->isNotEmpty())
    <section class="section section--soft" id="bang-gia">
        @php($single = $service->plans->count() === 1)
        <div @class(['container', 'side-by-side offer' => $single])>
            <div @class(['side-by-side__head' => $single])>
                <x-section-head :title="$service->price_heading" lead="Giá tham khảo. Phạm vi công việc, chi phí chính thức và thuế được ghi trong báo giá." />
            </div>
            <x-plans :plans="$service->plans" anchor="#lien-he-dich-vu" />
            @if ($service->quote_url)
                <p class="text-center mt-4 mb-0"><a class="btn btn-outline-dark" href="{{ $service->quote_url }}" download><x-icon name="download" /> Tải báo giá PDF</a></p>
            @endif
        </div>
    </section>

    @if ($comparison = $service->comparisonTable())
        <section class="section" id="so-sanh">
            <div class="container">
                <x-section-head title="So sánh các gói" />
                <div class="table-responsive">
                    <table class="table compare-table" style="--columns: {{ $comparison['plans']->count() }}">
                        <thead>
                            <tr>
                                <th scope="col"><span class="visually-hidden">Nội dung</span></th>
                                @foreach ($comparison['plans'] as $plan)<th scope="col">{{ $plan->name }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row">Giá</th>
                                @foreach ($comparison['plans'] as $plan)<td class="is-price">{{ $plan->priceText() }}</td>@endforeach
                            </tr>
                            @foreach ($comparison['rows'] as $row)
                                <tr>
                                    <th scope="row">{{ $row['label'] }}</th>
                                    @foreach ($row['cells'] as $cell)
                                        <td>@if ($cell === true)<x-icon name="circle-check" label="Có" />@else{{ $cell ?? '—' }}@endif</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
@endif
