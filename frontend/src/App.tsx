import { lazy, Suspense } from 'react'
import { Route, Routes } from 'react-router'
import { HomePage } from './pages/HomePage'
import { LoginPage } from './features/auth/LoginPage'
import { ArticlePage } from './features/encyclopedia/ArticlePage'
import { EncyclopediaPage } from './features/encyclopedia/EncyclopediaPage'
import { ArticlePermalink, NodePermalink } from './features/permalink/PermalinkRedirect'
import { NotFoundPage } from './pages/NotFoundPage'

// Modules lourds chargés à la demande : graphe 3D et éditeur.
const NeuralPage = lazy(() => import('./features/neural/NeuralPage').then((m) => ({ default: m.NeuralPage })))
const ArticleEditorPage = lazy(() =>
  import('./features/editor/ArticleEditorPage').then((m) => ({ default: m.ArticleEditorPage })),
)

function Loading() {
  return (
    <p role="status" className="p-8 text-sm text-riss-muted">
      Chargement…
    </p>
  )
}

export function App() {
  return (
    <Suspense fallback={<Loading />}>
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
    </Suspense>
  )
}
