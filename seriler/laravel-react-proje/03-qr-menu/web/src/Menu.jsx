import { useEffect, useState } from 'react'
import { api, formatPrice } from './api'
import './Menu.css'

const table = new URLSearchParams(window.location.search).get('masa')

export default function Menu() {
  const [categories, setCategories] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    api('/menu')
      .then((data) => setCategories(data.categories))
      .catch(() => setError('Menü yüklenemedi. Sayfayı yenileyip tekrar deneyin.'))
  }, [])

  return (
    <main className="menu">
      <header>
        <h1>Menü</h1>
        {/^\d+$/.test(table ?? '') && <p className="table">Masa {table}</p>}
      </header>

      {error && <p className="error">{error}</p>}
      {!categories && !error && <p>Yükleniyor…</p>}

      {categories && categories.length > 0 && (
        <nav className="jump">
          {categories.map((c) => <a key={c.id} href={`#k${c.id}`}>{c.name}</a>)}
        </nav>
      )}

      {categories?.map((c) => (
        <section key={c.id} id={`k${c.id}`}>
          <h2>{c.name}</h2>
          <ul>
            {c.items.map((item) => (
              <li key={item.id}>
                <div>
                  <strong>{item.name}</strong>
                  {item.description && <p>{item.description}</p>}
                </div>
                <span className="price">{formatPrice(item.price)}</span>
              </li>
            ))}
          </ul>
        </section>
      ))}
    </main>
  )
}
