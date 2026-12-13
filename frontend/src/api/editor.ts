import { sendJson } from './auth'
import type { Article, ArticleContent, Relation } from './knowledge'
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

export type RelationInput = {
  source: string
  target: string
  targetKind: 'entry' | 'domain'
  type: string
  direction?: string
  epistemicStatus: string
  description: string | null
  justification: string | null
}

export const editorRelations = {
  create: (input: RelationInput, csrf: string | null) =>
    sendJson<Relation>('POST', '/api/v1/editor/relations', input, csrf),
}

export type InboxTarget = 'INBOX' | 'DOMAIN' | 'NODE'

export type InboxInput = {
  verbatim: string
  kind: string
  target: InboxTarget
  targetRef: string | null
  origin: string
}

export type InboxItem = InboxInput & {
  id: string
  visibility: string
  triageStatus: string
  createdBy: string
  createdAt: string
}

export const editorInbox = {
  create: (input: InboxInput, csrf: string | null) =>
    sendJson<InboxItem>('POST', '/api/v1/editor/inbox', input, csrf),
}
