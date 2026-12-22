<?php

namespace App\Services\Workspace;

use App\Models\User;
use App\Models\Workspace\Device;
use App\Models\Workspace\DeviceToken;
use App\Models\Workspace\PairingCode;
use Illuminate\Support\Facades\DB;

class PairingService
{
    public const ABILITIES = ['projects:read', 'sync:write', 'handoffs:write'];

    public function issue(User $user, array $abilities, ?Device $device = null): string
    {
        $code = bin2hex(random_bytes(12));
        PairingCode::create(['device_id' => $device?->id, 'user_id' => $user->id, 'code_hash' => hash('sha256', $code), 'abilities' => $abilities, 'expires_at' => now()->addMinutes(5)]);

        return $code;
    }

    public function register(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $pair = PairingCode::where('code_hash', hash('sha256', $data['pairing_code']))->lockForUpdate()->first();
            abort_unless($pair && ! $pair->used_at && $pair->expires_at->isFuture(), 409, 'Pairing code is expired or already used.');
            abort_unless(User::whereKey($pair->user_id)->where('is_admin', true)->exists(), 403);
            $pair->update(['used_at' => now()]);
            $attributes = ['user_id' => $pair->user_id, 'name' => $data['name'], 'os' => $data['os'], 'connector_version' => $data['connector_version'], 'codex_version' => $data['codex_version'], 'last_seen_at' => now(), 'sync_enabled' => true];
            $device = $pair->device_id ? Device::findOrFail($pair->device_id) : new Device;
            $device->fill($attributes)->save();

            return ['device' => $device, 'token' => $this->token($device, $pair->abilities)];
        }, 3);
    }

    public function token(Device $device, array $abilities): string
    {
        $token = 'ws_'.bin2hex(random_bytes(32));
        DeviceToken::create(['device_id' => $device->id, 'token_hash' => hash('sha256', $token), 'abilities' => $abilities, 'expires_at' => now()->addDays(90)]);

        return $token;
    }
}
