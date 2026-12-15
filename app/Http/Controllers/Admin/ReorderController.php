<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\Monitor;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Persists drag & drop ordering: the posted ids are stored as sort_order 0..n.
 */
class ReorderController extends Controller
{
    /** @var array<string, class-string<Model>> */
    private const MODELS = [
        'groups' => Group::class,
        'monitors' => Monitor::class,
        'tags' => Tag::class,
    ];

    public function __invoke(Request $request, string $type): JsonResponse
    {
        $model = self::MODELS[$type] ?? abort(404);

        $ids = $request->validate([
            'ids' => ['required', 'array', 'max:1000'],
            'ids.*' => ['integer', 'distinct'],
        ])['ids'];

        DB::transaction(function () use ($model, $ids) {
            $existing = $model::query()->whereKey($ids)->pluck('sort_order', 'id');

            foreach (array_values($ids) as $position => $id) {
                if ($existing->has($id) && $existing[$id] !== $position) {
                    $model::query()->whereKey($id)->update(['sort_order' => $position]);
                }
            }
        });

        return response()->json(['ok' => true]);
    }
}
