<?php

declare(strict_types=1);

namespace App\Http\Controllers\Comments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comments\ListRequest;
use App\Http\Requests\Comments\ModerationRequest;
use App\Services\Comments\Comments;
use App\Services\Comments\Sources;
use App\Support\AdminAccess;
use App\Support\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use JobMetric\Comment\Moderation;

/** Render and serve the scoped comment moderation queue. */
final class CommentController extends Controller
{
    /**
     * Render the shared CMS shell and localize page data.
     *
     * @param Request $request
     * @param Sources $sources
     *
     * @return View
     */
    public function index(Request $request, Sources $sources): View
    {
        Page::prepare('comments');
        $canManage = app(AdminAccess::class)->allows($request->user(), 'admin.content.comments.manage');
        Page::addLocalize('comments', [
            'list' => route('admin.comments.data'),
            'detail' => route('admin.comments.show', ['comment' => '__id__']),
            'moderate' => route('admin.comments.moderate'),
            'canManage' => $canManage,
            'labels' => __('comments') + [
                'dismiss' => __('users.dismiss'),
                'cancel' => __('users.cancel'),
                'unselect' => __('users.unselect'),
                'batch_title' => __('users.batch_title'),
                'confirm_operation' => __('users.confirm_operation'),
                'help_sections' => __('crud.help_sections'),
                'page' => __('users.page'),
                'previous' => __('users.previous'),
                'next' => __('users.next'),
            ],
        ]);

        return view('comments.index', [
            'sources' => $sources->visible($request->user()),
            'states' => Moderation::STATES,
            'periods' => ListRequest::PERIODS,
            'canManage' => $canManage,
        ]);
    }

    /**
     * Return the requested queue page.
     *
     * @param ListRequest $request
     * @param Comments $comments
     *
     * @return JsonResponse
     */
    public function data(ListRequest $request, Comments $comments): JsonResponse
    {
        $result = $comments->listing($request->user(), $request->validated());

        return response()->json($result, $result->status);
    }

    /**
     * Return one comment's full moderation detail.
     *
     * @param Request $request
     * @param int $comment
     * @param Comments $comments
     *
     * @return JsonResponse
     */
    public function show(Request $request, int $comment, Comments $comments): JsonResponse
    {
        $result = $comments->detail($request->user(), $comment);

        return response()->json($result, $result->status);
    }

    /**
     * Apply a single or atomic group transition.
     *
     * @param ModerationRequest $request
     * @param Comments $comments
     *
     * @return JsonResponse
     */
    public function moderate(ModerationRequest $request, Comments $comments): JsonResponse
    {
        $result = $comments->change($request->user(), $request->validated());

        return response()->json($result, $result->status);
    }
}
