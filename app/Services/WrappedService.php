<?php
namespace App\Services;

use App\Models\Cell;
use App\Models\CellWrapped;
use App\Services\Node\CellToolsNodeClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class WrappedService
{
    public function gateway(Cell $cell, string $action): array
    {
        abort_unless(config('wrapped.enabled'), 503, 'Wrapped is disabled');
        $token = config('wrapped.installation_token') ?: hash_hmac('sha256', 'hivepanel-wrapped-installation-v1', config('app.key'));
        try {
            $response = Http::withToken($token)->acceptJson()->timeout(25)->withoutRedirecting()->post(rtrim(config('wrapped.gateway_url'), '/').'/api/v1/wrapped/', ['cell' => $cell->id, 'action' => $action, 'name' => mb_substr($cell->name, 0, 48)]);
        } catch (ConnectionException $e) {
            Log::warning('Wrapped registry connection failed', ['cell' => $cell->id, 'action' => $action]);
            throw ValidationException::withMessages(['wrapped' => 'The integration service could not be reached. Please try again later.']);
        }
        if (!$response->successful()) {
            $code = $response->json('code');
            $message = match ($code) {
                'WRAPPED_UPSTREAM_CHALLENGE' => 'Wrapped.gg is temporarily blocking automated requests. Please try again later.',
                'WRAPPED_UPSTREAM_RESPONSE', 'WRAPPED_UPSTREAM_CONNECTION' => 'Wrapped.gg is temporarily unavailable. Please try again later.',
                'WRAPPED_UPSTREAM_REJECTED' => 'Wrapped.gg rejected the request. Contact your hosting provider if this persists.',
                'WRAPPED_QUOTA' => 'The integration request limit has been reached. Please try again later.',
                'WRAPPED_STORAGE', 'WRAPPED_DISABLED', 'WRAPPED_ENROLLMENT' => 'The integration service is unavailable. Contact your hosting provider.',
                default => 'The integration request failed (HTTP '.$response->status().'). Please try again later.',
            };
            Log::warning('Wrapped gateway rejected request', ['cell' => $cell->id, 'action' => $action, 'status' => $response->status()]);
            throw ValidationException::withMessages(['wrapped' => $message]);
        }
        $data = $response->json();
        if (!is_array($data)) throw ValidationException::withMessages(['wrapped' => 'The integration service returned an invalid response.']);
        return $data;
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
