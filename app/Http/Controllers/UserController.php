<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public static function rules(?int $id = null): array
    {
        return [
            'name' => 'required|string|max:255',

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($id),
            ],

            'role' => [
                'required',
                Rule::in(
                    array_keys(app(RoleCatalog::class)->options())
                ),
            ],

            'angkatan' => 'nullable|integer|between:1901,'.date('Y'),
        ];
    }

    public static function normalizeAngkatan(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        if (in_array($text, ['', '-', '–', '—'], true)) {
            return null;
        }

        if (is_numeric($text)) {
            $number = (float) $text;

            if (
                is_finite($number)
                && floor($number) === $number
                && $number >= 1901
                && $number <= (int) date('Y')
            ) {
                return (int) $number;
            }
        }

        return $text;
    }

    public static function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',

            'email.required' => 'Email Google wajib diisi.',
            'email.email' => 'Format Email Google tidak valid.',
            'email.unique' =>
                'Email sudah terdaftar, termasuk pada akun yang diarsipkan. '
                .'Pulihkan akun tersebut jika ingin digunakan kembali.',

            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role tidak tersedia.',

            'angkatan.integer' =>
                'Angkatan harus berupa tahun bulat atau dikosongkan.',

            'angkatan.between' =>
                'Angkatan harus antara 1901 dan '.date('Y').'.',
        ];
    }

    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
        ]);

        $search = trim((string) $request->input('search', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('role', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin-users', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        abort_unless(
            $request->user()->permits('manage_permissions')
                || in_array(
                    $data['role'],
                    ['mahasiswa', 'asdos'],
                    true
                ),
            403
        );

        DB::transaction(function () use ($data) {
            Role::where('slug', $data['role'])
                ->lockForUpdate()
                ->firstOrFail();

            User::create($data + [
                'is_registered_by_admin' => true,
            ]);
        });

        ActivityLog::record(
            'CREATE_USER',
            'Anggota ditambahkan'
        );

        return back()->with('success', 'Anggota ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $data = $this->validated($request, (int) $id);

        DB::transaction(function () use ($request, $id, $data) {
            User::where('role', 'admin')
                ->lockForUpdate()
                ->get();

            $user = User::lockForUpdate()->findOrFail($id);

            abort_if(
                in_array(
                    $user->role,
                    ['setup_admin', 'setup_disabled'],
                    true
                ),
                422,
                'Kelola akun testing melalui perintah cms:setup-admin.'
            );

            $basic = in_array(
                $user->role,
                ['mahasiswa', 'asdos'],
                true
            ) && in_array(
                $data['role'],
                ['mahasiswa', 'asdos'],
                true
            );

            abort_unless(
                $request->user()->permits('manage_permissions')
                    || $basic,
                403
            );

            Role::where('slug', $data['role'])
                ->lockForUpdate()
                ->firstOrFail();

            $user->update($data);

            $this->requireAdministrator();

            ActivityLog::record(
                'UPDATE_USER',
                'Anggota diperbarui'
            );
        });

        return back()->with('success', 'Anggota diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        abort_if(
            (int) $id === $request->user()->id,
            422,
            'Tidak dapat mengarsipkan akun sendiri.'
        );

        DB::transaction(function () use ($request, $id) {
            User::where('role', 'admin')
                ->lockForUpdate()
                ->get();

            $user = User::lockForUpdate()->findOrFail($id);

            abort_if(
                in_array(
                    $user->role,
                    ['setup_admin', 'setup_disabled'],
                    true
                ),
                422,
                'Kelola akun testing melalui perintah cms:setup-admin.'
            );

            abort_unless(
                $request->user()->permits('manage_permissions')
                    || in_array(
                        $user->role,
                        ['mahasiswa', 'asdos'],
                        true
                    ),
                403
            );

            $user->delete();

            $this->requireAdministrator();

            ActivityLog::record(
                'DELETE_USER',
                'Anggota diarsipkan; laporan dan jejak audit tetap disimpan'
            );
        });

        return back()->with(
            'success',
            'Anggota diarsipkan dan tidak dapat login.'
        );
    }

    private function validated(
        Request $request,
        ?int $id = null
    ): array {
        $request->merge([
            'email' => strtolower(trim((string) $request->email)),

            'angkatan' => self::normalizeAngkatan(
                $request->input('angkatan')
            ),
        ]);

        return $request->validate(
            self::rules($id),
            self::messages()
        );
    }

    private function requireAdministrator(): void
    {
        $hasAdministrator = User::where('role', 'admin')
            ->get()
            ->contains(
                fn ($admin) => $admin->permits('manage_permissions')
            );

        abort_unless(
            $hasAdministrator,
            422,
            'Minimal satu admin pengelola hak akses harus tersisa.'
        );
    }
}