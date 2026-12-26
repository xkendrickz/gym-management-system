// Thin typed calls over the axios instance. Every answer is
// {message, data, meta?} (DPPL 5.1); these return the part a screen needs.
import api from '@/lib/axios'
import type { operations } from './schema'
import type { Data, Envelope, Meta, PageMeta } from './types'

export type Query = Record<string, string | number | null | undefined>

/** One page of a paginated list (NFR-PRF-01). */
export interface Page<T, M extends PageMeta = PageMeta> {
  items: T[]
  meta: M
}

/** The answer to a change: the API's message and the saved record. */
export interface Saved<T> {
  message: string
  data: T
}

/** The JSON body an operation accepts, from the contract. */
export type Input<Op extends keyof operations> = operations[Op] extends {
  requestBody?: { content: { 'application/json': infer B } }
}
  ? B
  : never

/**
 * Form state allowed as a body: the contract's fields, where a field may
 * still hold the text or empty value of its input. The API validates.
 */
export type FormOf<B> = { [K in keyof B]?: B[K] | string | number | null }

export async function get<T>(url: string, params?: Query): Promise<T> {
  return (await api.get<Envelope<T>>(url, { params })).data.data
}

export async function page<T, M extends PageMeta = PageMeta>(
  url: string,
  params?: Query,
): Promise<Page<T, M>> {
  const body = (await api.get<Envelope<T[], M>>(url, { params })).data
  const items = body.data
  return {
    items,
    meta:
      body.meta ?? ({ page: 1, per_page: items.length, total: items.length, last_page: 1 } as M),
  }
}

export async function send<T>(
  method: 'post' | 'put' | 'delete',
  url: string,
  body?: object,
): Promise<Saved<T>> {
  const res =
    method === 'delete'
      ? await api.delete<Envelope<T>>(url)
      : await api[method]<Envelope<T>>(url, body ?? {})
  return { message: res.data.message, data: res.data.data }
}

/** A report: its rows and its meta (period, print date, totals). */
export async function report<Op extends keyof operations>(
  url: string,
): Promise<{ data: Data<Op>; meta: Meta<Op> }> {
  return (await api.get<{ data: Data<Op>; meta: Meta<Op> }>(url)).data
}
