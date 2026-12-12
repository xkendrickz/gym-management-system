package com.example.gymmanagement.models

data class Member(
    val id_member: Int? = null,
    val member_id: String? = null,
    val nama_member: String? = null,
    val alamat: String? = null,
    val tanggal_lahir: String? = null,
    val telepon: String? = null,
    val email: String? = null,
    val sisa_deposit_reguler: Double? = null,
    val masa_aktif: String? = null,
    // Usable class packages, one per class
    val paket: List<PaketMember>? = null,
)

data class PaketMember(
    val id_kelas: Int? = null,
    val nama_kelas: String? = null,
    val jumlah_deposit_paket: Int = 0,
    val berlaku_sampai: String? = null,
)
