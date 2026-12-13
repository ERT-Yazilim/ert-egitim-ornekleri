<?php

namespace App\Jobs;

use App\Jobs\Middleware\SetTenant;
use App\Models\Tenant;
use App\Models\UpdateRunItem;
use App\Sites\SiteClient;
use App\Sites\SiteRejected;
use App\Sites\SiteUnavailable;
use App\Tenancy\CurrentTenant;
use DateTimeInterface;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Str;
use Throwable;

class UpdatePluginOnSite implements ShouldQueue
{
    use Batchable, Queueable;

    /**
     * Hız sınırı ve çakışma kontrolü işi geri kuyruğa bırakır ve her bırakma bir
     * deneme sayılır. Bu yüzden deneme sayısı yerine süre sınırı ve en fazla
     * hata sayısı kullanıyoruz: iş 6 saat içinde en çok 3 kez hata verebilir.
     */
    public int $maxExceptions = 3;

    /** Tek isteğin süresi: bağlayıcının 120 saniyelik zaman aşımından biraz fazla. */
    public int $timeout = 150;

    /**
     * Model yerine numara taşıyoruz. Laravel kuyruktaki modeli geri yüklerken
     * genel kapsamları atlar, ama modelle birlikte yüklenmiş ilişkileri kapsamlarıyla
     * yeniden sorgular. O anda kiracı henüz belirlenmediği için kiracı kapsamı hata verir.
     */
    public function __construct(
        public int $tenantId,
        public int $itemId,
        public int $siteId,
    ) {
        $this->onQueue('site-updates');
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(6);
    }

    /** Geçici hatadan sonra 30 saniye, sonra 2 dakika bekle. */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function middleware(): array
    {
        return [
            new SetTenant($this->tenantId),
            // Bir kiracının 500 sitesi kuyruğu tıkamasın: kiracı başına dakikada sınırlı istek.
            new RateLimited('site-updates'),
            // Aynı siteye aynı anda iki güncelleme gitmesin.
            (new WithoutOverlapping('site:'.$this->siteId))->releaseAfter(30)->expireAfter(300),
        ];
    }

    public function handle(SiteClient $client): void
    {
        $item = UpdateRunItem::with('site', 'run')->find($this->itemId);

        // Silinmiş, zaten bitmiş ya da iptal edilmiş işi yeniden yapma.
        if (! $item || $item->isFinal()) {
            return;
        }

        if ($this->batch()?->cancelled()) {
            $item->update(['status' => 'canceled']);

            return;
        }

        $item->update(['status' => 'running', 'attempts' => $item->attempts + 1]);

        try {
            $result = $client->updatePlugin($item->site, $item->run->plugin);
        } catch (SiteRejected $e) {
            $item->update(['status' => 'failed', 'error' => $e->getMessage()]);
            $this->fail($e); // yeniden deneme yok

            return;
        } catch (SiteUnavailable $e) {
            $item->update(['status' => 'retrying', 'error' => $e->getMessage()]);

            throw $e; // kuyruk backoff süresi sonra yeniden dener
        }

        $item->update([
            'status' => 'done',
            'updated' => $result['updated'],
            'old_version' => $result['old_version'],
            'new_version' => $result['new_version'],
            'error' => null,
        ]);
    }

    /**
     * Denemeler tükendiğinde çağrılır. Bu metot iş ara katmanlarının dışında
     * çalışır, kiracıyı burada kendimiz belirlemeliyiz.
     */
    public function failed(?Throwable $e): void
    {
        $tenant = Tenant::find($this->tenantId);

        if (! $tenant) {
            return;
        }

        app(CurrentTenant::class)->run($tenant, function () use ($e) {
            UpdateRunItem::whereKey($this->itemId)
                ->whereNotIn('status', ['done', 'canceled'])
                ->update([
                    'status' => 'failed',
                    'error' => Str::limit($e?->getMessage() ?: 'İş tamamlanamadı.', 180),
                ]);
        });
    }
}
