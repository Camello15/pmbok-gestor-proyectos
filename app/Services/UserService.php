<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use DomainException;

/**
 * Gestión de usuarios por el Superadmin (spec 002).
 */
class UserService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array{name: string, email: string, password: string, role: string}  $data
     */
    public function create(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'],
            'role' => $data['role'],
            'active' => true,
        ]);

        $this->audit->record('usuario.creado', $user, [], [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'active' => true,
        ]);

        return $user;
    }

    public function changeRole(User $user, Role $role, User $actor): User
    {
        if ($user->is($actor) && $role !== Role::Superadmin) {
            throw new DomainException('No puede quitarse a sí mismo el rol de Superadmin.');
        }
        $this->ensureNotLastSuperadmin($user, $role !== Role::Superadmin);

        $old = $user->role;
        $user->role = $role;
        $user->save();

        $this->audit->record('usuario.rol_cambiado', $user, ['role' => $old], ['role' => $role]);

        return $user;
    }

    public function setActive(User $user, bool $active, User $actor): User
    {
        if ($user->is($actor) && ! $active) {
            throw new DomainException('No puede desactivar su propia cuenta.');
        }
        $this->ensureNotLastSuperadmin($user, ! $active);

        $old = $user->active;
        $user->active = $active;
        $user->save();

        $this->audit->record($active ? 'usuario.activado' : 'usuario.desactivado', $user, ['active' => $old], ['active' => $active]);

        return $user;
    }

    private function ensureNotLastSuperadmin(User $user, bool $losesSuperadmin): void
    {
        if (! $losesSuperadmin || ! $user->isSuperadmin()) {
            return;
        }

        $others = User::where('role', Role::Superadmin->value)
            ->where('active', true)
            ->where('_id', '!=', $user->getKey())
            ->count();

        if ($others === 0) {
            throw new DomainException('Debe existir al menos un Superadmin activo.');
        }
    }
}
