<?php

namespace App\Tenancy;

use App\Models\Tenant;

/**
 * İsteğin (ya da kuyruk işinin) hangi kiracı için çalıştığını tutar.
 * AppServiceProvider'da "scoped" olarak kaydedilir: her istek ve her kuyruk işi
 * temiz bir kopyayla başlar, bir öncekinin kiracısı taşınmaz.
 */
final class CurrentTenant
{
    private ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function check(): bool
    {
        return $this->tenant !== null;
    }

    /** Kiracı yoksa sessizce devam etmek yerine hata verir. */
    public function require(): Tenant
    {
        return $this->tenant ?? throw new TenantNotResolved('Bu işlem için kiracı belirlenmemiş.');
    }

    /**
     * Bir işi belirli bir kiracı adına çalıştırır, sonra eski durumu geri koyar.
     * Komutlarda, tohumlarda ve kuyruk işlerinde kullanılır.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function run(Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}
