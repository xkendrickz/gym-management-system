package com.example.gymmanagement.models

/** One row of GET historyMemberTransaksi/{id}. */
data class Transaksi(
    val nama_aktivitas: String? = null,
    val no_struk: String? = null,
    val tanggal: String? = null,
    val nominal: Double? = null,
    val sesi: Int? = null,
    val kelas: String? = null,
    // Display text, e.g. "Rp 50.000" or "5 sesi"
    val harga: String? = null,
)
