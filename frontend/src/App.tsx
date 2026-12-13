import { Route, Routes } from 'react-router'
import { HomePage } from './pages/HomePage'
import { ArticlePage } from './features/encyclopedia/ArticlePage'
import { EncyclopediaPage } from './features/encyclopedia/EncyclopediaPage'
import { NeuralPage } from './features/neural/NeuralPage'
import { NotFoundPage } from './pages/NotFoundPage'

export function App() {
  return (
    <Routes>
      <Route path="/" element={<HomePage />} />
      <Route path="/encyclopedia" element={<EncyclopediaPage />} />
      <Route path="/encyclopedia/:articleId" element={<ArticlePage />} />
      <Route path="/encyclopedia/:articleId/revisions/:revision" element={<ArticlePage />} />
      <Route path="/neural" element={<NeuralPage />} />
      <Route path="/neural/:nodeId" element={<NeuralPage />} />
      <Route path="*" element={<NotFoundPage />} />
    </Routes>
  )
}
