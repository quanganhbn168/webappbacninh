<?php

namespace App\Domain\Pricing;

use App\Models\PricingGroup;
use App\Models\PricingPlan;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The comparison of a price group as one block of text: a Markdown table, a column for each plan.
 * It goes out to an AI with the facts of the plans, and its answer is pasted back whole. A table
 * copied from Excel, Google Sheets or a chat page (cells between tabs) is read the same way.
 */
final class ComparisonText
{
    /** What an AI is told to write where it does not know; saving stops until it is gone. */
    public const UNKNOWN = '[HỎI LẠI]';

    private const HEAD = 'So sánh';

    private const YES = ['có', 'x', 'yes', '✓', '✔', '✅', '☑'];

    private const NO = ['', '-', '–', '—', 'không', 'no', '✗', '✘', '❌', '✕', '✖'];

    /** The price of each plan is added when the table is shown. */
    private const PRICE_ROWS = ['giá', 'giá tham khảo', 'mức giá', 'chi phí'];

    /**
     * @param  Collection<int, PricingPlan>  $plans
     * @param  array<int, array{label: string, values?: array<string, string|null>}>  $rows
     */
    public static function write(Collection $plans, array $rows): string
    {
        if ($rows === []) {
            return '';
        }

        return self::table($plans, array_map(fn (array $row): array => [
            $row['label'],
            ...$plans->map(fn (PricingPlan $plan): string => (string) ($row['values'][PricingGroup::cellKey($plan->id)] ?? ''))->all(),
        ], $rows));
    }

    /**
     * @param  Collection<int, PricingPlan>  $plans
     * @return array{rows: array<int, array{label: string, values: array<string, string|null>}>, problems: array<int, string>}
     */
    public static function read(?string $text, Collection $plans): array
    {
        $lines = array_values(array_filter(array_map(self::cells(...), preg_split('/\R/u', (string) $text))));
        if ($lines === []) {
            return ['rows' => [], 'problems' => blank($text) ? [] : ['Chưa thấy bảng nào. Dán cả bảng AI trả về, hoặc chép bảng từ Excel.']];
        }

        $head = array_slice(array_shift($lines), 1);
        while ($head !== [] && end($head) === '') {
            array_pop($head);
        }
        $problems = $rows = $columns = [];
        foreach ($head as $name) {
            $plan = self::plan($name, $plans->reject(fn (PricingPlan $plan): bool => in_array($plan->id, $columns, true)));
            if (! $plan) {
                $problems[] = 'Cột "'.$name.'" không trùng tên gói nào. Tên các gói: '.$plans->pluck('name')->implode(', ').'.';
            }
            $columns[] = $plan?->id;
        }
        if ($head === []) {
            $problems[] = 'Dòng đầu của bảng phải là tên các gói.';
        }

        foreach ($lines as $cells) {
            $label = $cells[0];
            $answers = array_slice($cells, 1);
            if (implode('', $cells) === '' || in_array(Str::lower($label), self::PRICE_ROWS, true)) {
                continue;
            }
            if ($label === '') {
                $problems[] = 'Có dòng thiếu nội dung so sánh ở cột đầu: '.implode(' | ', $answers).'.';
            }
            if (implode('', array_slice($answers, count($columns))) !== '') {
                $problems[] = 'Dòng "'.$label.'" có nhiều ô hơn số gói.';
            }
            if (mb_strlen($label) > 255 || max(array_map(mb_strlen(...), $answers ?: [''])) > 120) {
                $problems[] = 'Dòng "'.Str::limit($label, 60).'" có ô quá dài, mỗi ô tối đa 120 chữ cái.';
            }
            if (str_contains(Str::upper(implode(' ', $cells)), trim(self::UNKNOWN, '[]'))) {
                $problems[] = 'Dòng "'.$label.'" còn chỗ '.self::UNKNOWN.', anh chị điền câu trả lời thật vào.';
            }

            $values = [];
            foreach ($columns as $index => $id) {
                if ($id !== null) {
                    $values[PricingGroup::cellKey($id)] = self::answer($answers[$index] ?? '');
                }
            }
            $rows[] = ['label' => $label, 'values' => $values];
        }

        return ['rows' => $rows, 'problems' => $problems];
    }

    /**
     * What to paste into an AI: the plans as they are now, the table so far, and the shape of the answer.
     *
     * @param  Collection<int, PricingPlan>  $plans
     */
    public static function request(string $group, Collection $plans, ?string $current): string
    {
        $facts = $plans->map(fn (PricingPlan $plan): string => implode("\n", array_filter([
            '- '.$plan->name.': '.$plan->priceText(),
            $plan->summary ? '  '.$plan->summary : null,
            ...array_map(fn (string $feature): string => '  + '.$feature, $plan->features ?? []),
        ])))->implode("\n");
        $table = filled($current) ? trim($current) : self::table($plans, [['Hợp với', ...$plans->map(fn (): string => '')->all()]]);

        return <<<TEXT
            Lập bảng so sánh các gói "{$group}" để khách đọc trên website.

            Các gói đang bán:
            {$facts}

            Bảng hiện có, hãy sửa và bổ sung cho đủ:
            {$table}

            Cách trả lời:
            - Chỉ trả về đúng một bảng Markdown, không viết gì thêm.
            - Giữ nguyên dòng đầu: tên gói và thứ tự cột như trên.
            - Mỗi dòng là một điều khách hay hỏi khi chọn gói. Khoảng 6 đến 12 dòng, điều quan trọng lên trước.
            - Gói có thì ghi "Có", gói không có thì để trống. Cần nói rõ hơn thì viết thật ngắn, dưới 6 từ.
            - Không thêm dòng giá, website tự lấy giá.
            - Chỉ dùng thông tin ở trên, không tự bịa. Chỗ nào chưa rõ thì ghi [HỎI LẠI].
            TEXT;
    }

    /** @param  array<int, array<int, string>>  $rows */
    private static function table(Collection $plans, array $rows): string
    {
        $line = fn (array $cells): string => '| '.implode(' | ', array_map(fn (string $cell): string => str_replace('|', '\|', $cell), $cells)).' |';

        return implode("\n", [
            $line([self::HEAD, ...$plans->pluck('name')->all()]),
            '|'.str_repeat(' --- |', $plans->count() + 1),
            ...array_map($line, $rows),
        ]);
    }

    /** @return array<int, string>|null The cells of a line of a table; null for the words around it and the line under the head. */
    private static function cells(string $line): ?array
    {
        // A cell copied from a sheet may hold a "|" of its own, so tabs are looked at first.
        if (str_contains($line, "\t") && ! str_starts_with(ltrim($line), '|')) {
            $cells = explode("\t", $line);
        } elseif (str_contains($line, '|')) {
            $cells = preg_split('/(?<!\\\\)\|/u', preg_replace('/^\s*\||(?<!\\\\)\|\s*$/u', '', $line));
        } else {
            return null;
        }

        $cells = array_map(fn (string $cell): string => Str::squish(str_replace(
            ['\|', '**', '__', '`', "\u{FE0F}"], ['|', '', '', '', ''], strip_tags(preg_replace('/<br\s*\/?>/i', ' ', $cell)),
        )), $cells);

        return collect($cells)->every(fn (string $cell): bool => preg_match('/^:?-+:?$/', $cell) === 1) ? null : $cells;
    }

    /** The plan a column names. An AI may add the price behind the name, so the longest name it starts with counts too. */
    private static function plan(string $name, Collection $plans): ?PricingPlan
    {
        $plain = fn (string $text): string => Str::lower(Str::squish($text));

        return $plans->first(fn (PricingPlan $plan): bool => $plain($plan->name) === $plain($name))
            ?? $plans->sortByDesc(fn (PricingPlan $plan): int => mb_strlen($plan->name))
                ->first(fn (PricingPlan $plan): bool => preg_match('/^'.preg_quote($plain($plan->name), '/').'\s*[(:–—-]/u', $plain($name)) === 1);
    }

    private static function answer(string $cell): ?string
    {
        return match (true) {
            in_array(Str::lower($cell), self::YES, true) => 'Có',
            in_array(Str::lower($cell), self::NO, true) => null,
            default => $cell,
        };
    }
}
