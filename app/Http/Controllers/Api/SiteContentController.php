<?php

namespace App\Http\Controllers\Api;

use App\Domain\SiteContent\Actions\ApplyChange;
use App\Domain\SiteContent\Actions\DescribeContent;
use App\Domain\SiteContent\Actions\PreviewChange;
use App\Domain\SiteContent\Actions\UndoChange;
use App\Domain\SiteContent\ContentChangeRefused;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Projects, services, prices and page headings, for the AIs connected to SEO Factory.
 * A change is shown first and written only with the code of what was shown.
 */
final class SiteContentController extends Controller
{
    public function show(DescribeContent $describe, ?string $type = null, ?string $key = null): JsonResponse
    {
        return $this->answer(fn (): array => $describe->execute($type, $key));
    }

    public function preview(Request $request, PreviewChange $preview, UndoChange $undo): JsonResponse
    {
        $data = $request->validate([
            'agent' => ['required', 'string', 'max:60'],
            'undo' => ['nullable', 'integer', 'prohibits:changes'],
            'changes' => ['required_without:undo', 'list', 'min:1', 'max:'.PreviewChange::MOST],
            'changes.*.type' => ['required', 'string'],
            'changes.*.key' => ['required', 'string', 'max:100'],
            'changes.*.fields' => ['required', 'array', 'min:1'],
        ]);

        return $this->answer(fn (): array => isset($data['undo'])
            ? $undo->execute((int) $data['undo'], $data['agent'])
            : $preview->execute($data['changes'], $data['agent']));
    }

    public function apply(Request $request, ApplyChange $apply): JsonResponse
    {
        $data = $request->validate([
            'agent' => ['required', 'string', 'max:60'],
            'review_code' => ['required', 'string', 'max:20'],
        ]);

        return $this->answer(fn (): array => $apply->execute($data['review_code'], $data['agent']));
    }

    /**
     * A refusal is always 409. "Not found" is left to websites that have none of this, so SEO Factory can tell them apart.
     *
     * @param  callable(): array<string, mixed>  $work
     */
    private function answer(callable $work): JsonResponse
    {
        try {
            return response()->json($work());
        } catch (ContentChangeRefused $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }
}
