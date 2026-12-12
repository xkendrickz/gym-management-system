package com.example.gymmanagement.session

import android.content.Context
import android.content.SharedPreferences
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties
import android.util.Base64
import java.security.KeyStore
import java.time.Instant
import java.time.OffsetDateTime
import javax.crypto.Cipher
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec

/**
 * The signed-in account. The API token is encrypted with an AES key that
 * lives in the Android Keystore and never leaves it, so a copy of the
 * preferences file is useless on its own.
 */
object Session {
    private const val PREFS = "session"
    private const val LEGACY_PREFS = "myPref"
    private const val KEY_ALIAS = "gym_management_token"
    private const val KEYSTORE = "AndroidKeyStore"
    private const val TRANSFORMATION = "AES/GCM/NoPadding"
    private const val IV_BYTES = 12
    private const val TAG_BITS = 128

    private lateinit var prefs: SharedPreferences

    fun init(context: Context) {
        val app = context.applicationContext
        prefs = app.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
        migrateLegacy(app)
    }

    val userId: Int get() = prefs.getInt("userId", -1)

    val userType: String? get() = prefs.getString("userType", null)

    val token: String? get() = prefs.getString("token", null)?.let { decrypt(it) }

    val isLoggedIn: Boolean get() = !isExpired() && token != null

    fun save(token: String, expiresAt: String?, userType: String, userId: Int) {
        prefs.edit()
            .putString("token", encrypt(token))
            .putString("expiresAt", expiresAt)
            .putString("userType", userType)
            .putInt("userId", userId)
            .apply()
    }

    fun clear() {
        prefs.edit().clear().apply()
    }

    private fun isExpired(): Boolean {
        val expiresAt = prefs.getString("expiresAt", null) ?: return false
        return try {
            OffsetDateTime.parse(expiresAt).toInstant().isBefore(Instant.now())
        } catch (e: Exception) {
            false
        }
    }

    /** Earlier versions kept the token in plain text in "myPref". */
    private fun migrateLegacy(context: Context) {
        val legacy = context.getSharedPreferences(LEGACY_PREFS, Context.MODE_PRIVATE)
        val oldToken = legacy.getString("token", null)
        if (!oldToken.isNullOrEmpty()) {
            save(
                token = oldToken,
                expiresAt = null,
                userType = legacy.getString("userType", null) ?: "",
                userId = legacy.getInt("userId", -1),
            )
        }
        if (legacy.all.isNotEmpty()) legacy.edit().clear().apply()
    }

    private fun key(): SecretKey {
        val keyStore = KeyStore.getInstance(KEYSTORE).apply { load(null) }
        (keyStore.getKey(KEY_ALIAS, null) as? SecretKey)?.let { return it }

        val generator = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, KEYSTORE)
        generator.init(
            KeyGenParameterSpec.Builder(
                KEY_ALIAS,
                KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT
            )
                .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
                .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
                .setKeySize(256)
                .build()
        )
        return generator.generateKey()
    }

    private fun encrypt(plain: String): String {
        val cipher = Cipher.getInstance(TRANSFORMATION)
        cipher.init(Cipher.ENCRYPT_MODE, key())
        val sealed = cipher.iv + cipher.doFinal(plain.toByteArray(Charsets.UTF_8))
        return Base64.encodeToString(sealed, Base64.NO_WRAP)
    }

    /** Null when the value can't be opened, e.g. after a restore onto another device. */
    private fun decrypt(stored: String): String? = try {
        val sealed = Base64.decode(stored, Base64.NO_WRAP)
        val cipher = Cipher.getInstance(TRANSFORMATION)
        cipher.init(Cipher.DECRYPT_MODE, key(), GCMParameterSpec(TAG_BITS, sealed, 0, IV_BYTES))
        String(cipher.doFinal(sealed, IV_BYTES, sealed.size - IV_BYTES), Charsets.UTF_8)
    } catch (e: Exception) {
        null
    }
}
