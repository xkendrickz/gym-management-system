package com.example.gymmanagement.models

/** One row of GET historyInstruktur/{id}: a session taught, or approved leave. */
data class Instruktur(
    val nama_kelas: String? = null,
    val hari: String? = null,
    val izin: String? = null,
    val mulai_kelas: String? = null,
    val selesai_kelas: String? = null,
    val terlambat_menit: Int? = null,
)

data class InstrukturProfile(
    val id_instruktur: Int? = null,
    val nama_instruktur: String? = null,
    val tanggal_lahir: String? = null,
    // Minutes late this month
    val waktu_terlambat: Int? = null,
)
