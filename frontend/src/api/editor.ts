import { sendJson } from './auth'
import type { Article, ArticleContent } from './knowledge'
import { enc } from './knowledge'

export type EditorArticle = Article & { visibility: 'PUBLIC' | 'PRIVATE' | string; nodeTitle: string }

export type ArticleInput = {
  node?: string
  baseRevision?: number
  title: string
  subtitle: string | null
  comment: string | null
  content: ArticleContent
}

export const editor = {
  article: (id: string) => sendJson<EditorArticle>('GET', `/api/v1/editor/articles/${enc(id)}`),
  create: (input: ArticleInput, csrf: string | null) =>
    sendJson<EditorArticle>('POST', '/api/v1/editor/articles', input, csrf),
  update: (id: string, input: ArticleInput, csrf: string | null) =>
    sendJson<EditorArticle>('PUT', `/api/v1/editor/articles/${enc(id)}`, input, csrf),
}
