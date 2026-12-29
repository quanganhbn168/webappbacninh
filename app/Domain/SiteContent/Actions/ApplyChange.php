<?php

namespace App\Domain\SiteContent\Actions;

use App\Domain\SiteContent\ContentChangeRefused;
use App\Domain\SiteContent\ContentTypes;
use App\Domain\SiteContent\Pictures;
use App\Domain\SiteContent\Values;
use App\Models\ContentChange;
use Illuminate\Support\Facades\DB;

/** Writes a change the owner has seen and agreed to: all of it, or nothing. */
final class ApplyChange
{
    /** @return array<string, mixed> */
    public function execute(string $reviewCode, string $agent): array
    {
        return DB::transaction(function () use ($reviewCode, $agent): array {
            $waiting = ContentChange::query()->where('review_code', $reviewCode)->lockForUpdate()->first();

            if ($waiting === null || ($waiting->applied_at === null && $waiting->created_at->lt(now()->subHours(ContentChange::WAITS_HOURS)))) {
                throw new ContentChangeRefused('Mã này không có hoặc đã quá '.ContentChange::WAITS_HOURS.' giờ. Gửi lại nội dung cần sửa để lấy mã mới.');
            }
            if ($waiting->applied_at !== null) {
                throw new ContentChangeRefused('Lần sửa này đã được ghi lên web rồi, không ghi lại.');
            }

            $urls = [];
            $changes = $waiting->changes;
            foreach ($changes as $index => $change) {
                $new = $change['key'] === ContentTypes::NEW;
                $record = ContentTypes::find($change['type'], $change['key'], lock: true);
                $pictures = Pictures::numbers($change['type'], $change['after']);
                if (count(Pictures::describe($pictures)) < count($pictures)) {
                    throw new ContentChangeRefused("Ảnh của \"{$change['title']}\" vừa bị xoá khỏi kho, chưa ghi gì. Gửi lại ảnh rồi soạn lại.");
                }
                foreach ($change['before'] as $name => $value) {
                    // Somebody edited it in the admin after the owner was shown the old text.
                    if (! Values::same($record->getAttribute($name), $value)) {
                        throw new ContentChangeRefused("\"{$change['title']}\" vừa được sửa ở nơi khác, chưa ghi gì. Xem lại nội dung đang có rồi gửi lại.");
                    }
                }
                $record->fill($change['after']);
                if ($new && ContentTypes::exists($change['type'], $record)) {
                    throw new ContentChangeRefused("Trên web đã có \"{$change['title']}\", chưa ghi gì. Xem lại danh sách rồi gửi lại.");
                }
                $record->save();
                $urls[] = ContentTypes::url($record);
                if ($new) {
                    // The history has to lead to what was added.
                    $changes[$index] = ['key' => ContentTypes::key($change['type'], $record), 'added' => true] + $change;
                }
            }
            $waiting->update(['applied_at' => now(), 'agent' => $agent, 'changes' => $changes]);

            return [
                'id' => $waiting->id,
                'applied_at' => $waiting->applied_at->toIso8601String(),
                'changed' => array_column($waiting->changes, 'title'),
                'urls' => array_values(array_unique(array_filter($urls))),
            ];
        });
    }
}
