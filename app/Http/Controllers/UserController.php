<?php

namespace App\Http\Controllers;

use App\Models\Pop;
use App\Models\Router;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin-only: manage admin and reseller accounts. */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_RESELLER])
            ->when($request->input('role'), fn ($q, $v) => $q->where('role', $v))
            ->when($request->input('q'), fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('email', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")))
            ->with(['routers'])
            ->withCount(['pops', 'subPops', 'routers', 'packages'])
            ->orderBy('role')->orderBy('name')
            ->paginate(25)->withQueryString();

        return view('users.index', [
            'users' => $users,
            'pops' => Pop::query()->orderBy('name')->get(),
            'routers' => Router::query()->with('pop')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $user = User::query()->create($data);
        $this->assignPops($user, $request->input('pop_ids', []));
        $this->assignRouters($user, $request->input('router_ids', []));

        $extra = $user->isReseller() && $user->routers()->count()
            ? ' MikroTik: '.$user->routers()->pluck('name')->implode(', ').'.'
            : '';

        return back()->with('success', "User {$user->name} created ({$user->roleLabel()}).".$extra);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);
        $data = $this->validated($request, $user);
        if (($data['password'] ?? '') === '') {
            unset($data['password']);
        }
        if ($user->isAdmin() && ($data['role'] ?? '') !== User::ROLE_ADMIN && User::query()->where('role', User::ROLE_ADMIN)->count() <= 1) {
            return back()->with('error', 'Cannot demote the last admin.');
        }
        if ($user->id === $request->user()->id && ($data['role'] ?? '') !== User::ROLE_ADMIN) {
            return back()->with('error', 'You cannot change your own role.');
        }
        $user->update($data);
        if ($request->has('pop_ids')) {
            $this->assignPops($user->fresh(), $request->input('pop_ids', []));
        }
        if ($request->has('router_ids') || $user->fresh()->isReseller()) {
            $this->assignRouters($user->fresh(), $request->input('router_ids', []));
        }

        return back()->with('success', 'User updated.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot deactivate yourself.');
        }
        if ($user->isAdmin() && $user->is_active && User::query()->where('role', User::ROLE_ADMIN)->where('is_active', true)->count() <= 1) {
            return back()->with('error', 'Cannot deactivate the last active admin.');
        }
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->name.' '.($user->is_active ? 'activated' : 'deactivated').'.');
    }

    /** JSON: MikroTik routers assigned to this reseller (package form cascade). */
    public function routers(User $user): JsonResponse
    {
        abort_unless($user->isReseller(), 404);

        $routers = $user->routers()
            ->where('routers.is_active', true)
            ->orderBy('routers.name')
            ->get(['routers.id', 'routers.name', 'routers.host']);

        return response()->json([
            'ok' => true,
            'routers' => $routers->map(fn (Router $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'host' => $r->host,
                'label' => $r->name.' ('.$r->host.')',
            ])->values(),
        ]);
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_RESELLER])],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
            'pop_ids' => ['nullable', 'array'],
            'pop_ids.*' => ['integer', 'exists:pops,id'],
            'router_ids' => ['nullable', 'array'],
            'router_ids.*' => ['integer', 'exists:routers,id'],
            'is_active' => ['nullable', 'boolean'],
            'revenue_share' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'reseller_model' => ['nullable', Rule::in(['mac', 'bandwidth'])],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        unset($data['pop_ids'], $data['router_ids']);

        return $data;
    }

    private function assignPops(User $user, array $popIds): void
    {
        $popIds = array_map('intval', $popIds);
        if ($user->isReseller()) {
            Pop::query()->where('sub_manager_id', $user->id)->whereNotIn('id', $popIds)->update(['sub_manager_id' => null]);
            if ($popIds) {
                Pop::query()->whereIn('id', $popIds)->update(['sub_manager_id' => $user->id]);
            }
        }
        if ($user->isAdmin() && $popIds) {
            Pop::query()->whereIn('id', $popIds)->update(['manager_id' => $user->id]);
        }
    }

    private function assignRouters(User $user, array $routerIds): void
    {
        if (! $user->isReseller()) {
            $user->routers()->detach();

            return;
        }
        $user->routers()->sync(array_map('intval', $routerIds));
    }
}
