package com.example.gymmanagement.api

import android.content.Context
import com.example.gymmanagement.session.Session
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

object RetrofitClient {
    private const val BASE_URL = "https://gymflow-api-production.up.railway.app/api/"
    // for production: "https://gymflow-api-production.up.railway.app/api/"
    // for development: "https://192.168.x.x:8000/api/"

    private var appContext: Context? = null

    /** Called when the API refuses the saved token (expired or revoked). */
    var onSessionExpired: (() -> Unit)? = null

    /** Called once from GymManagementApp so requests can read the saved token. */
    fun init(context: Context) {
        appContext = context.applicationContext
    }

    // Every protected API route needs "Authorization: Bearer <token>", and
    // Accept: application/json makes Laravel answer errors as JSON.
    private val authInterceptor = Interceptor { chain ->
        val token = Session.token

        val request = chain.request().newBuilder()
            .header("Accept", "application/json")
            .apply { if (!token.isNullOrEmpty()) header("Authorization", "Bearer $token") }
            .build()

        val response = chain.proceed(request)
        val isLogout = request.url.encodedPath.endsWith("/logout")
        if (response.code == 401 && !token.isNullOrEmpty() && !isLogout) {
            Session.clear()
            onSessionExpired?.invoke()
        }
        response
    }

    // Request and response bodies hold passwords and tokens, so they are
    // logged only in debuggable builds, and never the Authorization header.
    private val logging = HttpLoggingInterceptor().apply {
        level = HttpLoggingInterceptor.Level.BODY
        redactHeader("Authorization")
    }

    private val debugLogging = Interceptor { chain ->
        val flags = appContext?.applicationInfo?.flags ?: 0
        if (flags and android.content.pm.ApplicationInfo.FLAG_DEBUGGABLE != 0) {
            logging.intercept(chain)
        } else {
            chain.proceed(chain.request())
        }
    }

    private val client = OkHttpClient.Builder()
        .addInterceptor(authInterceptor)
        .addInterceptor(debugLogging)
        .connectTimeout(30, TimeUnit.SECONDS)
        .readTimeout(30, TimeUnit.SECONDS)
        .build()

    val api: ApiService by lazy {
        Retrofit.Builder()
            .baseUrl(BASE_URL)
            .client(client)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
            .create(ApiService::class.java)
    }
}
