<?php

namespace App\Http\Controllers;

use App\Models\SetupCleaningBatch;
use App\Services\SetupCleaning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SetupController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless($request->user()?->isSetupAdmin(), 404);
    }

    public function index(Request $request)
    {
        $this->guard($request);

        $labels = SetupCleaning::LABELS;
        $counts = [];

        foreach ($labels as $table => $label) {
            $counts[$table] = DB::table($table)
                ->whereNull('deleted_at')
                ->count();
        }

        $preview = SetupCleaningBatch::where(
            'user_id',
            $request->user()->id
        )
            ->where(
                'id',
                $request->session()->get('setup_preview', '')
            )
            ->where('status', 'preview')
            ->where('expires_at', '>', now())
            ->first();

        $batches = SetupCleaningBatch::whereIn(
            'status',
            ['archived', 'restored']
        )
            ->latest()
            ->paginate(10);

        return view(
            'cms.setup',
            compact('labels', 'counts', 'preview', 'batches')
        );
    }

    public function preview(Request $request, SetupCleaning $cleaning)
    {
        $this->guard($request);

        $keys = array_diff(
            array_keys(SetupCleaning::LABELS),
            ['user_permissions']
        );

        $data = $request->validate([
            'groups' => 'required|array|min:1',
            'groups.*' => ['required', Rule::in($keys)],
        ]);

        $items = $cleaning->plan(
            $data['groups'],
            $request->user()
        );

        $counts = array_map('count', $items);

        if (array_sum($counts) === 0) {
            return back()->withErrors([
                'groups' => 'Tidak ada data aktif dalam pilihan tersebut.',
            ]);
        }

        $batch = SetupCleaningBatch::create([
            'id' => (string) Str::uuid(),
            'user_id' => $request->user()->id,
            'items' => $items,
            'counts' => $counts,
            'expires_at' => now()->addMinutes(15),
        ]);

        $request->session()->put('setup_preview', $batch->id);

        return redirect()->route('setup.index')->with(
            'success',
            'Pratinjau siap. Belum ada data yang diarsipkan.'
        );
    }

    public function archive(
        Request $request,
        string $batch,
        SetupCleaning $cleaning
    ) {
        $this->guard($request);

        $request->validate([
            'confirmation' => [
                'required',
                Rule::in(['ARSIPKAN DATA TESTING']),
            ],
        ]);

        DB::transaction(function () use ($request, $batch, $cleaning) {
            $record = SetupCleaningBatch::whereKey($batch)
                ->lockForUpdate()
                ->firstOrFail();

            $cleaning->archive($record, $request->user());
        });

        $request->session()->forget('setup_preview');

        return redirect()->route('setup.index')->with(
            'success',
            'Data dipindahkan ke arsip. '
                .'Baris database dan PDF tetap disimpan.'
        );
    }

    public function restore(
        Request $request,
        string $batch,
        SetupCleaning $cleaning
    ) {
        $this->guard($request);

        $request->validate([
            'confirmation' => [
                'required',
                Rule::in(['PULIHKAN BATCH']),
            ],
        ]);

        DB::transaction(function () use ($batch, $cleaning) {
            $record = SetupCleaningBatch::whereKey($batch)
                ->lockForUpdate()
                ->firstOrFail();

            $cleaning->restore($record);
        });

        return redirect()->route('setup.index')->with(
            'success',
            'Batch dipulihkan. Masa berlaku izin '
                .'tetap mengikuti tanggal semula.'
        );
    }
}