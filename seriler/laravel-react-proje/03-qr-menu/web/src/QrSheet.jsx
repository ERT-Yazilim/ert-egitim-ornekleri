import { useEffect, useState } from 'react'
import { api } from './api'

// Masa sayısını girin, her masa için QR kodu üretilsin, yazdırıp kesin.
// QR adresi yönetim girişi istediği için <img src> ile değil, anahtarla indirip gösteriyoruz.
export default function QrSheet() {
  const [count, setCount] = useState(6)
  const [images, setImages] = useState([])
  const [error, setError] = useState('')

  useEffect(() => {
    let cancelled = false
    const urls = []

    Promise.all(
      Array.from({ length: count }, (_, i) =>
        api(`/admin/qr?masa=${i + 1}`, { raw: true }).then((blob) => {
          const url = URL.createObjectURL(blob)
          urls.push(url)
          return { table: i + 1, url }
        }),
      ),
    )
      .then((list) => !cancelled && (setImages(list), setError('')))
      .catch((e) => !cancelled && setError(e.message))

    // Sayfa değişince bellekteki resimleri bırak.
    return () => {
      cancelled = true
      urls.forEach(URL.revokeObjectURL)
    }
  }, [count])

  return (
    <section className="qr">
      <div className="row no-print">
        <h2>Masa QR kodları</h2>
        <label>
          Masa sayısı
          <input type="number" min="1" max="100" value={count} onChange={(e) => setCount(Math.min(100, Math.max(1, Number(e.target.value) || 1)))} />
        </label>
        <button onClick={() => window.print()}>Yazdır</button>
      </div>
      {error && <p className="error no-print">{error}</p>}
      <div className="qr-grid">
        {images.map(({ table, url }) => (
          <figure key={table}>
            <img src={url} alt={`Masa ${table} menü QR kodu`} />
            <figcaption>Masa {table}</figcaption>
          </figure>
        ))}
      </div>
    </section>
  )
}
