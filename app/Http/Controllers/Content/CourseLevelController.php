<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Content\ReorderLevelsRequest;
use App\Http\Requests\Content\StoreCourseLevelRequest;
use App\Http\Requests\Content\UpdateCourseLevelRequest;
use App\Http\Resources\CourseLevelResource;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class CourseLevelController extends Controller
{
    public function store(StoreCourseLevelRequest $request, Course $course): JsonResponse
    {
        $position = $request->input('position')
            ?? (($course->levels()->max('position') ?? 0) + 1);

        $level = $course->levels()->create([
            'title' => $request->string('title'),
            'position' => $position,
            'has_assessment' => $request->boolean('has_assessment'),
            'is_free' => $request->boolean('is_free'),
        ]);

        app(AuditLogger::class)->record('level.created', $level, [], ['title' => $level->title, 'is_free' => (bool) $level->is_free]);

        return (new CourseLevelResource($level))->response()->setStatusCode(201);
    }

    public function update(UpdateCourseLevelRequest $request, CourseLevel $level): CourseLevelResource
    {
        $before = (bool) $level->is_free;
        $level->update($request->validated());
        if ($before !== (bool) $level->is_free) {
            app(AuditLogger::class)->record('level.access.updated', $level, ['is_free' => $before], ['is_free' => (bool) $level->is_free]);
        }

        return new CourseLevelResource($level);
    }

    public function destroy(CourseLevel $level): JsonResponse
    {
        $level->delete();

        return response()->json(null, 204);
    }

    /** Persist the full level order without shifting an existing Level 0 to 1. */
    public function reorder(ReorderLevelsRequest $request, Course $course): AnonymousResourceCollection
    {
        DB::transaction(function () use ($request, $course) {
            $firstPosition = (int) $course->levels()->min('position') === 0 ? 0 : 1;
            foreach ($request->input('order') as $index => $levelId) {
                $course->levels()->whereKey($levelId)->update(['position' => $index + $firstPosition]);
            }
        });

        return CourseLevelResource::collection($course->levels()->orderBy('position')->get());
    }
}
