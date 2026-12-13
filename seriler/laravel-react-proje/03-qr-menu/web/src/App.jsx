import Menu from './Menu'
import Admin from './Admin'

// Ayrı bir yönlendirme kütüphanesi kurmadan iki sayfa:
// /          müşterinin gördüğü menü (QR kod buraya gelir)
// /yonetim   yönetim paneli
export default function App() {
  return window.location.pathname.startsWith('/yonetim') ? <Admin /> : <Menu />
}
