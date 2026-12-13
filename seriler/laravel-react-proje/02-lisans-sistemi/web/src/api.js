// Lisans API'sine istek gönderir.
// Görevler uygulamasından farkı: 403, 404, 409 gibi yanıtlar da bilgi taşıyor
// (reason alanı), o yüzden hata fırlatmak yerine durumu ve veriyi birlikte döndürüyoruz.
const BASE = import.meta.env.VITE_API_URL ?? ''

export async function licenseRequest(action, key, domain) {
  const res = await fetch(`${BASE}/api/licenses/${action}`, {
    method: 'POST',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: JSON.stringify({ key, domain }),
  })

  const data = await res.json().catch(() => null)

  if (res.status === 429) {
    return { ok: false, data: { message: 'Çok fazla deneme yapıldı. Bir dakika sonra tekrar deneyin.' } }
  }

  return { ok: res.ok && data?.valid !== false, data: data ?? { message: `İstek başarısız oldu (${res.status}).` } }
}
