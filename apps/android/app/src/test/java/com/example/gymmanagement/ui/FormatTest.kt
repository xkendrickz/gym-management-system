package com.example.gymmanagement.ui

import org.junit.Assert.assertEquals
import org.junit.Test

/** NFR-USE-01: Indonesian money, date and time formats in the app. */
class FormatTest {
    @Test
    fun nfrUse01_rupiahUsesDotsAndNoDecimals() {
        assertEquals("Rp 3.000.000", Format.rupiah(3000000))
        assertEquals("Rp 50.000", Format.rupiah("50000.00"))
        assertEquals("Rp 0", Format.rupiah(0.0))
        assertEquals("—", Format.rupiah(null as String?))
        assertEquals("gratis", Format.rupiah("gratis"))
    }

    @Test
    fun nfrUse01_datesShowAsDayMonthYear() {
        assertEquals("14/12/2026", Format.tanggal("2026-12-14"))
        assertEquals("14/12/2026", Format.tanggal("2026-12-14 09:30:00"))
        assertEquals("Senin, 14/12/2026", Format.hariTanggal("2026-12-14"))
        assertEquals("Minggu, 20/12/2026", Format.hariTanggal("2026-12-20"))
        assertEquals("—", Format.tanggal(""))
    }

    @Test
    fun nfrUse01_timesShowHoursAndMinutes() {
        assertEquals("08:00", Format.jam("08:00:00"))
        assertEquals("07:05", Format.jam("7:05"))
        assertEquals("07:05", Format.jam(7, 5))
        assertEquals("Senin", Format.namaHari("monday"))
    }
}
