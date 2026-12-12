package com.example.gymmanagement.models

data class Auth(
    val username: String = "",
    val password: String = "",
    val userType: String? = null,
    val id_member: Int? = null,
    val id_pegawai: Int? = null,
    val id_instruktur: Int? = null,
    val id_role: Int? = null,
)

// POST loginAndroid answers {message, data: {token, expires_at, userType, user}}
data class LoginData(val token: String, val expires_at: String?, val userType: String, val user: Auth)

data class LoginResponse(val message: String, val data: LoginData)

/** GET profilePegawai/{id} */
data class PegawaiProfile(
    val id_pegawai: Int? = null,
    val id_role: Int? = null,
    val nama_pegawai: String? = null,
    val tanggal_lahir: String? = null,
    val username: String? = null,
)
