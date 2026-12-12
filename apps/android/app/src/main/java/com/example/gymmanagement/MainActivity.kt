package com.example.gymmanagement

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.view.WindowManager
import android.widget.Button
import android.widget.LinearLayout
import android.widget.TextView
import android.widget.Toast
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import com.example.gymmanagement.session.Session
import com.example.gymmanagement.ui.showMessages
import com.google.android.material.textfield.TextInputEditText
import com.google.android.material.textfield.TextInputLayout

class MainActivity : AppCompatActivity() {
    private val viewModel: LoginViewModel by viewModels()

    private lateinit var inputUsername: TextInputLayout
    private lateinit var inputPassword: TextInputLayout
    private var layoutLoading: LinearLayout? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        // Still signed in: go straight to the home screen
        if (Session.isLoggedIn) {
            homeIntent(this, Session.userType)?.let {
                startActivity(it)
                finish()
                return
            }
        }

        setContentView(R.layout.activity_main)
        supportActionBar?.hide()
        title = "User Login"

        layoutLoading = findViewById(R.id.layout_loading)
        inputUsername = findViewById(R.id.inputLayoutUsername)
        inputPassword = findViewById(R.id.inputLayoutPassword)
        prefill()

        findViewById<TextView>(R.id.textBtnGuest).setOnClickListener {
            startActivity(Intent(this, GuestActivity::class.java))
        }

        findViewById<Button>(R.id.btnLogin).setOnClickListener {
            val username = inputUsername.editText?.text.toString()
            val password = inputPassword.editText?.text.toString()
            inputUsername.error = if (username.isEmpty()) "Username harus diisi" else null
            inputPassword.error = if (password.isEmpty()) "Password harus diisi" else null
            if (username.isNotEmpty() && password.isNotEmpty()) viewModel.login(username, password)
        }

        showMessages(viewModel)
        viewModel.loading.observe(this) { setLoading(it) }
        viewModel.loggedIn.observe(this) { event ->
            val userType = event.take() ?: return@observe
            Toast.makeText(this, "Berhasil Login!", Toast.LENGTH_SHORT).show()
            homeIntent(this, userType)?.let {
                startActivity(it)
                finish()
            }
        }
    }

    /** A "register" bundle can prefill the form. */
    private fun prefill() {
        val bundle = intent?.getBundleExtra("register") ?: return
        findViewById<TextInputEditText>(R.id.etUsername).setText(bundle.getString("username") ?: "")
        findViewById<TextInputEditText>(R.id.etPassword).setText(bundle.getString("password") ?: "")
    }

    private fun setLoading(isLoading: Boolean) {
        if (isLoading) {
            window.setFlags(
                WindowManager.LayoutParams.FLAG_NOT_TOUCHABLE,
                WindowManager.LayoutParams.FLAG_NOT_TOUCHABLE
            )
            layoutLoading?.visibility = View.VISIBLE
        } else {
            window.clearFlags(WindowManager.LayoutParams.FLAG_NOT_TOUCHABLE)
            layoutLoading?.visibility = View.GONE
        }
    }
}
