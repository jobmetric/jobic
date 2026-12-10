<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\ActivityRequest;
use App\Services\Users\AccountActivity;
use App\Support\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/** Render the administrative account activity feed. */
final class ActivityController extends Controller
{
    /**
     * Display existing login and account administration activity.
     *
     * @return View
     */
    public function index(): View
    {
        Page::prepare('account-activity');
        Page::addPlugin('datatable');
        Page::addLocalize('accountList', [
            'data' => route('admin.account-activity.data'),
            'labels' => collect(__('users'))->only(['length', 'previous', 'next', 'page', 'dismiss', 'cancel'])->all(),
            'help' => __('account-activity.help'),
            'helpTitle' => __('users.help'),
            'columns' => ['event', 'actor', 'subject', 'date'],
        ]);

        return view('users.activity', ['types' => ActivityRequest::TYPES, 'filterTypes' => ActivityRequest::FILTER_TYPES]);
    }

    /**
     * Return the requested activity table page.
     *
     * @param ActivityRequest $request
     * @param AccountActivity $activity
     *
     * @return JsonResponse
     */
    public function data(ActivityRequest $request, AccountActivity $activity): JsonResponse
    {
        $result = $activity->listing($request->validated());

        return response()->json($result, $result->status);
    }
}
