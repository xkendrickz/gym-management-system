import axios from 'axios'
import type { ApiErrorBody } from '@/api/types'

/** The API's error body ({message, errors}) of a failed request, if any. */
export function apiError(error: unknown): ApiErrorBody | undefined {
  if (axios.isAxiosError<ApiErrorBody>(error)) return error.response?.data
  // Anything else shaped like an axios error (e.g. a test double)
  if (typeof error === 'object' && error !== null && 'response' in error) {
    return (error as { response?: { data?: ApiErrorBody } }).response?.data
  }
  return undefined
}

/** The HTTP status of a failed request; undefined when no answer came. */
export function statusOf(error: unknown): number | undefined {
  if (typeof error === 'object' && error !== null && 'response' in error) {
    return (error as { response?: { status?: number } }).response?.status
  }
  return undefined
}
