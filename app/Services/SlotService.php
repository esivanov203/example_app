<?php

namespace App\Services;

use App\Models\Slot;
use App\Models\Hold;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

final class SlotService
{
    // Ключ для кеша доступности слотов
    const CACHE_KEY = 'slots_availability';

    // Минимальное и максимальное время жизни кеша (в секундах)
    const CACHE_TTL_MIN = 5;
    const CACHE_TTL_MAX = 15;

    /**
     * Получение доступных слотов + защита от cache stampede
     *
     * @return Collection<int, array{slot_id:int, capacity:int, remaining:int}>
     */
    public function getAvailability(): Collection
    {
        // Используем Cache::remember с случайным TTL от 5 до 15 секунд
        // Это обеспечивает защиту от "cache stampede"
        return Cache::remember(
            self::CACHE_KEY,
            rand(self::CACHE_TTL_MIN, self::CACHE_TTL_MAX),
            function (): Collection {
                // Получаем все слоты с полями slot_id, capacity, remaining
                return Slot::select('id as slot_id', 'capacity', 'remaining')->get();
            }
        );
    }

    /**
     * Инвалидирует кеш доступности слотов
     *
     * @return void
     */
    public function invalidateAvailability(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Создание холда c идемпотентностью
     *
     * @param int $slotId ID слота
     * @param string $idempotencyKey Уникальный ключ для идемпотентности
     * @return Hold
     */
    public function createHold(int $slotId, string $idempotencyKey): Hold
    {
        // 1. Проверка идемпотентности: есть ли уже холд с таким ключом?
        $existing = Hold::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        // 2. Создание нового холда в транзакции
        return DB::transaction(function () use ($slotId, $idempotencyKey): Hold {
            // Блокируем слот для обновления, чтобы избежать оверсела
            $slot = Slot::lockForUpdate()->findOrFail($slotId);

            // Проверяем доступные места
            if ($slot->remaining <= 0) {
                abort(409, 'Slot is full');
            }

            // Создаём холд
            $hold = Hold::create([
                'slot_id'         => $slotId,
                'idempotency_key' => $idempotencyKey,
                'status'          => 'held',               // статус холда "занят"
                'expires_at'      => now()->addMinutes(5), // срок жизни холда
            ]);

            return $hold;
        });
    }

    /**
     * Подтверждение холда. Атомарно уменьшает remaining.
     *
     * @param int $holdId ID холда
     * @return Hold
     */
    public function confirmHold(int $holdId): Hold
    {
        return DB::transaction(function () use ($holdId): Hold {
            // Блокируем холд для обновления
            $hold = Hold::lockForUpdate()->findOrFail($holdId);

            // Если холд уже не в статусе held → просто возвращаем его
            if ($hold->status !== 'held') {
                return $hold;
            }

            // Блокируем слот для атомарного уменьшения remaining
            $slot = Slot::lockForUpdate()->findOrFail($hold->slot_id);

            // Если мест нет → ошибка 409 Conflict
            if ($slot->remaining <= 0) {
                abort(409, 'No remaining capacity');
            }

            // Уменьшаем оставшиеся места на 1
            $slot->remaining -= 1;
            $slot->save();

            // Меняем статус холда на confirmed
            $hold->status = 'confirmed';
            $hold->save();

            // Инвалидируем кеш доступных слотов
            $this->invalidateAvailability();

            return $hold;
        });
    }

    /**
     * Отмена холда
     *
     * @param int $holdId ID холда
     * @return Hold
     */
    public function cancelHold(int $holdId): Hold
    {
        return DB::transaction(function () use ($holdId): Hold {
            // Блокируем холд для обновления
            $hold = Hold::lockForUpdate()->findOrFail($holdId);

            // Если холд уже не в статусе held → просто возвращаем его
            if ($hold->status !== 'held') {
                return $hold;
            }

            // Блокируем слот и возвращаем место
            $slot = Slot::lockForUpdate()->findOrFail($hold->slot_id);
            $slot->remaining += 1;
            $slot->save();

            // Меняем статус холда на cancelled
            $hold->status = 'cancelled';
            $hold->save();

            // Инвалидируем кеш доступности
            $this->invalidateAvailability();

            return $hold;
        });
    }
}
