{{-- The quote of a service, printed by dompdf: tables only, it knows no grid or flex. The first term stands right under the plans. --}}
@php
    $font = fn (string $file): string => str_replace('\\', '/', resource_path('fonts/'.$file));
    $times = collect($comparison['rows'] ?? [])->first(fn (array $row): bool => \Illuminate\Support\Str::lower($row['label']) === 'thời gian làm')['cells'] ?? [];
    $timeOf = fn ($plan) => $comparison ? ($times[$comparison['plans']->search(fn ($shown) => $shown->is($plan))] ?? null) : null;
    $terms = $service->quote_terms ?? [];
    $first = array_shift($terms);
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Báo giá {{ \App\Support\Words::inSentence($service->name) }} - {{ site_config('name') }}</title>
    <style>
        @font-face { font-family: Roboto; font-weight: 400; src: url("{{ $font('Roboto-400.ttf') }}"); }
        @font-face { font-family: Roboto; font-weight: 700; src: url("{{ $font('Roboto-700.ttf') }}"); }
        @font-face { font-family: Unbounded; font-weight: 400; src: url("{{ $font('Unbounded-600.ttf') }}"); }
        @page { margin: 13mm 16mm 19mm; }
        /* Not "*": dompdf would take the margins of the page away as well. */
        h1, h2, h3, p { margin: 0; }
        td, th { padding: 0; }
        body { font: 10.5pt Roboto; line-height: 1.16; color: #22302f; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }
        h1, h2, h3 { font-family: Unbounded; font-weight: 400; color: #071519; }
        .head { background: #071519; color: #b9c7c9; margin: -13mm -16mm 7mm; padding: 11mm 16mm 8mm; }
        .head img { height: 10mm; }
        .head h1 { color: #fff; font-size: 21pt; line-height: 1.15; margin: 6mm 0 2.5mm; }
        .head p { font-size: 11pt; width: 150mm; }
        .plan { page-break-inside: avoid; border-bottom: .3mm solid #d3dddd; margin-bottom: 4.5mm; }
        .plan > tbody > tr > td { padding-bottom: 4mm; }
        .plan.is-last { border: 0; margin-bottom: 0; }
        .plan h2 { font-size: 12pt; line-height: 1.2; }
        .price { font-size: 18pt; font-weight: 700; color: #071519; margin: 2mm 0; white-space: nowrap; }
        .time { background: #ffb000; color: #071519; font-weight: 700; font-size: 9.5pt; padding: .8mm 2.5mm; }
        .summary { font-weight: 700; margin-bottom: 2mm; }
        .has td { padding-bottom: .9mm; }
        .has .tick { width: 5.5mm; font-family: "DejaVu Sans"; font-size: 8pt; line-height: 1.5; color: #c98500; }
        .notice { background: #f4f7f7; padding: 3mm 5mm; }
        h3 { font-size: 14pt; margin-bottom: 4mm; }
        .compare { page-break-before: always; font-size: 9.8pt; margin-bottom: 6mm; }
        .compare thead th { background: #071519; color: #fff; padding: 2.2mm 2.5mm; }
        .compare tbody th, .compare td { padding: 1.2mm 2.5mm; border-bottom: .25mm solid #dfe7e7; }
        .compare tbody th { font-weight: 400; color: #465355; width: 27%; }
        .compare .is-price { font-weight: 700; }
        .terms > tbody > tr > td { width: 50%; padding: 0 8mm 3.5mm 0; font-size: 10pt; }
        .terms strong { display: block; font-size: 11pt; color: #071519; }
        .contact { background: #071519; color: #b9c7c9; margin-top: 2mm; page-break-inside: avoid; }
        .contact td { padding: 5mm 7mm; vertical-align: middle; }
        .contact strong { color: #fff; font-size: 12pt; }
        .contact .phone { text-align: right; }
        .contact .phone strong { color: #ffb000; font-size: 18pt; white-space: nowrap; }
        .foot { position: fixed; left: 0; right: 0; bottom: -11mm; border-top: .3mm solid #d3dddd; padding-top: 2mm; font-size: 9pt; color: #5f6c6f; }
        .foot .page:after { content: counter(page); }
    </style>
</head>
<body>
    <div class="foot">
        <table><tr>
            <td>Báo giá tham khảo, cập nhật {{ $updated?->format('d/m/Y') }}</td>
            <td style="text-align: right">{{ parse_url($service->url, PHP_URL_HOST) }}, trang <span class="page"></span></td>
        </tr></table>
    </div>

    <div class="head">
        <img src="{{ str_replace('\\', '/', public_path('images/brand/logo-nen-toi.png')) }}" alt="">
        <h1>Báo giá {{ \App\Support\Words::inSentence($service->name) }}</h1>
        <p>{{ $service->description }}</p>
    </div>

    @foreach ($service->plans as $plan)
        <table @class(['plan', 'is-last' => $loop->last])><tr>
            <td style="width: 66mm">
                <h2>{{ $plan->name }}</h2>
                <p class="price">{{ $plan->priceText() }}</p>
                @if (is_string($time = $timeOf($plan)))
                    <span class="time">{{ preg_match('/^\d/', $time) ? 'Làm trong '.$time : 'Thời gian: '.\App\Support\Words::inSentence($time) }}</span>
                @endif
            </td>
            <td>
                @if ($plan->summary)<p class="summary">{{ $plan->summary }}</p>@endif
                <table class="has">
                    @foreach ($plan->features ?? [] as $feature)
                        <tr><td class="tick">✓</td><td>{{ $feature }}</td></tr>
                    @endforeach
                </table>
            </td>
        </tr></table>
    @endforeach
    @if ($first)<p class="notice"><b>{{ $first['title'] }}:</b> {{ $first['text'] }}</p>@endif

    @if ($comparison)
        <div class="compare">
            <h3>So sánh các gói</h3>
            <table>
                <thead><tr><th>Nội dung</th>@foreach ($comparison['plans'] as $plan)<th>{{ $plan->name }}</th>@endforeach</tr></thead>
                <tbody>
                    <tr><th>Giá</th>@foreach ($comparison['plans'] as $plan)<td class="is-price">{{ $plan->priceText() }}</td>@endforeach</tr>
                    @foreach ($comparison['rows'] as $row)
                        <tr><th>{{ $row['label'] }}</th>@foreach ($row['cells'] as $cell)<td>{{ $cell === true ? 'Có' : $cell ?? 'Không' }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <table class="terms">
        @foreach (array_chunk($terms, 2) as $pair)
            <tr>@foreach ($pair as $term)<td><strong>{{ $term['title'] }}</strong>{{ $term['text'] }}</td>@endforeach</tr>
        @endforeach
    </table>

    <table class="contact"><tr>
        <td><strong>{{ site_config('name') }}</strong><br>{{ site_config('address') }}<br>{{ site_config('email') }}</td>
        <td class="phone">Điện thoại, Zalo<br><strong>{{ site_config('phone') }}</strong></td>
    </tr></table>
</body>
</html>
