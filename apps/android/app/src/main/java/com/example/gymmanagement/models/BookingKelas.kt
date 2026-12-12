package com.example.gymmanagement.models

/** A member booked into one of the instructor's sessions today, from GET presensiKelas/{id}. */
data class BookingKelas(
    val nama_kelas: String? = null,
    val nama_instruktur: String? = null,
    val nama_member: String? = null,
    val id_booking_kelas: Int? = null,
    val jenis: String? = null,
    val status: Int? = null,
)
