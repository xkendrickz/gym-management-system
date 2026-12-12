package com.example.gymmanagement.ui

import java.text.DecimalFormat
import java.text.DecimalFormatSymbols
import java.time.LocalDate
import java.util.Locale

/** Display formats from NFR-USE-01: Rp 3.000.000, dd/mm/yyyy, 08:00, Indonesian day names. */
object Format {
    private val HARI = arrayOf("Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu")
    private val DATE = Regex("""^(\d{4})-(\d{2})-(\d{2})""")
    private val TIME = Regex("""(\d{1,2}):(\d{2})""")

    private val number = DecimalFormat("#,##0", DecimalFormatSymbols(Locale.ROOT).apply {
        groupingSeparator = '.'
        decimalSeparator = ','
    })

    /** 3000000 -> "Rp 3.000.000" */
    fun rupiah(value: Number?): String = if (value == null) "—" else "Rp " + number.format(value.toDouble())

    /** "3000000.00" -> "Rp 3.000.000"; text that is not a number is kept */
    fun rupiah(value: String?): String {
        if (value.isNullOrBlank()) return "—"
        return value.toDoubleOrNull()?.let { rupiah(it) } ?: value
    }

    /** "2026-12-14" or "2026-12-14 09:30:00" -> "14/12/2026"; other text is kept */
    fun tanggal(value: String?): String {
        if (value.isNullOrBlank()) return "—"
        val m = DATE.find(value) ?: return value
        return "${m.groupValues[3]}/${m.groupValues[2]}/${m.groupValues[1]}"
    }

    /** "2026-12-14" -> "Senin, 14/12/2026" */
    fun hariTanggal(value: String?): String {
        if (value.isNullOrBlank()) return "—"
        val m = DATE.find(value) ?: return value
        val date = try {
            LocalDate.of(m.groupValues[1].toInt(), m.groupValues[2].toInt(), m.groupValues[3].toInt())
        } catch (e: Exception) {
            return tanggal(value)
        }
        return "${HARI[date.dayOfWeek.value - 1]}, ${tanggal(value)}"
    }

    /** "08:00:00" or "8:00" -> "08:00" */
    fun jam(value: String?): String {
        if (value.isNullOrBlank()) return "—"
        val m = TIME.find(value) ?: return value
        return m.groupValues[1].padStart(2, '0') + ":" + m.groupValues[2]
    }

    /** Hour and minute from a picker -> "07:05", the form the API validates (H:i). */
    fun jam(hour: Int, minute: Int): String = "%02d:%02d".format(hour, minute)

    /** Weekday names in jadwal umum are stored in English. */
    fun namaHari(day: String?): String = when (day?.lowercase(Locale.ROOT)) {
        "monday" -> "Senin"
        "tuesday" -> "Selasa"
        "wednesday" -> "Rabu"
        "thursday" -> "Kamis"
        "friday" -> "Jumat"
        "saturday" -> "Sabtu"
        "sunday" -> "Minggu"
        else -> day ?: "—"
    }
}
