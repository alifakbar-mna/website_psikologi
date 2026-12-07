<?php

namespace App\Support;

use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RoleCatalog
{
    private ?array $roles = null;

    private ?array $permissions = null;

    public function refresh(): void
    {
        $this->roles = null;
        $this->permissions = null;

        config([
            'cms.roles' => $this->options(),
        ]);
    }

    public function options(): array
    {
        if ($this->roles !== null) {
            return $this->roles;
        }

        $roles = Schema::hasTable('cms_roles')
            ? Role::orderBy('id')->pluck('name', 'slug')->all()
            : config('cms.roles', []);

        foreach ($roles as $slug => $name) {
            $roles[$slug] = mb_strtoupper(
                trim((string) $name),
                'UTF-8'
            );
        }

        return $this->roles = $roles;
    }

    public function permissions(string $role): array
    {
        if ($this->permissions === null) {
            $this->permissions = DB::table('role_permissions')
                ->whereNull('deleted_at')
                ->get()
                ->groupBy('role')
                ->map(
                    fn ($rows) => $rows
                        ->pluck('allowed', 'permission')
                        ->all()
                )
                ->all();
        }

        return $this->permissions[$role] ?? [];
    }
}