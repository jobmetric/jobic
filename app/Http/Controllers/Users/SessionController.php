<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\EnableSessionStorageRequest;
use App\Http\Requests\Users\RevokeSessionRequest;
use App\Models\User;
use App\Services\Users\BrowserSessions;
use App\Services\Users\SessionStorage;
use App\Support\Installation\Environment;
use Illuminate\Http\JsonResponse;

/** Present and revoke sessions for an authorized target account. */
final class SessionController extends Controller
{
    /**
     * Enable database storage for new browser sessions.
     *
     * @param EnableSessionStorageRequest $request
     * @param SessionStorage $storage
     * @param Environment $environment
     *
     * @return JsonResponse
     */
    public function enable(EnableSessionStorageRequest $request, SessionStorage $storage, Environment $environment): JsonResponse
    {
        $result = $storage->enable($request->user(), $request->validated(), $environment);

        return response()->json($result, $result->status);
    }

    /**
     * Return a safe session summary.
     *
     * @param User $user
     * @param BrowserSessions $sessions
     *
     * @return JsonResponse
     */
    public function index(User $user, BrowserSessions $sessions): JsonResponse
    {
        $result = $sessions->listing($user);

        return response()->json($result, $result->status);
    }

    /**
     * Revoke the requested browser sessions.
     *
     * @param RevokeSessionRequest $request
     * @param User $user
     * @param BrowserSessions $sessions
     *
     * @return JsonResponse
     */
    public function destroy(RevokeSessionRequest $request, User $user, BrowserSessions $sessions): JsonResponse
    {
        $result = $sessions->revoke($user, $request->user(), $request->validated());

        return response()->json($result, $result->status);
    }
}
