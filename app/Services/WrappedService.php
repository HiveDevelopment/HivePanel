<?php
namespace App\Services;

use App\Models\Cell;
use App\Models\CellWrapped;
use App\Services\Node\CellToolsNodeClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class WrappedService
{
    public function gateway(Cell $cell, string $action): array
    {
        abort_unless(config('wrapped.enabled'), 503, 'Wrapped is disabled');
        $token = config('wrapped.installation_token') ?: hash_hmac('sha256', 'hivepanel-wrapped-installation-v1', config('app.key'));
        $response = Http::withToken($token)->acceptJson()->timeout(25)->withoutRedirecting()->post(rtrim(config('wrapped.gateway_url'), '/').'/api/v1/wrapped/', ['cell' => $cell->id, 'action' => $action, 'name' => mb_substr($cell->name, 0, 48)]);
        if (!$response->successful()) throw ValidationException::withMessages(['wrapped' => 'Wrapped request failed ('.$response->status().').']);
        return $response->json();
    }
    public function sync(CellWrapped $entry): void
    {
        Cache::lock('wrapped:'.$entry->cell_id, 360)->get(function () use ($entry) {
            $entry->refresh();
            if (!$entry->enabled) return;
            try {
                $cell = Cell::with('node')->findOrFail($entry->cell_id);
                $result = app(CellToolsNodeClient::class)->request($cell, 'POST', '/wrapped/upload', ['upload_key' => $entry->upload_key]);
                $entry->update(['snapshot_id' => $result['snapshot_id'] ?? null, 'last_upload_at' => now(), 'next_upload_at' => match ($entry->frequency) { 'monthly' => now()->addMonthNoOverflow(), 'twice' => now()->addMonthsNoOverflow(6), default => null }, 'error' => null]);
            } catch (\Throwable $e) {
                $entry->update(['error' => 'Upload failed. Check node availability and Minecraft statistics.', 'next_upload_at' => $entry->frequency === 'manual' ? null : now()->addDay()]);
            }
        });
    }
}
