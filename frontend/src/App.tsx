import { Route, Routes } from 'react-router'
import { HomePage } from './pages/HomePage'
import { NeuralPage } from './features/neural/NeuralPage'
import { PlaceholderPage } from './pages/PlaceholderPage'

export function App() {
  return (
    <Routes>
      <Route path="/" element={<HomePage />} />
      <Route path="/encyclopedia/*" element={<PlaceholderPage title="Encyclopédie" phase="F4" />} />
      <Route path="/neural" element={<NeuralPage />} />
      <Route path="/neural/:nodeId" element={<NeuralPage />} />
      <Route path="*" element={<PlaceholderPage title="Page introuvable" phase="—" />} />
    </Routes>
  )
}
