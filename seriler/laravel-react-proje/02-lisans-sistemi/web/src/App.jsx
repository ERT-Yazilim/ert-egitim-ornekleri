import { useState } from 'react'
import { licenseRequest } from './api'
import './App.css'

const ACTIONS = [
  { id: 'activate', label: 'Etkinleştir' },
  { id: 'verify', label: 'Doğrula' },
  { id: 'deactivate', label: 'Kaldır' },
]

const dateFormat = new Intl.DateTimeFormat('tr-TR', { dateStyle: 'long' })

export default function App() {
  const [key, setKey] = useState('')
  const [domain, setDomain] = useState('')
  const [busy, setBusy] = useState(null)
  const [result, setResult] = useState(null)

  async function run(action) {
    setBusy(action)
    setResult(null)
    try {
      setResult(await licenseRequest(action, key.trim(), domain.trim()))
    } catch {
      setResult({ ok: false, data: { message: 'Sunucuya ulaşılamadı.' } })
    } finally {
      setBusy(null)
    }
  }

  const { ok, data } = result ?? {}

  return (
    <main className="app">
      <h1>Lisans kontrol</h1>

      <form onSubmit={(e) => { e.preventDefault(); run('activate') }}>
        <label>
          Lisans anahtarı
          <input
            value={key}
            onChange={(e) => setKey(e.target.value)}
            placeholder="XXXXX-XXXXX-XXXXX-XXXXX"
            autoComplete="off"
            spellCheck={false}
            required
          />
        </label>
        <label>
          Alan adı
          <input value={domain} onChange={(e) => setDomain(e.target.value)} placeholder="ornek.com" required />
        </label>

        <div className="actions">
          {ACTIONS.map((a) => (
            <button
              key={a.id}
              type={a.id === 'activate' ? 'submit' : 'button'}
              onClick={a.id === 'activate' ? undefined : () => run(a.id)}
              disabled={busy !== null || !key || !domain}
            >
              {busy === a.id ? '…' : a.label}
            </button>
          ))}
        </div>
      </form>

      {result && (
        <section className={ok ? 'result ok' : 'result fail'} aria-live="polite">
          {data.message && <p>{data.message}</p>}
          {data.valid && (
            <dl>
              <dt>Alan adı</dt><dd>{data.domain}</dd>
              <dt>Ürün</dt><dd>{data.product}</dd>
              <dt>Geçerlilik</dt><dd>{data.expires_at ? dateFormat.format(new Date(data.expires_at)) : 'Süresiz'}</dd>
              <dt>Kullanım</dt><dd>{data.activations.used} / {data.activations.max} site</dd>
            </dl>
          )}
          {'deactivated' in data && (
            <p>{data.deactivated ? 'Etkinleştirme kaldırıldı.' : 'Bu alan adında etkinleştirme yoktu.'} Kullanım: {data.activations.used} / {data.activations.max}</p>
          )}
        </section>
      )}
    </main>
  )
}
