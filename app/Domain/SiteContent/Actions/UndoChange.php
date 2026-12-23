<?php

namespace App\Domain\SiteContent\Actions;

use App\Domain\SiteContent\ContentChangeRefused;
use App\Models\ContentChange;

/** Prepares the values from before an earlier change; shown and agreed to like any other change. */
final class UndoChange
{
    public function __construct(private readonly PreviewChange $preview) {}

    /** @return array<string, mixed> */
    public function execute(int $id, string $agent): array
    {
        $made = ContentChange::query()->applied()->find($id) ?? throw new ContentChangeRefused("Không có lần sửa nào mang số {$id}.");

        return $this->preview->execute(array_map(
            // What was added is hidden, never deleted.
            fn (array $one): array => ['type' => $one['type'], 'key' => $one['key'], 'fields' => ($one['added'] ?? false) ? ['is_active' => false] : $one['before']],
            $made->changes,
        ), $agent);
    }
}
