package com.example.gymflow_android.models

/** A dated class session from GET jadwalHarian. */
data class JadwalHarian(
    val id_jadwal_harian: Int = 0,
    val hari: String? = null,
    val jam: String? = null,
    val nama_kelas: String? = null,
    val nama_instruktur: String? = null,
    val tarif: String? = null,
    // Non-null when the class is cancelled because the instructor's leave was approved
    val status: String? = null,
)

data class JadwalHarianListResponse(val data: List<JadwalHarian>)

data class BookingKelasRequest(val id_jadwal_harian: Int)

/** One of the member's upcoming class bookings, from GET bookingKelas/{id_member}. */
data class MyBookingKelas(
    val id_booking_kelas: Int = 0,
    val no_booking: String? = null,
    val jenis: String? = null,
    val hari: String? = null,
    val jam: String? = null,
    val nama_kelas: String? = null,
    val nama_instruktur: String? = null,
)

data class MyBookingKelasListResponse(val data: List<MyBookingKelas>)

data class IzinRequest(
    val id_jadwal_harian: Int,
    val detail_izin: String,
    val tanggal_izin: String,
)

/** Error bodies from the API carry a message. */
data class ApiMessage(val message: String? = null)
