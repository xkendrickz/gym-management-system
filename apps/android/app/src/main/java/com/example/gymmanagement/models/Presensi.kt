package com.example.gymmanagement.models

/** One row of GET historyMemberPresensi/{id}. */
data class Presensi(
    val nama_aktivitas: String? = null,
    val tanggal: String? = null,
    val jenis: String? = null,
    val status: String? = null,
    val kelas: String? = null,
)
