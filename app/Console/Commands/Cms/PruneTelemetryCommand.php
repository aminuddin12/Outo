<?php

declare(strict_types=1);

namespace App\Console\Commands\Cms;

use App\Models\Cms\PublicPageEvent;
use App\Models\System\PublicVisitLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneTelemetryCommand extends Command
{
    protected $signature = 'cms:prune-telemetry
        {--days=30 : Retention days for raw telemetry}
        {--chunk=1000 : Delete chunk size}
        {--pretend : Dry-run, do not delete}';

    protected $description = 'Prune raw telemetry older than retention days (default 30)';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $chunk = (int) $this->option('chunk');
        $pretend = (bool) $this->option('pretend');

        $cutoff = now()->subDays($days);

        $this->info("Pruning telemetry older than {$days} days (cutoff: {$cutoff->toDateTimeString()})");
        $this->info('Pretend: '.$pretend ? 'yes' : 'no');

        $eventsDeleted = $this->pruneTable(PublicPageEvent::class, 'occurred_at', $cutoff, $chunk, $pretend);
        $logsDeleted = $this->pruneTable(PublicVisitLog::class, 'visited_at', $cutoff, $chunk, $pretend);

        $this->info('Total deleted: '.($eventsDeleted + $logsDeleted));

        return self::SUCCESS;
    }

    private function pruneTable(string $model, string $dateColumn, \DateTimeInterface $cutoff, int $chunk, bool $pretend): int
    {
        $table = (new $model)->getTable();
        $totalDeleted = 0;

        do {
            $query = $model::query()
                ->where($dateColumn, '<', $cutoff)
                ->orderBy($dateColumn)
                ->limit($chunk)
                ->pluck('id');

            $ids = $query->all();

            if (count($ids) === 0) {
                break;
            }

            if ($pretend) {
                $this->line('[pretend] would delete '.count($ids)." rows from {$table}");
            } else {
                $deleted = DB::table($table)->whereIn('id', $ids)->delete();
                $this->line("deleted {$deleted} rows from {$table}");
            }

            $totalDeleted += count($ids);
        } while (count($ids) === $chunk);

        return $totalDeleted;
    }
}
