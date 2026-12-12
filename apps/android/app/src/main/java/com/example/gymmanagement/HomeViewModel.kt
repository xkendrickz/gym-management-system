package com.example.gymmanagement

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import com.example.gymmanagement.api.RetrofitClient
import com.example.gymmanagement.models.ScheduleItem
import com.example.gymmanagement.models.toScheduleItem
import com.example.gymmanagement.session.Session
import com.example.gymmanagement.ui.BaseViewModel

/** Sessions in the next 7 days; instructors see only the classes they teach. */
class HomeViewModel : BaseViewModel() {
    private val _schedule = MutableLiveData<List<ScheduleItem>>()
    val schedule: LiveData<List<ScheduleItem>> = _schedule

    init {
        load()
    }

    fun load() {
        val idInstruktur = if (Session.userType == "instruktur") Session.userId.takeIf { it > 0 } else null
        call("Gagal memuat jadwal.", { RetrofitClient.api.getJadwalHarian(idInstruktur) }) { body ->
            _schedule.value = body.data.map { it.toScheduleItem() }
        }
    }
}
