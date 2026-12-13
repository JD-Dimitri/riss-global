import { Route, Routes } from 'react-router'
import { HomePage } from './pages/HomePage'
import { LoginPage } from './features/auth/LoginPage'
import { ArticleEditorPage } from './features/editor/ArticleEditorPage'
import { ArticlePage } from './features/encyclopedia/ArticlePage'
import { EncyclopediaPage } from './features/encyclopedia/EncyclopediaPage'
import { ArticlePermalink, NodePermalink } from './features/permalink/PermalinkRedirect'
import { NeuralPage } from './features/neural/NeuralPage'
import { NotFoundPage } from './pages/NotFoundPage'

export function App() {
  return (
    <Routes>
      <Route path="/" element={<HomePage />} />
      <Route path="/encyclopedia" element={<EncyclopediaPage />} />
      <Route path="/encyclopedia/new" element={<ArticleEditorPage />} />
      <Route path="/encyclopedia/:articleId" element={<ArticlePage />} />
      <Route path="/encyclopedia/:articleId/edit" element={<ArticleEditorPage />} />
      <Route path="/encyclopedia/:articleId/revisions/:revision" element={<ArticlePage />} />
      <Route path="/n/:id" element={<NodePermalink />} />
      <Route path="/a/:id" element={<ArticlePermalink />} />
      <Route path="/login" element={<LoginPage />} />
      <Route path="/neural" element={<NeuralPage />} />
      <Route path="/neural/:nodeId" element={<NeuralPage />} />
      <Route path="*" element={<NotFoundPage />} />
    </Routes>
  )
}
