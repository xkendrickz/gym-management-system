package com.example.gymmanagement.api

import com.example.gymmanagement.models.Auth
import com.example.gymmanagement.models.BookingGym
import com.example.gymmanagement.models.BookingKelas
import com.example.gymmanagement.models.BookingKelasRequest
import com.example.gymmanagement.models.GymSlot
import com.example.gymmanagement.models.Instruktur
import com.example.gymmanagement.models.InstrukturProfile
import com.example.gymmanagement.models.ItemResponse
import com.example.gymmanagement.models.IzinRequest
import com.example.gymmanagement.models.JadwalHarian
import com.example.gymmanagement.models.JadwalPublik
import com.example.gymmanagement.models.Kelas
import com.example.gymmanagement.models.ListResponse
import com.example.gymmanagement.models.LoginResponse
import com.example.gymmanagement.models.Member
import com.example.gymmanagement.models.MyBookingKelas
import com.example.gymmanagement.models.PegawaiProfile
import com.example.gymmanagement.models.Presensi
import com.example.gymmanagement.models.PresensiInstruktur
import com.example.gymmanagement.models.Transaksi
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Path
import retrofit2.http.Query

/**
 * The endpoints the app calls. Every answer is {message, data, meta?};
 * contracts/openapi.json in the repository is the full contract.
 */
interface ApiService {
    // Auth
    @POST("loginAndroid")
    suspend fun login(@Body request: Auth): Response<LoginResponse>

    @POST("logout")
    suspend fun logout(): Response<ItemResponse<Any>>

    // Guest: weekly schedule and prices, no login
    @GET("jadwalPublik")
    suspend fun getJadwalPublik(): Response<ListResponse<JadwalPublik>>

    // Profiles
    @GET("profileMember/{id}")
    suspend fun getMemberProfile(@Path("id") id: Int): Response<ItemResponse<Member>>

    @GET("profileInstruktur/{id}")
    suspend fun getInstrukturProfile(@Path("id") id: Int): Response<ItemResponse<InstrukturProfile>>

    @GET("profilePegawai/{id}")
    suspend fun getPegawaiProfile(@Path("id") id: Int): Response<ItemResponse<PegawaiProfile>>

    // Gym booking (member)
    @GET("slotGym")
    suspend fun getGymSlots(@Query("tanggal") tanggal: String): Response<ListResponse<GymSlot>>

    @GET("bookingGym/{id}")
    suspend fun getBookingGymByMember(@Path("id") id: Int): Response<ListResponse<BookingGym>>

    @POST("bookingGym")
    suspend fun createBookingGym(@Body body: BookingGym): Response<ItemResponse<Any>>

    @DELETE("bookingGym/{id}")
    suspend fun cancelBookingGym(@Path("id") idBookingGym: Int): Response<ItemResponse<Any>>

    // Schedule (next 7 days; pass id_instruktur to get one instructor's classes)
    @GET("jadwalHarian")
    suspend fun getJadwalHarian(@Query("id_instruktur") idInstruktur: Int? = null): Response<ListResponse<JadwalHarian>>

    // Class booking (member)
    @POST("bookingKelas")
    suspend fun createBookingKelas(@Body body: BookingKelasRequest): Response<ItemResponse<Any>>

    @GET("bookingKelas/{id_member}")
    suspend fun getBookingKelas(@Path("id_member") idMember: Int): Response<ListResponse<MyBookingKelas>>

    @DELETE("bookingKelas/{id}")
    suspend fun cancelBookingKelas(@Path("id") id: Int): Response<ItemResponse<Any>>

    // Member history, 50 rows per page
    @GET("historyMemberTransaksi/{id}")
    suspend fun getHistoryTransaksi(@Path("id") id: Int, @Query("page") page: Int): Response<ListResponse<Transaksi>>

    @GET("historyMemberPresensi/{id}")
    suspend fun getHistoryPresensi(@Path("id") id: Int, @Query("page") page: Int): Response<ListResponse<Presensi>>

    // Instruktur
    @GET("presensiKelas/{id}")
    suspend fun getPresensiKelas(@Path("id") id: Int): Response<ListResponse<BookingKelas>>

    @PUT("presensiKelas/{id}")
    suspend fun updatePresensiKelas(@Path("id") id: Int): Response<ItemResponse<Any>>

    @POST("izin")
    suspend fun createIzin(@Body body: IzinRequest): Response<ItemResponse<Any>>

    @GET("historyInstruktur/{id}")
    suspend fun getHistoryInstruktur(@Path("id") id: Int, @Query("page") page: Int): Response<ListResponse<Instruktur>>

    // MO: instructor attendance
    @GET("presensiInstruktur")
    suspend fun getPresensiInstruktur(): Response<ListResponse<Kelas>>

    @POST("presensiInstruktur")
    suspend fun createPresensiInstruktur(@Body body: PresensiInstruktur): Response<ItemResponse<Any>>
}
