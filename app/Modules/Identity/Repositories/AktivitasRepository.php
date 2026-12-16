<?php

namespace App\Modules\Identity\Repositories;

use App\Models\Pengguna;
use App\Modules\Identity\Repositories\Contracts\AktivitasRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

class AktivitasRepository implements AktivitasRepositoryInterface
{
    private const USER_SORTS = [
        'name' => 'users.name',
        'email' => 'users.email',
        'logs_count' => 'aktivitas_pengguna.logs_count',
        'last_activity_at' => 'aktivitas_pengguna.last_activity_at',
    ];

    private const LOG_SORTS = [
        'event' => 'event',
        'subject_type' => 'subject_type',
        'created_at' => 'created_at',
    ];

    public function penggunaDenganAktivitas(
        array $filters,
        int $perPage = 10,
        bool $sertakanSuperadmin = false,
    ): LengthAwarePaginator {
        $search = $filters['q'] ?? $filters['search'] ?? null;
        $sort = $this->userSortColumn($filters['sort'] ?? null);
        $direction = $this->direction($filters['dir'] ?? 'desc');

        $aktivitas = Activity::query()
            ->selectRaw('causer_id, COUNT(*) as logs_count, MAX(created_at) as last_activity_at')
            ->where('causer_type', (new Pengguna)->getMorphClass())
            ->whereNotNull('causer_id');

        if (! $sertakanSuperadmin) {
            $this->kecualikanCauserSuperadmin($aktivitas);
        }

        $aktivitas->groupBy('causer_id');

        return Pengguna::query()
            ->joinSub(
                $aktivitas,
                'aktivitas_pengguna',
                fn (JoinClause $join) => $join->on('users.id', '=', 'aktivitas_pengguna.causer_id'),
            )
            ->select([
                'users.id',
                'users.name',
                'users.email',
                'users.foto',
                'aktivitas_pengguna.logs_count',
                'aktivitas_pengguna.last_activity_at',
            ])
            ->when(filled($search), function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('users.name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $direction)
            ->orderBy('users.name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function logAktivitas(
        array $filters,
        int $perPage = 25,
        bool $sertakanSuperadmin = false,
    ): LengthAwarePaginator {
        $search = $filters['q'] ?? $filters['search'] ?? null;
        $sort = $this->logSortColumn($filters['sort'] ?? null);
        $direction = $this->direction($filters['dir'] ?? 'desc');

        $query = Activity::query()
            ->select([
                'id',
                'description',
                'event',
                'subject_type',
                'subject_id',
                'properties',
                'causer_id',
                'created_at',
            ]);

        if (! $sertakanSuperadmin) {
            $this->kecualikanCauserSuperadmin($query);
        }

        return $query
            ->when(
                filled($filters['causer_id'] ?? null),
                fn ($query) => $query
                    ->where('causer_type', (new Pengguna)->getMorphClass())
                    ->where('causer_id', $filters['causer_id']),
            )
            ->when(
                filled($filters['event'] ?? null),
                fn ($query) => $query->where('event', $filters['event']),
            )
            ->when(
                filled($filters['subject_type'] ?? null),
                fn ($query) => $query->where('subject_type', $filters['subject_type']),
            )
            ->when(filled($search), function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('description', 'like', "%{$search}%")
                        ->orWhere('properties', 'like', "%{$search}%");
                });
            })
            ->when(
                filled($filters['tanggal_mulai'] ?? null),
                fn ($query) => $query->whereDate('created_at', '>=', $filters['tanggal_mulai']),
            )
            ->when(
                filled($filters['tanggal_selesai'] ?? null),
                fn ($query) => $query->whereDate('created_at', '<=', $filters['tanggal_selesai']),
            )
            ->orderBy($sort, $direction)
            ->when($sort !== 'created_at', fn ($query) => $query->orderByDesc('created_at'))
            ->paginate($perPage)
            ->withQueryString();
    }

    public function temukanPengguna(string $id): ?Pengguna
    {
        return Pengguna::query()->find($id);
    }

    /**
     * @return array<int, string>
     */
    public function daftarEvent(bool $sertakanSuperadmin = false): array
    {
        $query = Activity::query()
            ->select('event')
            ->whereNotNull('event')
            ->where('event', '!=', '')
            ->distinct()
            ->orderBy('event');

        if (! $sertakanSuperadmin) {
            $this->kecualikanCauserSuperadmin($query);
        }

        return $query->pluck('event')->filter()->values()->all();
    }

    /**
     * @return array<int, string>
     */
    public function daftarSubjectType(bool $sertakanSuperadmin = false): array
    {
        $query = Activity::query()
            ->select('subject_type')
            ->whereNotNull('subject_type')
            ->where('subject_type', '!=', '')
            ->distinct()
            ->orderBy('subject_type');

        if (! $sertakanSuperadmin) {
            $this->kecualikanCauserSuperadmin($query);
        }

        return $query->pluck('subject_type')->filter()->values()->all();
    }

    /**
     * @return Collection<int, Activity>
     */
    public function aktivitasTerbaru(int $batas = 6, bool $sertakanSuperadmin = false): Collection
    {
        $query = Activity::query()
            ->select(['id', 'description', 'event', 'causer_type', 'causer_id', 'created_at'])
            ->with(['causer' => fn ($causerQuery) => $causerQuery->select('id', 'name')])
            ->latest('created_at')
            ->limit($batas);

        if (! $sertakanSuperadmin) {
            $this->kecualikanCauserSuperadmin($query);
        }

        return $query->get();
    }

    public function hitungAktivitasSejak(Carbon $waktu): int
    {
        return Activity::query()
            ->where('created_at', '>=', $waktu)
            ->count();
    }

    private function kecualikanCauserSuperadmin(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->whereNull('causer_id')
                ->orWhereNotIn('causer_id', function ($subquery): void {
                    $subquery->select('model_has_roles.model_id')
                        ->from('model_has_roles')
                        ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                        ->where('roles.name', 'superadmin')
                        ->where('model_has_roles.model_type', (new Pengguna)->getMorphClass());
                });
        });
    }

    private function userSortColumn(?string $sort): string
    {
        return self::USER_SORTS[$sort] ?? self::USER_SORTS['last_activity_at'];
    }

    private function logSortColumn(?string $sort): string
    {
        return self::LOG_SORTS[$sort] ?? self::LOG_SORTS['created_at'];
    }

    private function direction(?string $direction): string
    {
        return $direction === 'asc' ? 'asc' : 'desc';
    }
}
