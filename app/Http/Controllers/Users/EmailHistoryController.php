<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\EmailHistoryRequest;
use App\Models\User;
use App\Services\Users\EmailHistory;
use App\Support\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/** Display delivery history in settings and for individual users. */
final class EmailHistoryController extends Controller
{
    /**
     * Prepare the shared delivery table with the current account scope.
     *
     * @param User|null $user
     *
     * @return View
     */
    public function index(?User $user = null): View
    {
        Page::prepare('email-history');
        Page::addPlugin('datatable');
        Page::addLocalize('accountList', [
            'data' => $user ? route('admin.users.email-history.data', $user) : route('admin.settings.email-history.data'),
            'labels' => collect(__('users'))->only(['length', 'previous', 'next', 'page', 'dismiss', 'cancel'])->all(),
            'help' => __('email-history.help'),
            'helpTitle' => __('users.help'),
            'columns' => ['recipient', 'kind', 'status', 'date', 'updated'],
        ]);

        return view('users.email-history', [
            'account' => $user,
            'types' => EmailHistory::STATUSES,
            'summary' => EmailHistory::SUMMARY,
            'kinds' => EmailHistory::KINDS,
        ]);
    }

    /**
     * Return the requested delivery history page.
     *
     * @param EmailHistoryRequest $request
     * @param EmailHistory $history
     * @param User|null $user
     *
     * @return JsonResponse
     */
    public function data(EmailHistoryRequest $request, EmailHistory $history, ?User $user = null): JsonResponse
    {
        $result = $history->listing($request->validated(), $user);

        return response()->json($result, $result->status);
    }
}
