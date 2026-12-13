import { useCallback, useEffect, useState } from 'react'
import { api, formatPrice, getToken, parsePrice, setToken } from './api'
import QrSheet from './QrSheet'
import './Admin.css'

export default function Admin() {
  const [loggedIn, setLoggedIn] = useState(Boolean(getToken()))

  useEffect(() => {
    const onLogout = () => setLoggedIn(false)
    window.addEventListener('menu:logout', onLogout)
    return () => window.removeEventListener('menu:logout', onLogout)
  }, [])

  if (!loggedIn) return <Login onDone={() => setLoggedIn(true)} />

  async function logout() {
    await api('/logout', { method: 'POST' }).catch(() => {})
    setToken(null)
    setLoggedIn(false)
  }

  return (
    <main className="admin">
      <header className="no-print">
        <h1>Menü yönetimi</h1>
        <button onClick={logout}>Çıkış</button>
      </header>
      <MenuEditor />
      <QrSheet />
    </main>
  )
}

function Login({ onDone }) {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')

  async function submit(e) {
    e.preventDefault()
    setError('')
    try {
      const { token } = await api('/login', { method: 'POST', body: { email, password } })
      setToken(token)
      onDone()
    } catch (err) {
      setError(err.message)
    }
  }

  return (
    <main className="admin login">
      <h1>Yönetici girişi</h1>
      <form onSubmit={submit}>
        <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} placeholder="E-posta" autoComplete="username" required />
        <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} placeholder="Şifre" autoComplete="current-password" required />
        <button>Giriş yap</button>
        {error && <p className="error">{error}</p>}
      </form>
    </main>
  )
}

function MenuEditor() {
  const [categories, setCategories] = useState([])
  const [error, setError] = useState('')
  const [newCategory, setNewCategory] = useState('')
  const [form, setForm] = useState({ category_id: '', name: '', description: '', price: '' })

  const load = useCallback(() => api('/admin/categories').then(setCategories).catch((e) => setError(e.message)), [])
  useEffect(() => { load() }, [load])

  // Her işlemden sonra listeyi sunucudan tazele; hata olursa göster.
  const run = (promise) => promise.then(load).then(() => setError('')).catch((e) => setError(e.message))

  function addCategory(e) {
    e.preventDefault()
    run(api('/admin/categories', { method: 'POST', body: { name: newCategory, position: categories.length } }))
    setNewCategory('')
  }

  function addItem(e) {
    e.preventDefault()
    const price = parsePrice(form.price)
    if (price === null) {
      setError('Fiyatı 149,90 gibi yazın.')
      return
    }
    run(api('/admin/menu-items', {
      method: 'POST',
      body: { ...form, category_id: Number(form.category_id), description: form.description || null, price },
    }).then(() => setForm({ ...form, name: '', description: '', price: '' })))
  }

  return (
    <section className="no-print">
      {error && <p className="error">{error}</p>}

      <form className="row" onSubmit={addCategory}>
        <input value={newCategory} onChange={(e) => setNewCategory(e.target.value)} placeholder="Yeni kategori" required />
        <button>Kategori ekle</button>
      </form>

      <form className="item-form" onSubmit={addItem}>
        <select value={form.category_id} onChange={(e) => setForm({ ...form, category_id: e.target.value })} required>
          <option value="">Kategori seçin</option>
          {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
        </select>
        <input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} placeholder="Ürün adı" required />
        <input value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} placeholder="Açıklama (isteğe bağlı)" />
        <input value={form.price} onChange={(e) => setForm({ ...form, price: e.target.value })} placeholder="Fiyat (TL)" inputMode="decimal" required />
        <button>Ürün ekle</button>
      </form>

      {categories.map((c) => (
        <div key={c.id} className="category">
          <h2>
            {c.name}
            <button className="link" onClick={() => confirm(`"${c.name}" ve içindeki ürünler silinsin mi?`) && run(api(`/admin/categories/${c.id}`, { method: 'DELETE' }))}>Sil</button>
          </h2>
          <ul>
            {c.items.map((item) => (
              <li key={item.id} className={item.is_available ? '' : 'sold-out'}>
                <span>{item.name}</span>
                <span>{formatPrice(item.price)}</span>
                <label>
                  <input
                    type="checkbox"
                    checked={item.is_available}
                    onChange={() => run(api(`/admin/menu-items/${item.id}`, { method: 'PATCH', body: { is_available: !item.is_available } }))}
                  />
                  Satışta
                </label>
                <button className="link" onClick={() => run(api(`/admin/menu-items/${item.id}`, { method: 'DELETE' }))}>Sil</button>
              </li>
            ))}
          </ul>
        </div>
      ))}
    </section>
  )
}
