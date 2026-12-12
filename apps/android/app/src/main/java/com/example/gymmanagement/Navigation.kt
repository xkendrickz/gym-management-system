package com.example.gymmanagement

import android.app.Activity
import android.content.Context
import android.content.Intent
import androidx.lifecycle.lifecycleScope
import androidx.appcompat.app.AppCompatActivity
import com.example.gymmanagement.api.RetrofitClient
import com.example.gymmanagement.instrukturView.HomeInstrukturActivity
import com.example.gymmanagement.memberView.HomeMemberActivity
import com.example.gymmanagement.pegawaiView.HomePegawaiActivity
import com.example.gymmanagement.session.Session
import kotlinx.coroutines.launch

/** The home screen for an account type, or null for an unknown type. */
fun homeIntent(context: Context, userType: String?): Intent? = when (userType) {
    "pegawai" -> Intent(context, HomePegawaiActivity::class.java)
    "member" -> Intent(context, HomeMemberActivity::class.java)
    "instruktur" -> Intent(context, HomeInstrukturActivity::class.java)
    else -> null
}

/** Revoke the token on the API, forget it here and go back to login. */
fun Activity.logout() {
    val activity = this
    fun leave() {
        Session.clear()
        startActivity(
            Intent(activity, MainActivity::class.java)
                .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK)
        )
        finish()
    }

    if (activity is AppCompatActivity) {
        activity.lifecycleScope.launch {
            try {
                RetrofitClient.api.logout()
            } catch (e: Exception) {
                // Offline: the token still expires on the server
            }
            leave()
        }
    } else {
        leave()
    }
}
