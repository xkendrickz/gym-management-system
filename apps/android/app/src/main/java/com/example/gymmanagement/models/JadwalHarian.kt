package com.example.gymmanagement.models

/** A dated class session from GET jadwalHarian. */
data class JadwalHarian(
    val id_jadwal_harian: Int = 0,
    val hari: String? = null,
    val jam: String? = null,
    val nama_kelas: String? = null,
    // The teacher: the substitute when there is one
    val nama_instruktur: String? = null,
    val nama_instruktur_pengganti: String? = null,
    val tarif: String? = null,
    // 0 Normal, 1 Libur, 2 Digantikan
    val status_jadwal: Int? = null,
    // Non-null when the class is off (Libur), holding the reason
    val status: String? = null,
) {
    val isLibur: Boolean get() = status != null || status_jadwal == 1
}

/** A weekly slot from GET jadwalPublik, the guest screen's schedule. */
data class JadwalPublik(
    val hari: String? = null,
    val jam: String? = null,
    val nama_kelas: String? = null,
    val nama_instruktur: String? = null,
    val tarif: String? = null,
)

data class BookingKelasRequest(val id_jadwal_harian: Int)

/** One of the member's upcoming class bookings, from GET bookingKelas/{id_member}. */
data class MyBookingKelas(
    val id_booking_kelas: Int = 0,
    val no_booking: String? = null,
    val jenis: String? = null,
    val harga: String? = null,
    // 0 booked, 3 the class is off (Libur) and the booking was refunded
    val status: Int? = null,
    val hari: String? = null,
    val jam: String? = null,
    val nama_kelas: String? = null,
    val nama_instruktur: String? = null,
) {
    val isLibur: Boolean get() = status == 3
}

data class IzinRequest(
    val id_jadwal_harian: Int,
    val detail_izin: String,
    val tanggal_izin: String,
)
