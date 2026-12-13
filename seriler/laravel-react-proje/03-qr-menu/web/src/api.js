// Tüm API istekleri buradan geçer.
const BASE = import.meta.env.VITE_API_URL ?? ''
const TOKEN_KEY = 'menu_token'

export const getToken = () => localStorage.getItem(TOKEN_KEY)
export const setToken = (token) => (token ? localStorage.setItem(TOKEN_KEY, token) : localStorage.removeItem(TOKEN_KEY))

export async function api(path, { method = 'GET', body, raw = false } = {}) {
  const token = getToken()
  const res = await fetch(`${BASE}/api${path}`, {
    method,
    headers: {
      Accept: 'application/json',
      ...(body ? { 'Content-Type': 'application/json' } : {}),
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: body ? JSON.stringify(body) : undefined,
  })

  if (res.status === 401) {
    // Anahtarın süresi dolmuş ya da silinmiş: girişe geri dön.
    setToken(null)
    window.dispatchEvent(new Event('menu:logout'))
    throw new Error('Oturumun süresi doldu, tekrar giriş yapın.')
  }

  if (res.status === 204) return null
  if (raw && res.ok) return res.blob()

  const data = await res.json().catch(() => null)
  if (!res.ok) throw new Error(data?.message ?? `İstek başarısız oldu (${res.status}).`)

  return data
}

// Fiyatlar API'de kuruş (tam sayı). Ekranda TL gösteriyoruz.
const tl = new Intl.NumberFormat('tr-TR', { style: 'currency', currency: 'TRY' })
export const formatPrice = (kurus) => tl.format(kurus / 100)

// "149,90" ya da "149.90" yazılanı kuruşa çevirir. Geçersizse null.
export function parsePrice(text) {
  const clean = text.trim().replace(/\s/g, '')
  if (!/^\d+([.,]\d{1,2})?$/.test(clean)) return null
  const [lira, kurus = ''] = clean.split(/[.,]/)
  return Number(lira) * 100 + Number(kurus.padEnd(2, '0'))
}
