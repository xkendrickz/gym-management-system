package com.example.gymmanagement

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import com.example.gymmanagement.api.RetrofitClient
import com.example.gymmanagement.models.Auth
import com.example.gymmanagement.session.Session
import com.example.gymmanagement.ui.BaseViewModel
import com.example.gymmanagement.ui.Event

class LoginViewModel : BaseViewModel() {
    /** The signed-in account type: member, instruktur or pegawai. */
    private val _loggedIn = MutableLiveData<Event<String>>()
    val loggedIn: LiveData<Event<String>> = _loggedIn

    fun login(username: String, password: String) {
        // A login never carries an old token
        Session.clear()
        // The API explains refusals itself: wrong password, too many attempts, kasir
        call("Login gagal.", { RetrofitClient.api.login(Auth(username = username, password = password)) }) { body ->
            val data = body.data
            val userId = when (data.userType) {
                "pegawai" -> data.user.id_pegawai
                "member" -> data.user.id_member
                "instruktur" -> data.user.id_instruktur
                else -> null
            } ?: -1

            Session.save(data.token, data.expires_at, data.userType, userId)
            _loggedIn.value = Event(data.userType)
        }
    }
}
