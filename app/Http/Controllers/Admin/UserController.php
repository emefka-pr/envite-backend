<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetUserStatusRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Services\AuditLogService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService,
        protected AuditLogService $auditLogs
    ) {}

    public function index(): Response
    {
        $paginator = $this->userService->listAll()
            ->through(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'status' => $user->status,
                'created_at' => $user->created_at->format('Y-m-d'),
            ]);

        return Inertia::render('admin/users', [
            'users' => $paginator,
        ]);
    }

    public function update(UpdateUserRequest $request, int $id): RedirectResponse
    {
        $user = $this->userService->find($id);

        abort_unless($user !== null, 404);

        $old = ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => $user->role];
        $this->userService->update($user, $request->validated(), $request->user());
        $new = ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => $user->role];
        $this->auditLogs->record($request->user(), 'user.updated', $user->refresh(), $old, $new, $request);

        return back()->with('success', 'User updated successfully.');
    }

    public function setStatus(SetUserStatusRequest $request, int $id): RedirectResponse
    {
        $user = $this->userService->find($id);

        abort_unless($user !== null, 404);

        $old = ['status' => $user->status];
        $this->userService->setStatus($user, $request->validated('status'), $request->user());
        $this->auditLogs->record(
            $request->user(),
            'user.status_updated',
            $user->refresh(),
            $old,
            ['status' => $user->status],
            $request
        );

        return back()->with('success', 'User status updated.');
    }
}
