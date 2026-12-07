<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public const METRICS = [
        'visitor' => [
            'Visitor unik',
            'Jumlah akun berbeda pada log VISIT aktif, termasuk akun pengelola.',
        ],
        'visits' => [
            'Kunjungan',
            'Jumlah log VISIT aktif. Kunjungan baru dicatat setelah jeda halaman HTML lebih dari 30 menit.',
        ],
        'reads' => [
            'Akses dokumen',
            'Jumlah log READ_DOCUMENT aktif. Pembukaan ulang tercatat sebagai akses baru.',
        ],
        'documents' => [
            'Dokumen terbit',
            'Laporan aktif yang diterima, terbuka, dan kategorinya tidak disembunyikan atau diarsipkan.',
        ],
        'pending' => [
            'Menunggu review',
            'Laporan aktif dengan status Menunggu review. Buka Review Upload untuk memprosesnya.',
        ],
    ];

    public function index(Request $request)
    {
        $request->merge([
            'start' => $request->input('start')
                ?: now()->subDays(29)->format('Y-m-d'),

            'end' => $request->input('end')
                ?: now()->format('Y-m-d'),
        ]);

        $data = $request->validate([
            'start' =>
                'required|date_format:Y-m-d|after_or_equal:1901-01-01',

            'end' =>
                'required|date_format:Y-m-d'
                .'|after_or_equal:start|before_or_equal:today',
        ]);

        $from = CarbonImmutable::parse(
            $data['start'],
            config('app.timezone')
        )->startOfDay();

        $to = CarbonImmutable::parse(
            $data['end'],
            config('app.timezone')
        )->endOfDay();

        if (! $request->ajax()) {
            $key = 'cms_visit_'.$request->user()->id;

            if (
                ! $request->session()->has($key)
                || $request->session()->get($key)
                    < now()->subMinutes(30)->timestamp
            ) {
                ActivityLog::record(
                    'VISIT',
                    'Kunjungan aplikasi'
                );
            }

            $request->session()->put(
                $key,
                now()->timestamp
            );
        }

        $stats = [
            'visitor' => ActivityLog::where('action', 'VISIT')
                ->whereNotNull('user_id')
                ->distinct()
                ->count('user_id'),

            'visits' => ActivityLog::where('action', 'VISIT')
                ->count(),

            'reads' => ActivityLog::where(
                'action',
                'READ_DOCUMENT'
            )->count(),

            'documents' => Document::published()->count(),

            'pending' => Document::where(
                'review_status',
                'pending'
            )->count(),
        ];

        $days = (int) $from->diffInDays(
            $to->startOfDay()
        ) + 1;

        $unit = $days <= 31
            ? 'day'
            : (
                $days <= 180
                    ? 'week'
                    : ($days <= 1096 ? 'month' : 'year')
            );

        $unitLabel = [
            'day' => 'Harian',
            'week' => 'Mingguan',
            'month' => 'Bulanan',
            'year' => 'Tahunan',
        ][$unit];

        $daily = ActivityLog::where('action', 'VISIT')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw(
                'DATE(created_at) as day, COUNT(*) as total'
            )
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'day');

        $totals = [];

        foreach ($daily as $day => $total) {
            $key = $this->bucket(
                CarbonImmutable::parse(
                    $day,
                    config('app.timezone')
                ),
                $unit
            )->format('Y-m-d');

            $totals[$key] = ($totals[$key] ?? 0)
                + (int) $total;
        }

        $trend = [];

        for (
            $cursor = $this->bucket($from, $unit);
            $cursor->lessThanOrEqualTo($to);
            $cursor = $cursor->addUnit($unit)
        ) {
            $last = $cursor->addUnit($unit)->subDay();

            $first = $cursor->lessThan($from)
                ? $from
                : $cursor;

            if ($last->greaterThan($to)) {
                $last = $to;
            }

            $label = match ($unit) {
                'day' => [
                    $first->format('d'),
                    $first->format('M'),
                ],

                'week' => [
                    $first->format('d M'),
                    $last->format('d M'),
                ],

                'month' => [
                    $cursor->format('M'),
                    $cursor->format('Y'),
                ],

                default => [
                    $cursor->format('Y'),
                    '',
                ],
            };

            $trend[] = [
                'label' => $label,

                'range' => $first->format('d M Y')
                    .' – '.$last->format('d M Y'),

                'total' => $totals[
                    $cursor->format('Y-m-d')
                ] ?? 0,
            ];
        }

        $top = ActivityLog::where(
            'action',
            'READ_DOCUMENT'
        )
            ->whereNotNull('document_id')
            ->selectRaw(
                'document_id, COUNT(*) as total'
            )
            ->groupBy('document_id')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $titles = Document::withTrashed()
            ->whereIn('id', $top->pluck('document_id'))
            ->pluck('title', 'id');

        $cases = Document::published()
            ->selectRaw('case_type, COUNT(*) as total')
            ->groupBy('case_type')
            ->get();

        return view('admin-dashboard', compact(
            'stats',
            'trend',
            'unitLabel',
            'from',
            'to',
            'top',
            'titles',
            'cases'
        ));
    }

    public function details(Request $request, string $metric)
    {
        abort_unless(
            isset(self::METRICS[$metric])
                && $metric !== 'pending',
            404
        );

        if ($metric === 'documents') {
            $records = Document::published()
                ->with('category')
                ->latest()
                ->paginate(15);

            $columns = [
                'Judul',
                'Kategori',
                'Tahun',
            ];

            $rows = $records->getCollection()->map(
                fn ($doc) => [
                    $doc->title,
                    $doc->category?->name ?? '—',
                    $doc->tahun,
                ]
            );
        } elseif ($metric === 'visitor') {
            $records = ActivityLog::where('action', 'VISIT')
                ->whereNotNull('user_id')
                ->selectRaw(
                    'user_id, COUNT(*) as total, '
                    .'MAX(created_at) as last_visit'
                )
                ->groupBy('user_id')
                ->orderByDesc('last_visit')
                ->paginate(15);

            $users = User::withTrashed()
                ->whereIn(
                    'id',
                    $records->pluck('user_id')
                )
                ->get()
                ->keyBy('id');

            $columns = [
                'Akun',
                'Kunjungan',
                'Terakhir',
            ];

            $rows = $records->getCollection()->map(
                fn ($row) => [
                    $users->get($row->user_id)?->name
                        ?? 'Akun tidak tersedia',
                    $row->total,
                    $row->last_visit,
                ]
            );
        } else {
            $records = ActivityLog::with('user')
                ->where(
                    'action',
                    $metric === 'reads'
                        ? 'READ_DOCUMENT'
                        : 'VISIT'
                )
                ->latest()
                ->paginate(15);

            $titles = Document::withTrashed()
                ->whereIn(
                    'id',
                    $records->pluck('document_id')->filter()
                )
                ->pluck('title', 'id');

            $columns = $metric === 'reads'
                ? ['Waktu', 'Akun', 'Laporan']
                : ['Waktu', 'Akun'];

            $rows = $records->getCollection()->map(
                function ($row) use ($metric, $titles) {
                    $values = [
                        $row->created_at->format(
                            'd M Y H:i:s'
                        ),
                        $row->user?->name
                            ?? 'Akun tidak tersedia',
                    ];

                    if ($metric === 'reads') {
                        $values[] = $titles[
                            $row->document_id
                        ] ?? 'Dokumen tidak tersedia';
                    }

                    return $values;
                }
            );
        }

        $definition = self::METRICS[$metric][1];

        return view('cms.dashboard-details', compact(
            'records',
            'columns',
            'rows',
            'definition'
        ));
    }

    private function bucket(
        CarbonImmutable $date,
        string $unit
    ): CarbonImmutable {
        return match ($unit) {
            'week' => $date->startOfWeek(),
            'month' => $date->startOfMonth(),
            'year' => $date->startOfYear(),
            default => $date->startOfDay(),
        };
    }

    public function activityLogs()
    {
        $logs = ActivityLog::with('user')
            ->latest()
            ->paginate(20);

        return view(
            'admin-activity-logs',
            compact('logs')
        );
    }
}