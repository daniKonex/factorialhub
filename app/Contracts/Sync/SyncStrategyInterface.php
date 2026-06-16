<?php

declare(strict_types=1);

namespace App\Contracts\Sync;

use App\Contracts\Provider\ProviderInterface;
use App\Services\Sync\SyncResult;

/**
 * Sync Strategy Interface
 *
 * Defines the contract for synchronization strategies (pull, push, bidirectional).
 */
interface SyncStrategyInterface
{
    /**
     * Get the strategy name.
     */
    public function getName(): string;

    /**
     * Execute synchronization from source to local (pull).
     *
     * @param ProviderInterface $source The source provider
     * @param array $options Sync options (filters, limits, etc.)
     * @return SyncResult The sync result
     */
    public function pull(ProviderInterface $source, array $options = []): SyncResult;

    /**
     * Execute synchronization from local to target (push).
     *
     * @param ProviderInterface $target The target provider
     * @param array $entities Entities to push
     * @param array $options Sync options
     * @return SyncResult The sync result
     */
    public function push(ProviderInterface $target, array $entities, array $options = []): SyncResult;

    /**
     * Execute bidirectional synchronization.
     *
     * @param ProviderInterface $source The source provider
     * @param ProviderInterface $target The target provider
     * @param array $options Sync options
     * @return SyncResult The sync result
     */
    public function bidirectional(
        ProviderInterface $source,
        ProviderInterface $target,
        array $options = []
    ): SyncResult;
}
