import { describe, expect, it } from 'vitest'
import type { GraphNode } from '../../api/knowledge'
import { matchDomains, SPREAD_STEP, spreadLayout } from './graphFocus'

// Nœuds fictifs de test.
const node = (id: string, primaryDomain: string | null, degree = 1): GraphNode => ({
  id,
  type: 'concept',
  title: `Nœud ${id}`,
  slug: id.toLowerCase(),
  primaryDomain,
  epistemicStatus: 'HYP',
  validationStatus: 'PUBLISHED',
  degree,
})

describe('spreadLayout (bouton Étaler)', () => {
  const nodes = [
    node('A1', 'A', 3),
    node('A2', 'A', 1),
    node('A3', 'A', 2),
    node('B1', 'B'),
    node('Z1', null),
    ...Array.from({ length: 7 }, (_, i) => node(`G${i}`, 'G')),
  ]
  const { positions, boxes } = spreadLayout(nodes)

  it('place chaque nœud une seule fois, sans superposition', () => {
    expect(positions.size).toBe(nodes.length)
    const keys = new Set([...positions.values()].map((p) => `${p.x}|${p.y}|${p.z}`))
    expect(keys.size).toBe(nodes.length)
    const pts = [...positions.values()]
    pts.forEach((a, i) =>
      pts.slice(i + 1).forEach((b) => {
        expect(Math.hypot(a.x - b.x, a.y - b.y)).toBeGreaterThanOrEqual(SPREAD_STEP)
      }),
    )
  })

  it('crée une boîte par domaine, sans domaine en dernier, et chaque nœud est dans sa boîte', () => {
    expect(boxes.map((b) => b.code)).toEqual(['A', 'B', 'G', ''])
    expect(boxes.map((b) => b.count)).toEqual([3, 1, 7, 1])
    for (const n of nodes) {
      const box = boxes.find((b) => b.code === (n.primaryDomain ?? ''))!
      const p = positions.get(n.id)!
      expect(Math.abs(p.x - box.x)).toBeLessThan(box.width / 2)
      expect(Math.abs(p.y - box.y)).toBeLessThan(box.height / 2)
    }
  })

  it('ordonne les sphères d’une boîte par degré décroissant', () => {
    const a1 = positions.get('A1')!
    const a3 = positions.get('A3')!
    const a2 = positions.get('A2')!
    expect(a1.x).toBeLessThan(a3.x)
    expect(a3.x).toBeLessThan(a2.x)
  })

  it('met plus de rangées que de colonnes sur un écran en portrait', () => {
    const many = Array.from({ length: 12 }, (_, i) => node(`P${i}`, `D${i}`))
    const columnsOf = (aspect: number) =>
      new Set(spreadLayout(many, SPREAD_STEP, aspect).boxes.map((b) => b.x)).size
    expect(columnsOf(1)).toBeGreaterThan(columnsOf(0.5))
    expect(columnsOf(0.5)).toBeLessThan(12 / columnsOf(0.5))
  })

  it('reste vide sans nœud', () => {
    expect(spreadLayout([])).toEqual({ positions: new Map(), boxes: [] })
  })
})

describe('matchDomains', () => {
  const labels = new Map([
    ['D1', 'Santé publique'],
    ['D10', 'Économie'],
    ['D2', 'Climat'],
  ])
  it('trouve un thème par libellé, sans accents', () => {
    expect(matchDomains(labels, 'sante')).toEqual([['D1', 'Santé publique']])
    expect(matchDomains(labels, 'ECONO')).toEqual([['D10', 'Économie']])
  })
  it('trouve un thème par code exact', () => {
    expect(matchDomains(labels, 'd2')).toEqual([['D2', 'Climat']])
  })
  it('ignore les requêtes trop courtes', () => {
    expect(matchDomains(labels, 'c')).toEqual([])
  })
})
