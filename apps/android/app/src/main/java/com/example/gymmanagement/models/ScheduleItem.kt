package com.example.gymmanagement.models

import com.example.gymmanagement.ui.Format

/** One row of the schedule list (ScheduleAdapter). */
data class ScheduleItem(
    val title: String = "",
    val description: String = "",
    val id: Int = 0,
    val date: String = "",
    // Libur: shown, but nothing can be booked or asked for it
    val off: Boolean = false,
)

fun JadwalHarian.toScheduleItem(): ScheduleItem {
    val waktu = "${Format.hariTanggal(hari)} · ${Format.jam(jam)}"
    val pengajar = when {
        isLibur -> "Libur" + (status?.takeIf { it != "Libur" }?.let { ": $it" } ?: "")
        nama_instruktur_pengganti != null -> "${nama_instruktur ?: ""} (pengganti)"
        else -> nama_instruktur ?: ""
    }
    val harga = tarif?.let { "\n${Format.rupiah(it)}" } ?: ""
    return ScheduleItem(
        title = nama_kelas ?: "-",
        description = "$waktu\n$pengajar$harga",
        id = id_jadwal_harian,
        date = hari ?: "",
        off = isLibur,
    )
}

fun JadwalPublik.toScheduleItem(): ScheduleItem = ScheduleItem(
    title = nama_kelas ?: "-",
    description = "${Format.namaHari(hari)} · ${Format.jam(jam)}\n${nama_instruktur ?: ""}\n${Format.rupiah(tarif)}",
)

fun MyBookingKelas.toScheduleItem(): ScheduleItem {
    val waktu = "${Format.hariTanggal(hari)} · ${Format.jam(jam)}"
    val keterangan = if (isLibur) "Libur, pembayaran dikembalikan" else "${nama_instruktur ?: ""} · ${jenis ?: ""}"
    return ScheduleItem(
        title = nama_kelas ?: "-",
        description = "$waktu\n$keterangan",
        id = id_booking_kelas,
        date = hari ?: "",
        off = isLibur,
    )
}
