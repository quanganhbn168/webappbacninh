<?php

namespace App\Domain\SiteContent\Actions;

use App\Domain\SiteContent\ContentChangeRefused;
use App\Domain\SiteContent\ContentTypes;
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
            foreach ($waiting->changes as $change) {
                $record = ContentTypes::find($change['type'], $change['key'], lock: true);
                foreach ($change['before'] as $name => $value) {
                    // Somebody edited it in the admin after the owner was shown the old text.
                    if (! Values::same($record->getAttribute($name), $value)) {
                        throw new ContentChangeRefused("\"{$change['title']}\" vừa được sửa ở nơi khác, chưa ghi gì. Xem lại nội dung đang có rồi gửi lại.");
                    }
                }
                $record->fill($change['after'])->save();
                $urls[] = ContentTypes::url($record);
            }
            $waiting->update(['applied_at' => now(), 'agent' => $agent]);

            return [
                'id' => $waiting->id,
                'applied_at' => $waiting->applied_at->toIso8601String(),
                'changed' => array_column($waiting->changes, 'title'),
                'urls' => array_values(array_unique(array_filter($urls))),
            ];
        });
    }
}
