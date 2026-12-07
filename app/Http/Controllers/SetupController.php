<?php

namespace App\Http\Controllers;

use App\Services\SetupCleaning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SetupController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless(
            $request->user()?->isSetupAdmin(),
            404
        );
    }

    public function index(
        Request $request,
        SetupCleaning $cleaning
    ) {
        $this->guard($request);

        $summary = $cleaning->summary($request->user());

        $maintenance = app()->isDownForMaintenance();

        return view(
            'cms.setup',
            compact('summary', 'maintenance')
        );
    }

    public function clean(
        Request $request,
        SetupCleaning $cleaning
    ) {
        $this->guard($request);

        $request->validate([
            'confirmation' => [
                'required',
                Rule::in(['HAPUS SEMUA DATA']),
            ],
            'acknowledgement' => 'accepted',
        ]);

        try {
            $cleaning->clean($request->user());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Cleaning belum selesai. '
                    .'Sebagian data mungkin sudah terhapus. '
                    .'Periksa log Laravel, perbaiki penyebabnya, '
                    .'lalu jalankan ulang.'
            );
        }

        $actor = $request->user()->fresh();

        $request->session()->invalidate();

        Auth::login($actor);

        $request->session()->regenerateToken();

        return redirect()
            ->route('setup.index')
            ->with(
                'success',
                'Hard cleaning selesai. '
                    .'Semua data CMS dibersihkan; '
                    .'akun super admin ini tetap ada. '
                    .'Role bawaan disiapkan kembali. '
                    .'Jalankan php artisan up untuk membuka aplikasi.'
            );
    }
}