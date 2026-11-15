<?php

namespace App\Services;

use App\Models\TemplateTier;
use App\Repositories\OrderRepository;
use App\Repositories\TemplateTierRepository;
use Illuminate\Validation\ValidationException;

class TemplateTierService
{
    public function __construct(
        protected TemplateTierRepository $tiers,
        protected OrderRepository $orders
    ) {}

    public function list(int $perPage = 10)
    {
        return $this->tiers->paginate($perPage);
    }

    /**
     * Options for the template form: only active tiers can be assigned.
     */
    public function options()
    {
        return $this->tiers->getActive();
    }

    public function find(int $id): ?TemplateTier
    {
        return $this->tiers->find($id);
    }

    public function create(array $data): TemplateTier
    {
        return $this->tiers->create($data);
    }

    public function update(TemplateTier $tier, array $data): TemplateTier
    {
        $this->tiers->update($tier, $data);

        // Unpaid orders must follow the current price; paid orders keep the
        // amount that was actually charged.
        $this->orders->refreshPendingForTier($tier->refresh());

        return $tier;
    }

    public function delete(TemplateTier $tier): bool
    {
        // Refuse before the FK does, so the admin gets a readable message.
        if ($tier->templates()->exists()) {
            throw ValidationException::withMessages([
                'tier' => ['Tier ini masih dipakai oleh template dan tidak bisa dihapus.'],
            ]);
        }

        return $this->tiers->delete($tier);
    }
}
