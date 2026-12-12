package com.example.gymmanagement

import android.app.Application
import android.content.Intent
import android.os.Handler
import android.os.Looper
import android.widget.Toast
import com.example.gymmanagement.api.RetrofitClient
import com.example.gymmanagement.session.Session

class GymManagementApp : Application() {
    override fun onCreate() {
        super.onCreate()
        Session.init(this)
        RetrofitClient.init(this)

        // An expired or revoked token sends the user back to the login screen
        RetrofitClient.onSessionExpired = {
            Handler(Looper.getMainLooper()).post {
                Toast.makeText(this, "Sesi berakhir, silakan login lagi.", Toast.LENGTH_LONG).show()
                startActivity(
                    Intent(this, MainActivity::class.java)
                        .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK)
                )
            }
        }
    }
}
