<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\EntrepriseCac;
use App\Models\Filiale;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): Response
    {
        abort_unless(auth()->user()->hasRole('admin_it'), 403);

        $search = request('search', '');

        $query = User::with(['roles', 'entrepriseCac', 'filiales'])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($q2) use ($search) {
                    $q2->where('nom', 'like', "%{$search}%")
                       ->orWhere('prenom', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                });
            });

        return Inertia::render('Admin/Users/Index', [
            'filters' => ['search' => $search],
            'users'   => $query->paginate(20)->withQueryString()->through(fn($u) => [
                'id'                => $u->id,
                'nom'               => $u->nom,
                'prenom'            => $u->prenom,
                'full_name'         => $u->full_name,
                'email'             => $u->email,
                'telephone'         => $u->telephone,
                'type_compte'       => $u->type_compte,
                'statut'            => $u->statut_compte,
                'roles'             => $u->getRoleNames(),
                'permissions'       => $u->getDirectPermissions()->pluck('name'),
                'id_entreprise_cac' => $u->id_entreprise_cac,
                'entreprise_cac'    => $u->entrepriseCac?->raison_sociale,
                'filiale_ids'       => $u->filiales->pluck('id_filiale'),
            ]),
            'options' => [
                'roles' => Role::with('permissions')->orderBy('name')->get()->map(fn($r) => [
                    'value'       => $r->name,
                    'label'       => $r->name,
                    'permissions' => $r->permissions->pluck('name'),
                ]),
                'permissions' => Permission::orderBy('name')->get(['name'])->map(fn($p) => [
                    'value'  => $p->name,
                    'prefix' => explode('.', $p->name)[0],
                ]),
                'cabinets' => EntrepriseCac::active()->orderBy('raison_sociale')->get()
                    ->map(fn($e) => ['value' => $e->id_entreprise_cac, 'label' => $e->raison_sociale]),
                'filiales' => Filiale::with('pays')->orderBy('nom_filiale')->get()
                    ->map(fn($f) => ['value' => $f->id_filiale, 'label' => $f->nom_filiale . ' (' . $f->pays->libelle . ')']),
            ],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $roles = $data['roles'];
        $filialeIds = $data['filiale_ids'] ?? [];
        unset($data['roles'], $data['filiale_ids']);

        $data['password'] = Hash::make($data['password']);

        $user = User::create($data);
        $user->assignRole($roles);

        if (! empty($filialeIds)) {
            $user->filiales()->sync($filialeIds);
        }

        return back()->with('success', 'Utilisateur créé avec succès.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $roles       = $data['roles'];
        $filialeIds  = $data['filiale_ids'] ?? [];
        $permissions = $data['permissions'] ?? [];
        unset($data['roles'], $data['filiale_ids'], $data['permissions']);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);
        $user->syncRoles($roles);
        $user->syncPermissions($permissions);
        $user->filiales()->sync($filialeIds);

        return back()->with('success', 'Utilisateur mis à jour.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        $user->delete();
        return back()->with('success', 'Utilisateur supprimé.');
    }

    public function suspend(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Vous ne pouvez pas suspendre votre propre compte.');
        }

        $user->update([
            'statut_compte' => $user->statut_compte === 'actif' ? 'suspendu' : 'actif',
        ]);

        return back()->with('success', 'Statut du compte modifié.');
    }
}