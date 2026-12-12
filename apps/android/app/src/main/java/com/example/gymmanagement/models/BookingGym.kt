package com.example.gymmanagement.models

data class BookingGym(
    val id_member: Int = 0,
    val tanggal: String = "",
    val slot_waktu: String = "",
    val id_booking_gym: Int? = null,
    val status: Int? = null,
)

/** One 2-hour gym slot on a date, from GET slotGym?tanggal= */
data class GymSlot(
    val slot_waktu: String = "",
    val terisi: Int = 0,
    val kapasitas: Int = 0,
    val tersedia: Int = 0,
)
