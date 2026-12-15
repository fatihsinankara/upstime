<?php

namespace App\Services\StatusPage;

use App\Enums\IncidentImpact;
use App\Enums\MonitorStatus;
use App\Models\DailyStat;
use App\Models\Group;
use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\Monitor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Read model of the public status page. Only ever exposes public data:
 * active + public monitors in visible groups (or ungrouped), public incidents and maintenances.
 */
class StatusPageQuery
{
    public function historyDays(): int
    {
        return max(1, (int) config('upstime.status_page.history_days', 90));
    }

    public function overview(): StatusOverview
    {
        $groups = Group::query()->visible()->ordered()
            ->with(['monitors' => fn ($q) => $this->publicMonitorScope($q)->with('tags')])
            ->get()
            ->filter(fn (Group $group) => $group->monitors->isNotEmpty());

        $ungrouped = $this->publicMonitorScope(Monitor::query()->whereNull('group_id'))
            ->with('tags')
            ->orderBy('sort_order')->orderBy('name')
            ->get();

        $monitors = $groups->flatMap->monitors->concat($ungrouped);
        $history = $this->history($monitors);

        $blocks = $groups->map(fn (Group $group) => new GroupBlock(
            $group,
            $group->monitors->map(fn (Monitor $m) => $history[$m->id])->values()->all(),
        ))->values()->all();

        if ($ungrouped->isNotEmpty()) {
            $blocks[] = new GroupBlock(null, $ungrouped->map(fn (Monitor $m) => $history[$m->id])->values()->all());
        }

        $activeIncidents = $this->incidentQuery()->unresolved()->latest('started_at')->get();

        $maintenances = Maintenance::query()->public()
            ->where('ends_at', '>=', now())
            ->with(['monitors' => fn ($q) => $this->publicRelationScope($q)])
            ->orderBy('starts_at')
            ->limit(10)
            ->get();

        $overall = self::computeOverall(
            collect($history)->map(fn (MonitorRow $row) => $row->status),
            $activeIncidents,
            $maintenances->contains(fn (Maintenance $m) => $m->starts_at->isPast()),
        );

        $updatedAt = $monitors->max('last_checked_at') ?? now();

        return new StatusOverview(
            overall: $overall,
            groups: $blocks,
            activeIncidents: $activeIncidents,
            maintenances: $maintenances,
            recentIncidents: $this->recentIncidents(7)->filter(fn (Collection $day) => $day->isNotEmpty()),
            updatedAt: $updatedAt,
            historyDays: $this->historyDays(),
        );
    }

    /**
     * Overall banner state.
     *  - major outage: at least half of the monitors down, or an unresolved critical incident
     *  - partial outage: some monitor down, or an unresolved major incident
     *  - degraded: some monitor degraded, or an unresolved minor incident
     *  - maintenance: a monitor or a public maintenance window is in progress
     *
     * @param  Collection<int, MonitorStatus>  $statuses
     * @param  Collection<int, Incident>  $activeIncidents
     */
    public static function computeOverall(Collection $statuses, Collection $activeIncidents, bool $maintenanceInProgress = false): OverallStatus
    {
        $impacts = $activeIncidents->map(fn (Incident $incident) => $incident->impact);
        $down = $statuses->filter(fn (MonitorStatus $s) => $s === MonitorStatus::Down)->count();

        return match (true) {
            ($down > 0 && $down * 2 >= $statuses->count()) || $impacts->contains(IncidentImpact::Critical) => OverallStatus::MajorOutage,
            $down > 0 || $impacts->contains(IncidentImpact::Major) => OverallStatus::PartialOutage,
            $statuses->contains(MonitorStatus::Degraded) || $impacts->contains(IncidentImpact::Minor) => OverallStatus::Degraded,
            $maintenanceInProgress || $statuses->contains(MonitorStatus::Maintenance) => OverallStatus::Maintenance,
            default => OverallStatus::Operational,
        };
    }

    /**
     * Incident history by month, newest first. Page 1 = current month and the previous ones.
     *
     * @return array{months: list<array{month: CarbonImmutable, incidents: Collection<int, Incident>}>, has_older: bool}
     */
    public function incidentHistory(int $page, int $monthsPerPage = 3): array
    {
        $page = max(1, $page);
        $end = CarbonImmutable::now()->startOfMonth()->subMonthsNoOverflow(($page - 1) * $monthsPerPage)->endOfMonth();
        $start = $end->startOfMonth()->subMonthsNoOverflow($monthsPerPage - 1);

        $incidents = $this->incidentQuery()
            ->whereBetween('started_at', [$start, $end])
            ->latest('started_at')
            ->get()
            ->groupBy(fn (Incident $i) => $i->started_at->copy()->timezone(config('app.timezone'))->format('Y-m'));

        $months = [];
        for ($month = $end->startOfMonth(); $month->gte($start); $month = $month->subMonthNoOverflow()) {
            $months[] = ['month' => $month, 'incidents' => $incidents->get($month->format('Y-m'), collect())];
        }

        $hasOlder = Incident::query()->public()->where('started_at', '<', $start)->exists();

        return ['months' => $months, 'has_older' => $hasOlder];
    }

    /** Public incidents of the last $days days (incl. today), keyed by day, newest first. */
    public function recentIncidents(int $days): Collection
    {
        $today = CarbonImmutable::today();
        $incidents = $this->incidentQuery()
            ->where('started_at', '>=', $today->subDays($days - 1))
            ->latest('started_at')
            ->get()
            ->groupBy(fn (Incident $i) => $i->started_at->copy()->timezone(config('app.timezone'))->toDateString());

        return collect(range(0, $days - 1))
            ->mapWithKeys(fn (int $i) => [$today->subDays($i)->toDateString() => $incidents->get($today->subDays($i)->toDateString(), collect())]);
    }

    /** Public incident with its timeline and public monitors, or null. */
    public function findIncident(int|string $id): ?Incident
    {
        return $this->incidentQuery()->find($id);
    }

    public function findMaintenance(int|string $id): ?Maintenance
    {
        return Maintenance::query()->public()
            ->with(['monitors' => fn ($q) => $this->publicRelationScope($q)])
            ->find($id);
    }

    /** A monitor that may be shown publicly (badge), or null. */
    public function findPublicMonitor(int|string $id): ?Monitor
    {
        return $this->publicMonitorScope(Monitor::query())->find($id);
    }

    /** Uptime percentage of one monitor over the history window. */
    public function uptime(Monitor $monitor): ?float
    {
        return $this->history(collect([$monitor]))[$monitor->id]->uptime;
    }

    /**
     * Builds a MonitorRow (status + daily bars) per monitor with 2 queries in total.
     *
     * @param  Collection<int, Monitor>  $monitors
     * @return array<int, MonitorRow>
     */
    public function history(Collection $monitors): array
    {
        if ($monitors->isEmpty()) {
            return [];
        }

        $ids = $monitors->pluck('id')->all();
        $days = $this->historyDays();
        $today = CarbonImmutable::today();
        $start = $today->subDays($days - 1);

        /** @var array<int, array<string, DailyStat>> $stats */
        $stats = [];
        DailyStat::query()
            ->whereIn('monitor_id', $ids)
            ->where('date', '>=', $start->toDateString())
            ->get()
            ->each(function (DailyStat $stat) use (&$stats) {
                $stats[$stat->monitor_id][$stat->date->toDateString()] = $stat;
            });

        $incidentTitles = $this->incidentsByMonitorAndDay($ids, $start, $today);

        $rows = [];
        foreach ($monitors as $monitor) {
            $bars = [];
            $total = 0;
            $up = 0;

            for ($i = $days - 1; $i >= 0; $i--) {
                $date = $today->subDays($i);
                $key = $date->toDateString();
                $stat = $stats[$monitor->id][$key] ?? null;

                if ($stat) {
                    $total += $stat->total_checks;
                    $up += $stat->up_checks;
                }

                $bars[] = new DayBar(
                    $date,
                    $stat?->uptimePercentage(),
                    (int) ($stat?->downtime_seconds ?? 0),
                    $incidentTitles[$monitor->id][$key] ?? [],
                );
            }

            $rows[$monitor->id] = new MonitorRow(
                $monitor,
                $monitor->publicStatus(),
                $total > 0 ? round($up / $total * 100, 4) : null,
                $bars,
            );
        }

        return $rows;
    }

    /**
     * Titles of public incidents per monitor and day within the window.
     *
     * @param  list<int>  $ids
     * @return array<int, array<string, list<string>>>
     */
    private function incidentsByMonitorAndDay(array $ids, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $incidents = Incident::query()->public()
            ->where('started_at', '<=', $end->endOfDay())
            ->where(fn (Builder $q) => $q->whereNull('resolved_at')->orWhere('resolved_at', '>=', $start))
            ->whereHas('monitors', fn (Builder $q) => $q->whereIn('monitors.id', $ids))
            ->with(['monitors' => fn ($q) => $q->select('monitors.id')])
            ->get(['id', 'title', 'started_at', 'resolved_at']);

        $map = [];
        foreach ($incidents as $incident) {
            $from = CarbonImmutable::parse($incident->started_at)->timezone(config('app.timezone'))->startOfDay()->max($start);
            $to = CarbonImmutable::parse($incident->resolved_at ?? now())->timezone(config('app.timezone'))->startOfDay()->min($end);

            for ($day = $from; $day->lte($to); $day = $day->addDay()) {
                foreach ($incident->monitors as $monitor) {
                    $map[$monitor->id][$day->toDateString()][] = $incident->title;
                }
            }
        }

        return $map;
    }

    /** Public incidents with their latest updates and public monitors eager loaded. */
    private function incidentQuery(): Builder
    {
        return Incident::query()->public()->with([
            'monitors' => fn ($q) => $this->publicRelationScope($q),
            'updates',
        ]);
    }

    /**
     * @template T of Builder|HasMany
     *
     * @param  T  $query
     * @return T
     */
    private function publicMonitorScope(Builder|HasMany $query): Builder|HasMany
    {
        return $query->where('is_public', true)->where('is_active', true);
    }

    private function publicRelationScope(BelongsToMany $query): BelongsToMany
    {
        return $query->where('monitors.is_public', true)->orderBy('monitors.name');
    }
}
