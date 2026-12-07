<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PermissionController extends Controller
{
    public function index(Request $request)
    {
        $roles = Role::orderBy('id')->get();

        $selected = $request->input(
            'role',
            $roles->firstWhere('slug', 'mahasiswa')?->slug
                ?? $roles->first()?->slug
        );

        $request->merge([
            'role' => $selected,
        ]);

        $request->validate([
            'role' => [
                'required',
                Rule::in($roles->pluck('slug')->all()),
            ],
        ]);

        $role = $selected;
        $saved = app(RoleCatalog::class)->permissions($role);
        $defaults = config('cms.defaults.'.$role, []);
        $allowed = [];

        foreach (config('cms.permissions') as $key => $label) {
            $allowed[$key] = array_key_exists($key, $saved)
                ? (bool) $saved[$key]
                : (
                    in_array('*', $defaults, true)
                    || in_array($key, $defaults, true)
                );
        }

        $archived = Role::onlyTrashed()
            ->orderBy('name')
            ->get();

        return view(
            'cms.permissions',
            compact('roles', 'role', 'allowed', 'archived')
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'scope' => 'required|in:role',
            'role' => [
                'required',
                Rule::in(
                    array_keys(app(RoleCatalog::class)->options())
                ),
            ],
            'permissions' => 'nullable|array',
            'permissions.*' => 'required|in:allow,deny',
        ]);

        $entries = $data['permissions'] ?? [];

        foreach (array_keys($entries) as $key) {
            abort_unless(
                array_key_exists($key, config('cms.permissions')),
                422
            );
        }

        if (
            $data['role'] === 'admin'
            && ($entries['manage_permissions'] ?? 'deny') !== 'allow'
        ) {
            throw ValidationException::withMessages([
                'permissions' =>
                    'Role Admin harus tetap memiliki Kelola Hak Akses.',
            ]);
        }

        if (
            ($entries['read_all'] ?? '') === 'allow'
            && ($entries['read'] ?? '') !== 'allow'
        ) {
            throw ValidationException::withMessages([
                'permissions' =>
                    'Aktifkan Baca laporan sebelum Baca tanpa izin sementara.',
            ]);
        }

        if (
            ($entries['upload_direct'] ?? '') === 'allow'
            && ($entries['upload'] ?? '') !== 'allow'
        ) {
            throw ValidationException::withMessages([
                'permissions' =>
                    'Aktifkan Upload laporan sebelum Upload langsung.',
            ]);
        }

        DB::transaction(function () use ($data, $entries) {
            Role::where('slug', $data['role'])
                ->lockForUpdate()
                ->firstOrFail();

            foreach (config('cms.permissions') as $key => $label) {
                DB::table('role_permissions')->updateOrInsert(
                    [
                        'role' => $data['role'],
                        'permission' => $key,
                    ],
                    [
                        'allowed' =>
                            ($entries[$key] ?? 'deny') === 'allow',
                        'deleted_at' => null,
                        'deleted_batch_id' => null,
                    ]
                );
            }

            ActivityLog::record(
                'PERMISSIONS_UPDATED',
                'Izin role '.$data['role'].' diperbarui'
            );
        });

        app(RoleCatalog::class)->refresh();

        return back()->with(
            'success',
            'Izin seluruh anggota role diperbarui.'
        );
    }

    public function createRole(Request $request)
    {
        $request->merge([
            'slug' => strtolower(trim((string) $request->slug)),
        ]);

        $data = $request->validate([
            'slug' => [
                'required',
                'regex:/^[a-z][a-z0-9_]{0,31}$/',
                Rule::notIn([
                    'setup_admin',
                    'setup_disabled',
                ]),
                Rule::unique('cms_roles', 'slug'),
            ],
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('cms_roles', 'name'),
            ],
            'description' => 'nullable|string|max:500',
        ]);

        Role::create($data + [
            'is_protected' => false,
        ]);

        app(RoleCatalog::class)->refresh();

        ActivityLog::record(
            'CREATE_ROLE',
            'Role '.$data['slug'].' dibuat tanpa izin awal'
        );

        return redirect()
            ->route('permissions.index', [
                'role' => $data['slug'],
            ])
            ->with(
                'success',
                'Role dibuat. Pilih izin yang diperlukan, lalu simpan.'
            );
    }

    public function archiveRole(Request $request, $id)
    {
        DB::transaction(function () use ($id) {
            $role = Role::lockForUpdate()->findOrFail($id);

            abort_if(
                $role->is_protected,
                422,
                'Role inti ini tidak dapat diarsipkan.'
            );

            if (
                User::withTrashed()
                    ->where('role', $role->slug)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'role' =>
                        'Role masih digunakan anggota, termasuk akun arsip. '
                        .'Pindahkan role anggota terlebih dahulu.',
                ]);
            }

            DB::table('role_permissions')
                ->where('role', $role->slug)
                ->whereNull('deleted_at')
                ->update([
                    'deleted_at' => now(),
                ]);

            $role->delete();

            ActivityLog::record(
                'ARCHIVE_ROLE',
                'Role '.$role->slug.' diarsipkan'
            );
        });

        app(RoleCatalog::class)->refresh();

        return redirect()
            ->route('permissions.index')
            ->with('success', 'Role diarsipkan.');
    }

    public function restoreRole(Request $request, $id)
    {
        DB::transaction(function () use ($id) {
            $role = Role::onlyTrashed()
                ->lockForUpdate()
                ->findOrFail($id);

            $role->restore();

            foreach (config('cms.permissions') as $key => $label) {
                DB::table('role_permissions')->updateOrInsert(
                    [
                        'role' => $role->slug,
                        'permission' => $key,
                    ],
                    [
                        'allowed' => false,
                        'deleted_at' => null,
                        'deleted_batch_id' => null,
                    ]
                );
            }

            ActivityLog::record(
                'RESTORE_ROLE',
                'Role '.$role->slug.' dipulihkan tanpa izin'
            );
        });

        app(RoleCatalog::class)->refresh();

        return redirect()
            ->route('permissions.index')
            ->with(
                'success',
                'Role dipulihkan tanpa izin. Atur kembali izin role.'
            );
    }
}