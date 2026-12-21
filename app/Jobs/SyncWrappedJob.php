<?php
namespace App\Jobs;

use App\Models\CellWrapped;
use App\Services\WrappedService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncWrappedJob implements ShouldQueue
{
    use Queueable;
    public $timeout = 330;
    public function __construct(public int $entryId) {}
    public function handle(WrappedService $service): void
    {
        if ($entry = CellWrapped::find($this->entryId)) $service->sync($entry);
    }
}
