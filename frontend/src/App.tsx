import { Route, Routes } from 'react-router'
import { HomePage } from './pages/HomePage'
import { PlaceholderPage } from './pages/PlaceholderPage'

export function App() {
  return (
    <Routes>
      <Route path="/" element={<HomePage />} />
      <Route path="/encyclopedia/*" element={<PlaceholderPage title="Encyclopédie" phase="F4" />} />
      <Route path="/neural/*" element={<PlaceholderPage title="RISS NEURAL" phase="F5" />} />
      <Route path="*" element={<PlaceholderPage title="Page introuvable" phase="—" />} />
    </Routes>
  )
}
