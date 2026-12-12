package com.example.gymmanagement.pegawaiView

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import com.example.gymmanagement.api.RetrofitClient
import com.example.gymmanagement.models.Kelas
import com.example.gymmanagement.models.PegawaiProfile
import com.example.gymmanagement.models.PresensiInstruktur
import com.example.gymmanagement.session.Session
import com.example.gymmanagement.ui.BaseViewModel

/** Today's sessions that take place, for the MO to record. */
class KelasViewModel : BaseViewModel() {
    private val _kelas = MutableLiveData<List<Kelas>>(emptyList())
    val kelas: LiveData<List<Kelas>> = _kelas

    init {
        load()
    }

    fun load() {
        call("Gagal memuat data.", { RetrofitClient.api.getPresensiInstruktur() }) { body ->
            _kelas.value = body.data
            if (body.data.isEmpty()) notify("Tidak ada kelas hari ini.")
        }
    }
}

/** Records when the instructor started and ended a session; lateness is computed by the API. */
class PresensiInstrukturViewModel : BaseViewModel() {
    private val _saved = MutableLiveData(false)
    val saved: LiveData<Boolean> = _saved

    fun save(idJadwalHarian: Int, mulai: String, selesai: String) {
        val body = PresensiInstruktur(id_jadwal_harian = idJadwalHarian, mulai_kelas = mulai, selesai_kelas = selesai)
        call("Gagal menyimpan presensi.", { RetrofitClient.api.createPresensiInstruktur(body) }) {
            notify("Presensi instruktur tersimpan.")
            _saved.value = true
        }
    }
}

class ProfilePegawaiViewModel : BaseViewModel() {
    private val _profile = MutableLiveData<PegawaiProfile>()
    val profile: LiveData<PegawaiProfile> = _profile

    init {
        call("Gagal memuat profil.", { RetrofitClient.api.getPegawaiProfile(Session.userId) }) { body ->
            body.data?.let { _profile.value = it }
        }
    }
}
