package com.example.gymmanagement.api

import android.content.Context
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

    // Same SharedPreferences file MainActivity saves the login token into
    private const val PREFS = "myPref"

    private var appContext: Context? = null

    /** Called once from GymManagementApp so requests can read the saved token. */
    fun init(context: Context) {
        appContext = context.applicationContext
    }

    // Every protected API route needs "Authorization: Bearer <token>", and
    // Accept: application/json makes Laravel answer errors as JSON.
    private val authInterceptor = Interceptor { chain ->
        val token = appContext
            ?.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
            ?.getString("token", null)

        val request = chain.request().newBuilder()
            .header("Accept", "application/json")
            .apply { if (!token.isNullOrEmpty()) header("Authorization", "Bearer $token") }
            .build()

        chain.proceed(request)
    }

    private val logging = HttpLoggingInterceptor().apply {
        level = HttpLoggingInterceptor.Level.BODY
    }

    private val client = OkHttpClient.Builder()
        .addInterceptor(authInterceptor)
        .addInterceptor(logging)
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
