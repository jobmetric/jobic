<?php

declare(strict_types=1);

namespace App\Http\Controllers\Comments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comments\SubmitRequest;
use App\Services\Comments\PublicComments;
use App\Support\LocaleCatalog;
use App\Support\PublicContentUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use JobMetric\Post\Models\Post;

/** Submit pending public comments for signed-in website readers. */
final class PublicCommentController extends Controller
{
    /**
     * Accept a validated comment and return the standard response or redirect.
     *
     * @param SubmitRequest $request
     * @param int $post
     * @param PublicComments $comments
     *
     * @return JsonResponse|RedirectResponse
     */
    public function __invoke(SubmitRequest $request, int $post, PublicComments $comments): JsonResponse|RedirectResponse
    {
        $locale = LocaleCatalog::resolve($request->session()->get('site_locale', app()->getLocale()));
        app()->setLocale($locale);
        $record = Post::query()->findOrFail($post);
        $result = $comments->submit($record, $request->user(), $request->validated(), $locale);

        return $request->expectsJson() ? response()->json($result, $result->status)
            : redirect(PublicContentUrl::for($record).'#comments')->with('comment_notice', $result->message);
    }
}
