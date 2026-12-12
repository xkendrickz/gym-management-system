package com.example.gymmanagement.memberView.fragments

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import com.example.gymmanagement.api.RetrofitClient
import com.example.gymmanagement.models.BookingGym
import com.example.gymmanagement.models.GymSlot
import com.example.gymmanagement.session.Session
import com.example.gymmanagement.ui.BaseViewModel

/**
 * Gym booking: the slots and how full they are come from the API
 * (GET slotGym), which also refuses past dates, dates more than 7 days
 * ahead, full slots and a second booking on one day.
 */
class GymViewModel : BaseViewModel() {
    private val _slots = MutableLiveData<List<GymSlot>>(emptyList())
    val slots: LiveData<List<GymSlot>> = _slots

    private val _bookings = MutableLiveData<List<BookingGym>>(emptyList())
    val bookings: LiveData<List<BookingGym>> = _bookings

    /** Set after a booking is made, so the form can clear. */
    private val _booked = MutableLiveData(0)
    val booked: LiveData<Int> = _booked

    init {
        loadBookings()
    }

    fun loadSlots(tanggal: String) {
        call("Gagal memuat slot.", { RetrofitClient.api.getGymSlots(tanggal) }) { body ->
            _slots.value = body.data
        }
    }

    fun loadBookings() {
        call("Gagal memuat booking.", { RetrofitClient.api.getBookingGymByMember(Session.userId) }) { body ->
            _bookings.value = body.data
        }
    }

    fun book(tanggal: String, slotWaktu: String) {
        val request = BookingGym(id_member = Session.userId, tanggal = tanggal, slot_waktu = slotWaktu)
        call("Gagal membuat booking.", { RetrofitClient.api.createBookingGym(request) }) {
            notify("Booking berhasil ditambahkan.")
            _booked.value = (_booked.value ?: 0) + 1
            loadBookings()
            loadSlots(tanggal)
        }
    }

    fun cancel(booking: BookingGym) {
        val id = booking.id_booking_gym ?: return
        call("Gagal membatalkan booking.", { RetrofitClient.api.cancelBookingGym(id) }) {
            notify("Booking dibatalkan.")
            loadBookings()
        }
    }
}
