<?php

namespace App\Repositories;

use App\Models\PostbackConfig;
use App\Enums\Postback\PostbackEvent;
use Illuminate\Database\Eloquent\Collection;

class PostbackConfigRepository
{
    public function getByUserId(
        int $userId,
        int $perPage = 20
    ) {
        return PostbackConfig::query()
            ->with('campaign:id,name')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findByUserId(
        int $id,
        int $userId
    ): PostbackConfig {
        return PostbackConfig::query()
            ->where('user_id', $userId)
            ->findOrFail($id);
    }

    public function create(array $data): PostbackConfig
    {
        return PostbackConfig::create($data);
    }

    public function update(
        PostbackConfig $config,
        array $data
    ): PostbackConfig {
        $config->update($data);

        return $config->refresh();
    }

    public function delete(PostbackConfig $config): bool
    {
        return (bool) $config->delete();
    }

    public function getActiveConfigs(
        int $userId,
        int $campaignId,
        PostbackEvent $event
    ): Collection {
        return PostbackConfig::query()
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->where(function ($q) use ($campaignId) {
                $q->where('campaign_id', $campaignId)
                    ->orWhereNull('campaign_id');
            })
            ->whereJsonContains('events', $event->value)
            ->get();
    }
}