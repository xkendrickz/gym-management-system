package com.example.gymmanagement.memberView.fragments

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import com.example.gymmanagement.api.RetrofitClient
import com.example.gymmanagement.models.BookingKelasRequest
import com.example.gymmanagement.models.ScheduleItem
import com.example.gymmanagement.models.toScheduleItem
import com.example.gymmanagement.session.Session
import com.example.gymmanagement.ui.BaseViewModel

/**
 * Class booking: upcoming sessions and the member's own bookings. The API
 * pays from a class package first, then from the regular deposit.
 */
class ClassViewModel : BaseViewModel() {
    private val _classes = MutableLiveData<List<ScheduleItem>>(emptyList())
    val classes: LiveData<List<ScheduleItem>> = _classes

    private val _myBookings = MutableLiveData<List<ScheduleItem>>(emptyList())
    val myBookings: LiveData<List<ScheduleItem>> = _myBookings

    init {
        load()
    }

    fun load() {
        call("Gagal memuat jadwal.", { RetrofitClient.api.getJadwalHarian() }) { body ->
            _classes.value = body.data.map { it.toScheduleItem() }
        }
        call("Gagal memuat booking.", { RetrofitClient.api.getBookingKelas(Session.userId) }) { body ->
            _myBookings.value = body.data.map { it.toScheduleItem() }
        }
    }

    fun book(idJadwalHarian: Int) {
        call("Gagal booking kelas.", { RetrofitClient.api.createBookingKelas(BookingKelasRequest(idJadwalHarian)) }) { body ->
            notify(body.message ?: "Booking kelas berhasil.")
            load()
        }
    }

    fun cancel(idBookingKelas: Int) {
        call("Gagal membatalkan booking.", { RetrofitClient.api.cancelBookingKelas(idBookingKelas) }) {
            notify("Booking dibatalkan.")
            load()
        }
    }
}
