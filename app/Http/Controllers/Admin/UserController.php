<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetUserStatusRequest;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    public function index(): Response
    {
        $paginator = $this->userService->listCustomers()
            ->through(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => $user->status,
                'created_at' => $user->created_at->format('Y-m-d'),
            ]);

        return Inertia::render('admin/users', [
            'users' => $paginator,
        ]);
    }

    public function setStatus(SetUserStatusRequest $request, int $id): RedirectResponse
    {
        $user = $this->userService->find($id);

        abort_unless($user !== null, 404);

        $this->userService->setStatus($user, $request->validated('status'));

        return back()->with('success', 'Customer status updated.');
    }
}
