<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->query('role'), fn ($q, $r) => $q->where('role', $r))
            ->when($request->query('q'), function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => Role::cases()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => Role::cases()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password', 'company', 'phone']));
        $user->role = Role::from($request->validated('role'));
        $user->is_active = $request->boolean('is_active');
        $user->save();
        $this->audit->log('user.created', $user, null, ['email' => $user->email, 'role' => $user->role->value]);

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user, 'roles' => Role::cases()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email', 'company', 'phone']);
        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }
        $isSelf = $user->is($request->user());
        $old = ['role' => $user->role->value, 'is_active' => $user->is_active];

        $user->fill($data);
        // An admin cannot demote or deactivate their own account (avoids lock-out).
        $user->role = $isSelf ? $user->role : Role::from($request->validated('role'));
        $user->is_active = $isSelf ? true : $request->boolean('is_active');
        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }
        $this->audit->log('user.updated', $user, $old, ['role' => $user->role->value, 'is_active' => $user->is_active]);

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }
        if ($user->shipments()->withTrashed()->exists()) {
            return back()->withErrors(['user' => 'This user owns shipments. Deactivate the account instead of deleting it.']);
        }

        $this->audit->log('user.deleted', $user, ['email' => $user->email], null);
        $user->tokens()->delete();
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }
}
