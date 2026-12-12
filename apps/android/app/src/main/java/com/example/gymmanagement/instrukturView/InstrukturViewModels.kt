package com.example.gymmanagement.instrukturView

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import com.example.gymmanagement.api.RetrofitClient
import com.example.gymmanagement.models.BookingKelas
import com.example.gymmanagement.models.Instruktur
import com.example.gymmanagement.models.InstrukturProfile
import com.example.gymmanagement.models.IzinRequest
import com.example.gymmanagement.models.ScheduleItem
import com.example.gymmanagement.models.toScheduleItem
import com.example.gymmanagement.session.Session
import com.example.gymmanagement.ui.BaseViewModel
import com.example.gymmanagement.ui.PagedViewModel

/** Leave requests: the instructor's own upcoming sessions. */
class IzinViewModel : BaseViewModel() {
    private val _classes = MutableLiveData<List<ScheduleItem>>(emptyList())
    val classes: LiveData<List<ScheduleItem>> = _classes

    init {
        load()
    }

    fun load() {
        call("Gagal memuat jadwal.", { RetrofitClient.api.getJadwalHarian(Session.userId) }) { body ->
            _classes.value = body.data.map { it.toScheduleItem() }
        }
    }

    /** The API checks the H-1 deadline and that the session is the instructor's own. */
    fun submit(item: ScheduleItem, reason: String) {
        val request = IzinRequest(id_jadwal_harian = item.id, detail_izin = reason, tanggal_izin = item.date.take(10))
        call("Gagal mengajukan izin.", { RetrofitClient.api.createIzin(request) }) {
            notify("Izin diajukan, menunggu konfirmasi.")
        }
    }
}

class ProfileInstrukturViewModel : BaseViewModel() {
    private val _profile = MutableLiveData<InstrukturProfile>()
    val profile: LiveData<InstrukturProfile> = _profile

    init {
        call("Gagal memuat profil.", { RetrofitClient.api.getInstrukturProfile(Session.userId) }) { body ->
            body.data?.let { _profile.value = it }
        }
    }
}

/** Sessions taught and approved leave, 50 rows per page. */
class HistoryInstrukturViewModel : PagedViewModel<Instruktur>() {
    override suspend fun fetch(page: Int) = RetrofitClient.api.getHistoryInstruktur(Session.userId, page)
}

/** Members booked into the instructor's sessions today. */
class PresensiMemberViewModel : BaseViewModel() {
    private val _bookings = MutableLiveData<List<BookingKelas>>(emptyList())
    val bookings: LiveData<List<BookingKelas>> = _bookings

    init {
        load()
    }

    fun load() {
        call("Gagal memuat data.", { RetrofitClient.api.getPresensiKelas(Session.userId) }) { body ->
            _bookings.value = body.data
        }
    }

    fun markPresent(idBookingKelas: Int) {
        call("Gagal update status.", { RetrofitClient.api.updatePresensiKelas(idBookingKelas) }) { body ->
            notify(body.message ?: "Status berhasil diupdate.")
            load()
        }
    }
}
