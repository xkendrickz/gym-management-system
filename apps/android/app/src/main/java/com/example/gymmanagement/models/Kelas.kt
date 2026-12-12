package com.example.gymmanagement.models

/** One of today's sessions, from GET presensiInstruktur (MO). */
data class Kelas(
    val nama_instruktur: String? = null,
    val nama_kelas: String? = null,
    val id_jadwal_harian: Int = 0,
    val jam: String? = null,
)
