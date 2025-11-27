<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use App\Models\Hold;

interface SlotContract
{
    /**
     * Получение доступных слотов
     *
     * @return Collection<int, array{slot_id:int, capacity:int, remaining:int}>
     */
    public function getAvailability(): Collection;

    /**
     * Создание холда
     *
     * @param int $slotId
     * @param string $idempotencyKey
     * @return Hold
     */
    public function createHold(int $slotId, string $idempotencyKey): Hold;

    /**
     * Подтверждение холда
     *
     * @param int $holdId
     * @return Hold
     */
    public function confirmHold(int $holdId): Hold;

    /**
     * Отмена холда
     *
     * @param int $holdId
     * @return Hold
     */
    public function cancelHold(int $holdId): Hold;
}
