package com.example.gymmanagement.memberView.fragments

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import com.example.gymmanagement.api.RetrofitClient
import com.example.gymmanagement.models.Member
import com.example.gymmanagement.models.Presensi
import com.example.gymmanagement.models.Transaksi
import com.example.gymmanagement.session.Session
import com.example.gymmanagement.ui.BaseViewModel
import com.example.gymmanagement.ui.PagedViewModel

class ProfileMemberViewModel : BaseViewModel() {
    private val _member = MutableLiveData<Member>()
    val member: LiveData<Member> = _member

    init {
        load()
    }

    fun load() {
        call("Gagal memuat profil.", { RetrofitClient.api.getMemberProfile(Session.userId) }) { body ->
            body.data?.let { _member.value = it }
        }
    }
}

/** Transaction history, 50 rows per page. */
class HistoryTransaksiViewModel : PagedViewModel<Transaksi>() {
    override suspend fun fetch(page: Int) = RetrofitClient.api.getHistoryTransaksi(Session.userId, page)
}

/** Attendance history, 50 rows per page. */
class HistoryPresensiViewModel : PagedViewModel<Presensi>() {
    override suspend fun fetch(page: Int) = RetrofitClient.api.getHistoryPresensi(Session.userId, page)
}
