<?php

namespace App\Http\Middleware;

use App\Support\ChildSafety;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictChildProfile
{
    /** Child sessions may read only their learning and practice surfaces. */
    private const READ_PATHS = [
        '#^assessments/questions$#',
        '#^competitions(?:$|/mine$|/[^/]+$)#',
        '#^courses(?:$|/[^/]+(?:/levels)?)$#',
        '#^hearts$#',
        '#^leaderboard$#',
        '#^leagues/current$#',
        '#^learners/[^/]+/(?:badges|cheers|path|practice-contacts|progress|streak|tasks)$#',
        '#^learning/stories(?:$|/continue$|/[^/]+$)#',
        '#^lessons/[^/]+/play$#',
        '#^levels/[^/]+/lessons$#',
        '#^library-lessons$#',
        '#^library-sets(?:$|/[^/]+$)#',
        '#^(?:tone-practice|course-practice)/invitations/[^/]+$#',
    ];

    /** Mutations are limited to learner progress, approved practice, and PIN-gated profile switching. */
    private const WRITE_PATHS = [
        '#^ads/(?:request|[^/]+/(?:complete|progress))$#',
        '#^assessments$#',
        '#^assignment-submissions$#',
        '#^chores/[^/]+/submissions$#',
        '#^class-assignments/[^/]+/submissions$#',
        '#^class-invitations/[^/]+/accept$#',
        '#^competitions/[^/]+/entries/[^/]+/vote$#',
        '#^components/[^/]+/answer$#',
        '#^enrollments$#',
        '#^hearts/refill$#',
        '#^language-votes$#',
        '#^learners/[^/]+/avatar$#',
        '#^learning/stories/[^/]+/(?:answer|progress)$#',
        '#^learning/study/heartbeat$#',
        '#^lessons/[^/]+/(?:complete|progress)$#',
        '#^profiles/(?:exit|[^/]+/switch)$#',
        '#^speaking-submissions$#',
        '#^streak/shield$#',
        '#^(?:tone-practice|course-practice)/invitations(?:$|/[^/]+/accept$)#',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! ChildSafety::restricted($request)) {
            return $next($request);
        }

        $path = preg_replace('#^api/v1/#', '', $request->path());
        $patterns = in_array($request->method(), ['GET', 'HEAD'], true) ? self::READ_PATHS
            : ($request->method() === 'POST' ? self::WRITE_PATHS : []);

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $path)) {
                return $next($request);
            }
        }

        return response()->json(['error' => [
            'code' => 'parent_only', 'message' => 'Ask a grown-up to open this page.', 'status' => 403,
        ]], 403);
    }
}
