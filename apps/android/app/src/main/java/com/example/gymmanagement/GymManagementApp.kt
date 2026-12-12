package com.example.gymmanagement

import android.app.Application
import com.example.gymmanagement.api.RetrofitClient

class GymManagementApp : Application() {
    override fun onCreate() {
        super.onCreate()
        RetrofitClient.init(this)
    }
}
