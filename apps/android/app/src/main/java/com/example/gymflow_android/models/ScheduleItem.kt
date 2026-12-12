package com.example.gymflow_android.models

data class ScheduleItem(
    val title: String = "",
    val description: String = "",
    val id: Int = 0,
    val date: String = "",
)

fun JadwalHarian.toScheduleItem(): ScheduleItem {
    val waktu = listOfNotNull(hari, jam?.take(5)).joinToString(" · ")
    val libur = if (status != null) "\nLibur: $status" else ""
    return ScheduleItem(
        title = nama_kelas ?: "-",
        description = "$waktu\n${nama_instruktur ?: ""}$libur",
        id = id_jadwal_harian,
        date = hari ?: "",
    )
}
