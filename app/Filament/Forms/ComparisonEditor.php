<?php

namespace App\Filament\Forms;

use App\Domain\Pricing\Comparison;
use App\Domain\Pricing\ComparisonText;
use App\Models\Service;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;

/**
 * One box for the whole comparison of the plans of a service: copy the request, give it to an AI, paste
 * its table back. Below it, the table as visitors will read it. Saved as the rows App\Domain\Pricing\Comparison reads.
 */
class ComparisonEditor extends Textarea
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Bảng so sánh')
            ->rows(12)
            ->extraInputAttributes(['class' => 'font-mono', 'spellcheck' => 'false', 'wrap' => 'off'])
            ->placeholder('Bấm "Chép yêu cầu cho AI", dán vào ChatGPT, Claude hoặc Gemini, rồi dán bảng nhận được vào đây.')
            ->live(debounce: 600)
            ->hintAction(fn (ComparisonEditor $component): Action => Action::make('copyRequest')
                ->label('Chép yêu cầu cho AI')->icon(Heroicon::OutlinedClipboardDocument)->button()
                ->alpineClickHandler(fn (): string => 'window.navigator.clipboard.writeText('.Js::from($component->request()).')'
                    .'.then(() => new FilamentNotification().title('.Js::from('Đã chép. Dán vào khung chat của AI.').').success().send())'
                    .'.catch(() => new FilamentNotification().title('.Js::from('Trình duyệt không cho chép.').').danger().send())'))
            ->helperText(fn (ComparisonEditor $component): HtmlString => $component->preview())
            ->formatStateUsing(fn (ComparisonEditor $component, mixed $state): string => is_array($state) ? ComparisonText::write($component->plans(), $state) : (string) $state)
            ->dehydrateStateUsing(fn (ComparisonEditor $component, ?string $state): array => ComparisonText::read($state, $component->plans())['rows'])
            // Nothing is dropped silently: saving stops until every column is a plan and every cell has a place.
            ->rule(fn (ComparisonEditor $component): Closure => function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                if ($problems = ComparisonText::read((string) $value, $component->plans())['problems']) {
                    $fail($problems[0]);
                }
            });
    }

    /** Hidden plans too, so their answers are still there when they come back. */
    private function plans(): Collection
    {
        $service = $this->getRecord();

        return $service instanceof Service ? $service->pricingPlans()->orderBy('pricing_plans.order')->orderBy('pricing_plans.id')->get() : collect();
    }

    private function request(): string
    {
        return ComparisonText::request((string) $this->getRecord()?->name, $this->plans(), $this->text());
    }

    private function preview(): HtmlString
    {
        $plans = $this->plans();
        $read = ComparisonText::read($this->text(), $plans);

        return new HtmlString(view('filament.forms.comparison-preview', [
            'problems' => $read['problems'],
            'table' => Comparison::table($read['rows'], $plans->where('is_active', true)->values()),
        ])->render());
    }

    private function text(): string
    {
        $state = $this->getRawState();

        return is_array($state) ? ComparisonText::write($this->plans(), $state) : (string) $state;
    }
}
