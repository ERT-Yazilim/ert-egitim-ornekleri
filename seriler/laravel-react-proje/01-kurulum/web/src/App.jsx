import { useEffect, useState } from 'react'
import { api } from './api'
import './App.css'

export default function App() {
  const [tasks, setTasks] = useState([])
  const [title, setTitle] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  // Sayfa açılınca görevleri getir.
  useEffect(() => {
    api('/tasks')
      .then(setTasks)
      .catch((e) => setError(e.message))
      .finally(() => setLoading(false))
  }, [])

  async function add(event) {
    event.preventDefault()
    setError('')
    try {
      const task = await api('/tasks', { method: 'POST', body: { title } })
      setTasks((list) => [task, ...list])
      setTitle('')
    } catch (e) {
      setError(e.message)
    }
  }

  async function toggle(task) {
    try {
      const updated = await api(`/tasks/${task.id}`, { method: 'PATCH', body: { done: !task.done } })
      setTasks((list) => list.map((t) => (t.id === task.id ? updated : t)))
    } catch (e) {
      setError(e.message)
    }
  }

  async function remove(task) {
    try {
      await api(`/tasks/${task.id}`, { method: 'DELETE' })
      setTasks((list) => list.filter((t) => t.id !== task.id))
    } catch (e) {
      setError(e.message)
    }
  }

  return (
    <main className="app">
      <h1>Görevler</h1>

      <form onSubmit={add} className="add">
        <input
          value={title}
          onChange={(e) => setTitle(e.target.value)}
          placeholder="Yeni görev"
          aria-label="Yeni görev"
          maxLength={200}
        />
        <button type="submit">Ekle</button>
      </form>

      {error && <p className="error" role="alert">{error}</p>}
      {loading && <p>Yükleniyor…</p>}
      {!loading && tasks.length === 0 && <p>Henüz görev yok.</p>}

      <ul className="tasks">
        {tasks.map((task) => (
          <li key={task.id} className={task.done ? 'done' : ''}>
            <label>
              <input type="checkbox" checked={task.done} onChange={() => toggle(task)} />
              {task.title}
            </label>
            <button type="button" onClick={() => remove(task)} aria-label={`${task.title} görevini sil`}>
              Sil
            </button>
          </li>
        ))}
      </ul>
    </main>
  )
}
