<?php

namespace App\Services\Postback;

use App\Models\PostbackConfig;
use App\Enums\Postback\PostbackEvent;
use App\Repositories\PostbackConfigRepository;
use Illuminate\Database\Eloquent\Collection;

class PostbackConfigService
{
    public function __construct(
        protected PostbackConfigRepository $repository
    ) {}

    public function getList(
        int $userId,
        int $perPage = 20
    ) {
        return $this->repository->getByUserId(
            $userId,
            $perPage
        );
    }

    public function getDetail(
        int $id,
        int $userId
    ): PostbackConfig {
        return $this->repository->findByUserId(
            $id,
            $userId
        );
    }

    public function create(
        int $userId,
        array $data
    ): PostbackConfig {
        $data['user_id'] = $userId;

        return $this->repository->create($data);
    }

    public function update(
        int $id,
        int $userId,
        array $data
    ): PostbackConfig {
        $config = $this->repository->findByUserId(
            $id,
            $userId
        );

        unset($data['user_id']);

        return $this->repository->update(
            $config,
            $data
        );
    }

    public function delete(
        int $id,
        int $userId
    ): bool {
        $config = $this->repository->findByUserId(
            $id,
            $userId
        );

        return $this->repository->delete($config);
    }

    public function resolveConfigs(
        int $userId,
        int $campaignId,
        PostbackEvent $event
    ): Collection {
        $configs = $this->repository->getActiveConfigs(
            $userId,
            $campaignId,
            $event
        );

        $campaignConfigs = $configs
            ->where('campaign_id', $campaignId)
            ->values();

        if ($campaignConfigs->isNotEmpty()) {
            return $campaignConfigs;
        }

        return $configs
            ->whereNull('campaign_id')
            ->values();
    }
}