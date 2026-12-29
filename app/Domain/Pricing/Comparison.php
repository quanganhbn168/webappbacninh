<?php

namespace App\Domain\Pricing;

use App\Models\PricingPlan;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** The comparison of the plans of a service, from the rows stored with that service. */
final class Comparison
{
    /** What an admin may type in a cell to mean a tick or nothing. */
    private const YES = ['có', 'x', '✓'];

    private const NO = ['', '-', '—', 'không'];

    /** The key a plan's answers are stored under. Not a bare number: the admin form would reorder those. */
    public static function key(int $planId): string
    {
        return 'p'.$planId;
    }

    /**
     * The answers of one plan, a question it leaves open among them.
     *
     * @param  array<int, array{label?: string, values?: array<string, string|null>}>|null  $rows
     * @return array<int, array{label: string, answer: string|null}>
     */
    public static function column(?array $rows, int $planId): array
    {
        return array_values(array_map(
            fn (array $row): array => ['label' => $row['label'], 'answer' => $row['values'][self::key($planId)] ?? null],
            array_filter($rows ?? [], fn (array $row): bool => filled($row['label'] ?? null)),
        ));
    }

    /**
     * The rows with the answers of one plan put in place of its old ones. A question nobody asked
     * yet becomes a row at the end; a row left without any answer goes away.
     *
     * @param  array<int, array{label?: string, values?: array<string, string|null>}>|null  $rows
     * @param  array<int, array{label: string, answer: string|null}>  $answers
     * @return array<int, array{label?: string, values?: array<string, string|null>}>
     */
    public static function withColumn(?array $rows, int $planId, array $answers): array
    {
        $plain = fn (?string $label): string => Str::lower(Str::squish((string) $label));
        $left = [];
        foreach ($answers as $answer) {
            $left[$plain($answer['label'])] = $answer;
        }

        $rows = array_map(function (array $row) use (&$left, $plain, $planId): array {
            $label = $plain($row['label'] ?? null);
            $row['values'] = [self::key($planId) => $left[$label]['answer'] ?? null] + ($row['values'] ?? []);
            unset($left[$label]);

            return $row;
        }, $rows ?? []);
        foreach ($left as $answer) {
            $rows[] = ['label' => $answer['label'], 'values' => [self::key($planId) => $answer['answer']]];
        }

        return array_values(array_filter($rows, fn (array $row): bool => array_filter($row['values'], filled(...)) !== []));
    }

    /**
     * The table as it is shown: a plan without a single answer has no column, and there is
     * no table with fewer than two columns. A cell is true (a tick), null (a dash) or a text.
     *
     * @param  array<int, array{label?: string, values?: array<string, string|null>}>|null  $rows
     * @param  Collection<int, PricingPlan>  $plans
     * @return array{plans: Collection<int, PricingPlan>, rows: array<int, array{label: string, cells: array<int, string|true|null>}>}|null
     */
    public static function table(?array $rows, Collection $plans): ?array
    {
        $rows = array_values(array_filter($rows ?? [], fn (array $row): bool => filled($row['label'] ?? null)));
        $cell = fn (array $row, PricingPlan $plan): string => trim((string) ($row['values'][self::key($plan->id)] ?? ''));
        $columns = $plans->filter(fn (PricingPlan $plan): bool => collect($rows)->contains(fn (array $row): bool => $cell($row, $plan) !== ''))->values();

        if ($columns->count() < 2) {
            return null;
        }

        return ['plans' => $columns, 'rows' => array_map(fn (array $row): array => [
            'label' => $row['label'],
            'cells' => $columns->map(function (PricingPlan $plan) use ($cell, $row): string|true|null {
                $text = $cell($row, $plan);

                return match (true) {
                    in_array(Str::lower($text), self::YES, true) => true,
                    in_array(Str::lower($text), self::NO, true) => null,
                    default => $text,
                };
            })->all(),
        ], $rows)];
    }
}
