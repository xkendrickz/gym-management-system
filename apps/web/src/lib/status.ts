// The API's status enums by name (app/Enums). `satisfies` fails the type
// check if the contract's values change.
import type {
  ClassBookingStatus,
  GymBookingStatus,
  LeaveStatus,
  SessionStatus,
  TransactionType,
  VoidStatus,
} from '@/api/types'

export const SESSION = { Normal: 0, Libur: 1, Digantikan: 2 } as const satisfies Record<
  string,
  SessionStatus
>

export const CLASS_BOOKING = {
  Booked: 0,
  Attended: 1,
  Cancelled: 2,
  Libur: 3,
} as const satisfies Record<string, ClassBookingStatus>

export const GYM_BOOKING = { Booked: 0, Attended: 1, Cancelled: 2 } as const satisfies Record<
  string,
  GymBookingStatus
>

export const LEAVE = { Pending: 0, Approved: 1, Rejected: 2 } as const satisfies Record<
  string,
  LeaveStatus
>

export const VOID = { Pending: 0, Approved: 1, Rejected: 2 } as const satisfies Record<
  string,
  VoidStatus
>

export const TRANSACTION_LABEL: Record<TransactionType, string> = {
  aktivasi: 'Aktivasi',
  depositReguler: 'Deposit reguler',
  depositKelas: 'Deposit kelas',
}

export const CLASS_BOOKING_LABEL: Record<ClassBookingStatus, string> = {
  0: 'Terdaftar',
  1: 'Hadir',
  2: 'Dibatalkan',
  3: 'Libur',
}
