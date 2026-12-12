package com.example.gymflow_android.api

import com.example.gymflow_android.models.ApiMessage
import com.google.gson.Gson
import retrofit2.Response

/** The API's own error message (e.g. "Kuota kelas sudah penuh."), or [fallback]. */
fun Response<*>.apiMessage(fallback: String): String = try {
    errorBody()?.string()
        ?.let { Gson().fromJson(it, ApiMessage::class.java)?.message }
        ?: fallback
} catch (e: Exception) {
    fallback
}
