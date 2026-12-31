<?php

namespace App\Domain\SiteContent\Actions;

use App\Domain\SiteContent\ContentChangeRefused;
use App\Domain\SiteContent\ContentTypes;
use App\Domain\SiteContent\Pictures;
use App\Domain\SiteContent\Values;
use App\Models\ContentChange;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Template;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Works out a change and keeps it waiting, without touching the site. What was shown to the
 * owner is exactly what ApplyChange writes later: the AI only sends the code back.
 */
final class PreviewChange
{
    public const MOST = 50;

    /**
     * @param  array<int, array{type: string, key: string, fields: array<string, mixed>}>  $changes
     * @return array<string, mixed>
     */
    public function execute(array $changes, string $agent): array
    {
        $prepared = $problems = $seen = [];

        foreach ($changes as $index => $change) {
            $new = $change['key'] === ContentTypes::NEW;
            $name = $new ? $change['fields'][ContentTypes::get($change['type'])['title']] ?? null : null;
            $service = $new ? $change['fields']['service_id'] ?? null : null;
            $id = "{$change['type']} {$change['key']}".(is_string($name) ? " \"{$name}\"" : '').(is_scalar($service) ? " (dịch vụ {$service})" : '');
            if (isset($seen[$id])) {
                throw new ContentChangeRefused("Mục {$id} xuất hiện hai lần. Gộp các trường cần sửa vào một.");
            }
            $seen[$id] = true;

            try {
                $prepared[] = $this->prepare($change['type'], $change['key'], $change['fields']);
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $field => $messages) {
                    $problems["changes.{$index}.{$field}"] = array_map(fn (string $message): string => "{$id}: {$message}", $messages);
                }
            }
        }
        if ($problems !== []) {
            throw ValidationException::withMessages($problems);
        }

        $prepared = array_values(array_filter($prepared, fn (array $one): bool => $one['change']['after'] !== []));
        if ($prepared === []) {
            throw new ContentChangeRefused('Không có gì khác với nội dung đang có trên web.');
        }

        ContentChange::query()->forgotten()->delete();
        $waiting = ContentChange::create([
            'review_code' => Str::lower(Str::random(12)),
            'agent' => $agent,
            'changes' => array_column($prepared, 'change'),
        ]);

        return [
            'review_code' => $waiting->review_code,
            'waits_until' => $waiting->created_at->addHours(ContentChange::WAITS_HOURS)->toIso8601String(),
            'changes' => array_column($prepared, 'shown'),
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{change: array<string, mixed>, shown: array<string, mixed>}
     */
    private function prepare(string $type, string $key, array $fields): array
    {
        $allowed = ContentTypes::fields($type);
        $record = ContentTypes::find($type, $key);
        $new = $key === ContentTypes::NEW ? ContentTypes::forNew($type) : null;
        $fields += $new['defaults'] ?? [];
        $rules = $labels = $unknown = [];

        foreach (array_unique([...array_keys($fields), ...$new['required'] ?? []]) as $name) {
            if (! isset($allowed[$name])) {
                $unknown[$name] = "Không sửa được trường '{$name}'. Các trường sửa được: ".implode(', ', array_keys($allowed)).'.';

                continue;
            }
            foreach ($allowed[$name]['rules'] as $path => $rule) {
                $rules[$name.$path] = $rule;
                $labels[$name.$path] = "{$allowed[$name]['label']} ({$name})";
            }
        }
        if ($unknown !== []) {
            throw ValidationException::withMessages($unknown);
        }
        $names = array_keys($fields);
        // Asked of a new plan, this would remember that it has no service.
        $title = $new === null ? ContentTypes::title($type, $record) : '';
        $before = $record->only($names);
        $after = $record->fill(Validator::make($fields, $rules, [], $labels)->validate())->only($names);
        $changed = array_values(array_filter($names, fn (string $name): bool => ! Values::same($before[$name], $after[$name])));

        if ($new !== null) {
            $title = ContentTypes::title($type, $record);
            if (ContentTypes::exists($type, $record)) {
                throw ValidationException::withMessages([ContentTypes::get($type)['title'] => 'Tên này đã có trên web, kể cả mục đang ẩn. Muốn sửa mục đó thì dùng key của nó.']);
            }
        }
        $pictures = Pictures::describe(array_values(array_unique([...Pictures::numbers($type, $before), ...Pictures::numbers($type, $after)])));

        return [
            'change' => ['type' => $type, 'key' => $key, 'title' => $title]
                + ['before' => array_intersect_key($before, array_flip($changed)), 'after' => array_intersect_key($after, array_flip($changed))],
            'shown' => ['type' => $type, 'key' => $key, 'title' => $title, 'url' => ContentTypes::url($record)]
                + ['fields' => array_map(fn (string $name): array => [
                    'field' => $name, 'label' => $allowed[$name]['label'], 'before' => $before[$name], 'after' => $after[$name],
                ] + array_intersect_key($allowed[$name], ['options' => true]), $changed)]
                // Numbers say nothing to the owner: these are the pictures behind them, old and new.
                + ($pictures === [] ? [] : ['pictures' => $pictures])
                + $this->linksLeftBehind($record, in_array('is_active', $changed, true)),
        ];
    }

    /** @return array{linked_from?: array<int, string>} the articles that still lead to what is about to be hidden */
    private function linksLeftBehind(Model $record, bool $visibilityChanges): array
    {
        if (! $visibilityChanges || ! $record->exists || $record->getAttribute('is_active') || ! ($record instanceof Project || $record instanceof Service || $record instanceof Template)) {
            return [];
        }
        $path = (string) parse_url($record->url, PHP_URL_PATH);

        return ['linked_from' => Post::query()->published()->where('content', 'like', "%{$path}\"%")->get()->map->url->values()->all()];
    }
}
