<?php
namespace App\Http\Controllers\Cells;

use App\Models\Cell;
use App\Models\CellWrapped;
use App\Jobs\SyncWrappedJob;
use App\Services\WrappedService;
use App\Services\Node\CellNodeClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class CellWrappedController extends CellBaseController
{
    private function eligible(string $id): Cell
    {
        $cell = $this->panelCellOrFail($id);
        abort_unless((string) $cell->owner_id === (string) auth()->id(), 403);
        $manifest = app(CellNodeClient::class)->definitionPayload($cell)['comb_data'];
        abort_unless(strtolower((string) ($manifest['game'] ?? '')) === 'minecraft' && !preg_match('/bedrock|velocity|bungee|waterfall/i', ($cell->comb ?? '').' '.($manifest['id'] ?? '')), 404);
        $this->abortUnlessInstalled($cell);
        return $cell;
    }
    public function index(string $id, CellNodeClient $nodes)
    {
        $cell = $this->eligible($id);
        $entry = CellWrapped::where('cell_id', $id)->first();
        return Inertia::render('Cells/Wrapped', ['cell' => $this->frontendCell($cell, $nodes), 'wrapped' => $entry, 'claimUrl' => $entry?->claim_url, 'available' => (bool) config('wrapped.enabled')]);
    }
    public function update(string $id, Request $request, WrappedService $service)
    {
        $cell = $this->eligible($id);
        $data = $request->validate(['action' => 'required|in:enable,disable,sync,claim', 'frequency' => 'required_if:action,enable|in:monthly,twice,manual', 'consent' => 'nullable|boolean']);
        if ($data["action"] === "enable") $request->validate(["consent" => "accepted"]);
        Cache::lock('wrapped:'.$id, 360)->block(3, function () use ($cell, $data, $service) {
            $entry = CellWrapped::where('cell_id', $cell->id)->first();
            if ($data['action'] === 'enable') {
                if (!$entry) {
                    $result = $service->gateway($cell, 'register');
                    if (empty($result['upload_key'])) $result['upload_key'] = $service->gateway($cell, 'rotate')['upload_key'] ?? null;
                    abort_unless(!empty($result['upload_key']) && !empty($result['url']), 502, 'Wrapped registration incomplete');
                    $entry = CellWrapped::create(['cell_id' => $cell->id, 'upload_key' => $result['upload_key'], 'url' => $result['url'], 'claim_url' => $result['claim_url'] ?? null]);
                }
                $entry->update(['enabled' => true, 'frequency' => $data['frequency'], 'next_upload_at' => now()]);
            } else {
                abort_unless($entry, 404);
                if ($data['action'] === 'disable') $entry->update(['enabled' => false, 'next_upload_at' => null]);
                if ($data['action'] === 'sync') { abort_unless($entry->enabled, 422); $entry->update(['next_upload_at' => now()]); }
                if ($data['action'] === 'claim') $entry->update(['claim_url' => $service->gateway($cell, 'claim')['claim_url'] ?? null]);
            }
        });
        if (in_array($data['action'], ['enable', 'sync'], true)) {
            $entry = CellWrapped::where('cell_id', $id)->firstOrFail();
            $entry->update(['next_upload_at' => now()->addHour()]);
            SyncWrappedJob::dispatch($entry->id);
        }
        return back();
    }
}
