<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\AcceptInvitationRequest;
use App\Http\Requests\Users\CancelInvitationsRequest;
use App\Http\Requests\Users\InvitationRequest;
use App\Http\Requests\Users\InvitationTableRequest;
use App\Services\Users\Invitations;
use App\Services\Users\Users;
use App\Support\AdminAccess;
use App\Support\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use JobMetric\PackageCore\Output\Response;

/** Render and manage administrative invitations and the guest claim form. */
final class InvitationController extends Controller
{
    /**
     * Render the invitation registry.
     *
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        Page::prepare('invitations');
        Page::addPlugin('datatable');
        $access = app(AdminAccess::class);
        $manage = $access->allows($request->user(), 'admin.invitations.manage')
            && $access->allows($request->user(), 'admin.users.manage');
        Page::addLocalize('accountList', [
            'data' => route('admin.invitations.data'),
            'labels' => __('invitations') + __('users'),
            'help' => __('invitations.help'), 'helpTitle' => __('users.help'),
            'columns' => ['email', 'role', 'status', 'date'],
            'manage' => $manage,
            'store' => route('admin.invitations.store'),
            'bulkCancel' => route('admin.invitations.bulk-cancel'),
        ]);

        return view('users.invitations', ['manage' => $manage]);
    }

    /**
     * Render the standard administrative invitation form.
     *
     * @param Users $users
     *
     * @return View
     */
    public function create(Users $users): View
    {
        Page::prepare('invite-user');
        Page::addLocalize('invitationForm', [
            'index' => route('admin.invitations.index'),
            'failed' => __('invitations.failed'),
        ]);

        return view('users.invite', ['roles' => $users->roleOptions()]);
    }

    /**
     * Fetch an invitation list page.
     *
     * @param InvitationTableRequest $request
     * @param Invitations $invitations
     *
     * @return JsonResponse
     */
    public function data(InvitationTableRequest $request, Invitations $invitations): JsonResponse
    {
        return $this->json($invitations->listing($request->validated()));
    }

    /**
     * Deliver a new invitation.
     *
     * @param InvitationRequest $request
     * @param Invitations $invitations
     *
     * @return JsonResponse
     */
    public function store(InvitationRequest $request, Invitations $invitations): JsonResponse
    {
        return $this->json($invitations->issue($request->user(), $request->validated()));
    }

    /**
     * Deliver a replacement invitation link.
     *
     * @param Request $request
     * @param int $invitation
     * @param Invitations $invitations
     *
     * @return JsonResponse
     */
    public function resend(Request $request, int $invitation, Invitations $invitations): JsonResponse
    {
        return $this->json($invitations->issue($request->user(), [], $invitation));
    }

    /**
     * Cancel an invitation.
     *
     * @param Request $request
     * @param int $invitation
     * @param Invitations $invitations
     *
     * @return JsonResponse
     */
    public function cancel(Request $request, int $invitation, Invitations $invitations): JsonResponse
    {
        return $this->json($invitations->cancel($request->user(), $invitation));
    }

    /**
     * Cancel a selection of unused invitations.
     *
     * @param CancelInvitationsRequest $request
     * @param Invitations $invitations
     *
     * @return JsonResponse
     */
    public function bulkCancel(CancelInvitationsRequest $request, Invitations $invitations): JsonResponse
    {
        return $this->json($invitations->cancelSelected($request->user(), $request->validated()));
    }

    /**
     * Render the guest account activation form for a valid invitation.
     *
     * @param string $token
     * @param Invitations $invitations
     *
     * @return View
     */
    public function claim(string $token, Invitations $invitations): View
    {
        abort_unless($invitations->available($token), 404);
        Page::prepare('auth', \App\Support\LocaleCatalog::resolve(session('auth_locale', 'fa')));

        return view('auth.accept-invitation', ['token' => $token]);
    }

    /**
     * Activate an account and send its holder to sign in.
     *
     * @param AcceptInvitationRequest $request
     * @param string $token
     * @param Invitations $invitations
     * @param Users $users
     *
     * @return RedirectResponse
     */
    public function accept(AcceptInvitationRequest $request, string $token, Invitations $invitations, Users $users): RedirectResponse
    {
        $result = $invitations->accept($token, $request->validated(), $users);

        return $result->ok ? redirect()->route('login')->with('status', $result->message) : back()->withErrors(['name' => $result->message]);
    }

    /**
     * Return an invitation service response.
     *
     * @param Response $result
     *
     * @return JsonResponse
     */
    private function json(Response $result): JsonResponse
    {
        return response()->json($result, $result->status);
    }
}
