<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\BulkRequest;
use App\Http\Requests\Users\BulkRoleRequest;
use App\Http\Requests\Users\HandoffRequest;
use App\Http\Requests\Users\HandoffListRequest;
use App\Http\Requests\Users\HistoryRequest;
use App\Http\Requests\Users\RecoverAccountRequest;
use App\Http\Requests\Users\TableRequest;
use App\Http\Requests\Users\UserRequest;
use App\Services\Users\Users;
use App\Services\Users\AccountRecovery;
use App\Services\Users\BulkRoles;
use App\Services\Users\ContentHandoff;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\Page;
use App\Support\Permissions\PermissionTreePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use JobMetric\Domi\Exceptions\SetPluginNotFoundException;
use JobMetric\Domi\Facades\Domi;
use JobMetric\PackageCore\Output\Response;
use JobMetric\Rolix\Facades\Permission;
use Throwable;

/**
 * Present user pages and map validated administration requests to the user service.
 */
class UserController extends Controller
{
    /**
     * Resolve the user aggregate service.
     *
     * @param Users $users
     *
     * @return void
     */
    public function __construct(private readonly Users $users)
    {
    }

    /**
     * Render the empty server-side user table shell.
     *
     * @return View
     * @throws SetPluginNotFoundException
     */
    public function index(): View
    {
        $this->prepare();
        Domi::setPlugins(['jquery', 'datatable']);

        $access = app(AdminAccess::class);
        $canChangeRoles = $access->allows(auth()->user(), 'admin.users.manage') && $access->allows(auth()->user(), 'admin.users.bulk_roles');

        return view('users.index', ['bulkRoleOptions' => $canChangeRoles ? $this->users->roleOptions() : null]);
    }

    /**
     * Return a validated server-side table page.
     *
     * @param TableRequest $request
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function data(TableRequest $request): JsonResponse
    {
        return response()->json($this->users->table($request->validated()));
    }

    /**
     * Render a blank user form.
     *
     * @return View
     * @throws SetPluginNotFoundException
     */
    public function create(): View
    {
        $this->prepare();

        return view('users.form', [
            'record'   => null,
            'readonly' => false,
            'roles'    => $this->users->roleOptions(),
        ]);
    }

    /**
     * Open the unified user profile in editing mode from a legacy URL.
     *
     * @param int $user
     *
     * @return RedirectResponse
     */
    public function edit(int $user): RedirectResponse
    {
        return redirect()->route('admin.users.show', ['user' => $user, 'edit' => 1]);
    }

    /**
     * Render the profile and authorized inline editing controls.
     *
     * @param int $user
     *
     * @return View
     * @throws SetPluginNotFoundException
     */
    public function show(int $user): View
    {
        $this->prepare($user);
        $record = $this->users->record($user);
        $access = app(AdminAccess::class);
        $actor = auth()->user();
        $activity = $access->allows($actor, 'admin.account_activity')
            ? app(\App\Services\Users\AccountActivity::class)->listing([], $record)->data['data']
            : null;
        $handoff = $access->allows($actor, 'admin.users.manage') && $access->allows($actor, 'admin.users.handoff')
            ? app(ContentHandoff::class)->preview($record, $actor) : null;
        $showPermissions = $access->allows($actor, 'admin.users.access_report');

        return view('users.form', [
            'record'   => $record,
            'readonly' => true,
            'canEdit' => $access->allows($actor, 'admin.users.manage'),
            'roles'    => $this->users->roleOptions(),
            'activity' => $activity,
            'emailHistory' => $access->allows($actor, 'admin.users.email_history')
                ? app(\App\Services\Users\EmailHistory::class)->listing(['length' => 5], $record)->data['data']
                : null,
            'invitation' => $access->allows($actor, 'admin.invitations.view')
                ? app(\App\Services\Users\Invitations::class)->forAccount($record) : null,
            'effectivePermissions' => $showPermissions ? $access->explain($record) : null,
            'permissionTree' => $showPermissions
                ? app(PermissionTreePresenter::class)->present(Permission::getPermissionTreeForType('system')) : [],
            'handoff' => $handoff,
            'handoffRecipients' => $handoff && $handoff['count']
                ? User::query()->where('status', true)->whereKeyNot($record->id)->orderBy('name')->get(['id', 'name']) : [],
            'canRecover' => $access->allows($actor, 'admin.users.recovery')
                && (!$access->allows($record, 'admin') || $access->allows($actor, 'admin')),
        ]);
    }

    /**
     * Transfer editorial responsibilities to the selected account.
     *
     * @param HandoffRequest $request
     * @param User $user
     * @param ContentHandoff $handoff
     *
     * @return JsonResponse
     */
    public function handoff(HandoffRequest $request, User $user, ContentHandoff $handoff): JsonResponse
    {
        return $this->mutation($handoff->transfer($user, $request->user(), $request->validated()));
    }

    /**
     * List manageable content for the account handoff picker.
     *
     * @param HandoffListRequest $request
     * @param User $user
     * @param ContentHandoff $handoff
     *
     * @return JsonResponse
     */
    public function handoffData(HandoffListRequest $request, User $user, ContentHandoff $handoff): JsonResponse
    {
        return $this->mutation($handoff->listing($user, $request->user(), $request->validated()));
    }

    /**
     * Preview or apply a role change across the selected users.
     *
     * @param BulkRoleRequest $request
     * @param BulkRoles $roles
     *
     * @return JsonResponse
     */
    public function bulkRoles(BulkRoleRequest $request, BulkRoles $roles): JsonResponse
    {
        return $this->mutation($roles->apply($request->validated(), $request->user()));
    }

    /**
     * Apply the explicitly selected account recovery operation.
     *
     * @param RecoverAccountRequest $request
     * @param User $user
     * @param AccountRecovery $recovery
     *
     * @return JsonResponse
     */
    public function recover(RecoverAccountRequest $request, User $user, AccountRecovery $recovery): JsonResponse
    {
        return $this->mutation($recovery->perform($user, $request->user(), $request->validated()));
    }

    /**
     * Create a user from validated form values.
     *
     * @param UserRequest $request
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(UserRequest $request): JsonResponse
    {
        return $this->mutation($this->users->saveRecord($request->validated(), null, (int) $request->user()->id));
    }

    /**
     * Persist edits to an existing user.
     *
     * @param UserRequest $request
     * @param int $user
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UserRequest $request, int $user): JsonResponse
    {
        return $this->mutation($this->users->saveRecord($request->validated(), $user, (int) $request->user()->id));
    }

    /**
     * Apply a validated user selection operation.
     *
     * @param BulkRequest $request
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function bulk(BulkRequest $request): JsonResponse
    {
        return $this->mutation($this->users->bulk($request->validated(), (int) $request->user()->id));
    }

    /**
     * Return validated history pagination for an authenticated reader.
     *
     * @param HistoryRequest $request
     * @param int $user
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function history(HistoryRequest $request, int $user): JsonResponse
    {
        return response()->json($this->users->history($user, $request->validated()));
    }

    /**
     * Add mutation status and the renewed CSRF token to a JSON response.
     *
     * @param Response $result
     *
     * @return JsonResponse
     */
    private function mutation(Response $result): JsonResponse
    {
        return response()->json($result, $result->status)->header('X-CSRF-TOKEN', csrf_token());
    }

    /**
     * Publish translated labels, routes and toolbar keys through Domi.
     *
     * @param int|null $user
     *
     * @return void
     * @throws SetPluginNotFoundException
     */
    private function prepare(?int $user = null): void
    {
        Page::prepare('users');
        Page::addLocalize('users', trans('users'));
        Page::addLocalize('crudHelp', trans('crud.help_sections'));
        $access = app(AdminAccess::class);
        $bulkRoles = $access->allows(auth()->user(), 'admin.users.bulk_roles') && $access->allows(auth()->user(), 'admin.users.manage');
        Page::addLocalize('userRoutes', [
            'index' => route('admin.users.index'),
            'data'  => route('admin.users.data'),
            'bulk'  => route('admin.users.bulk'),
            'bulkRoles' => $bulkRoles ? route('admin.users.bulk-roles') : null,
        ]);
        Page::addLocalize('userToolbar', [
            'list' => ['activate', 'deactivate', 'delete', ...($bulkRoles ? ['bulk_roles'] : []), 'help'],
            'form' => ['new', 'close'],
        ]);
        Page::addLocalize('userAccess', [
            'manage' => app(AdminAccess::class)->allows(auth()->user(), 'admin.users.manage'),
        ]);
        if ($user !== null && app(AdminAccess::class)->allows(auth()->user(), 'admin.user_sessions.view')) {
            Page::addLocalize('userSessions', [
                'url' => route('admin.users.sessions.index', $user),
                'enableUrl' => app(AdminAccess::class)->allows(auth()->user(), 'admin.settings.session_storage')
                    ? route('admin.users.session-storage.enable') : null,
                'labels' => __('account-activity'),
            ]);
        }
        if ($user !== null && app(AdminAccess::class)->allows(auth()->user(), 'admin.users.recovery')) {
            Page::addLocalize('userRecovery', ['url' => route('admin.users.recover', $user)]);
        }
        if ($user !== null && app(AdminAccess::class)->allows(auth()->user(), 'admin.users.handoff')) {
            Page::addLocalize('userHandoff', [
                'url' => route('admin.users.handoff', $user),
                'data' => route('admin.users.handoff.data', $user),
            ]);
        }
    }

}
