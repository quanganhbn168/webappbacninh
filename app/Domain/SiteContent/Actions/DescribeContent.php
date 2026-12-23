<?php

namespace App\Domain\SiteContent\Actions;

use App\Domain\SiteContent\ContentTypes;
use App\Domain\SiteContent\Pictures;
use App\Models\ContentChange;
use Closure;
use Illuminate\Database\Eloquent\Model;

/** What the site shows now, for an AI to read before it asks for a change. */
final class DescribeContent
{
    private const HISTORY = 10;

    /**
     * Everything in short, or one entry with all its fields.
     *
     * @return array<string, mixed>
     */
    public function execute(?string $type = null, ?string $key = null): array
    {
        if ($type !== null && $key !== null) {
            return $this->entry($type, $key);
        }

        $types = $type === null ? ContentTypes::names() : [$type];

        return [
            'types' => array_map($this->overview(...), $types),
            'recent_changes' => ContentChange::query()->applied()->limit(self::HISTORY)->get()->map(fn (ContentChange $change): array => [
                'id' => $change->id,
                'at' => $change->applied_at->toIso8601String(),
                'by' => $change->agent,
                'changed' => array_map(fn (array $one): string => "{$one['title']}: ".(($one['added'] ?? false) ? 'thêm mới' : implode(', ', array_keys($one['after']))), $change->changes),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function overview(string $type): array
    {
        $about = ContentTypes::get($type);

        return [
            'type' => $type,
            'name' => $about['name'],
            'note' => $about['note'],
            'can_add' => ContentTypes::forNew($type) !== null,
            'items' => ContentTypes::all($type)->map(fn (Model $record): array => [
                'key' => ContentTypes::key($type, $record),
                'title' => ContentTypes::title($type, $record),
                'url' => ContentTypes::url($record),
            ] + $record->only($about['shown']))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function entry(string $type, string $key): array
    {
        $record = ContentTypes::find($type, $key);
        $fields = ContentTypes::fields($type);

        return [
            'type' => $type,
            'key' => $key,
            'title' => ContentTypes::title($type, $record),
            'url' => ContentTypes::url($record),
            'note' => ContentTypes::get($type)['note'],
            'fields' => array_map(fn (string $name, array $field): array => [
                'field' => $name,
                'label' => $field['label'],
                'value' => $record->getAttribute($name),
                'accepts' => $this->accepts($field['rules']),
            ] + array_intersect_key($field, ['options' => true, 'picture' => true]), array_keys($fields), $fields),
            'pictures' => Pictures::describe(Pictures::numbers($type, $record->only(array_keys($fields)))),
        ] + ($key === ContentTypes::NEW ? ContentTypes::forNew($type) : []);
    }

    /**
     * @param  array<string, array<int, mixed>>  $rules
     * @return string|array<string, string>
     */
    private function accepts(array $rules): string|array
    {
        $told = array_map(fn (array $one): string => implode('|', array_filter($one, fn (mixed $rule): bool => ! $rule instanceof Closure)), $rules);

        return count($told) === 1 ? $told[''] : array_combine(array_map(fn (string $path): string => 'value'.$path, array_keys($told)), $told);
    }
}
