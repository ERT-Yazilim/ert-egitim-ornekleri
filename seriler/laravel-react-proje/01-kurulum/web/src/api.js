// Tüm API istekleri buradan geçer.
const BASE = import.meta.env.VITE_API_URL ?? ''

export async function api(path, { method = 'GET', body } = {}) {
  const res = await fetch(`${BASE}/api${path}`, {
    method,
    headers: {
      // Laravel'e JSON istediğimizi söylüyoruz; hatalar da JSON döner.
      Accept: 'application/json',
      ...(body ? { 'Content-Type': 'application/json' } : {}),
    },
    body: body ? JSON.stringify(body) : undefined,
  })

  if (res.status === 204) {
    return null
  }

  const data = await res.json().catch(() => null)

  if (!res.ok) {
    // 422: doğrulama hatası. Laravel ilk hatayı "message" alanında verir.
    throw new Error(data?.message ?? `İstek başarısız oldu (${res.status}).`)
  }

  return data
}
