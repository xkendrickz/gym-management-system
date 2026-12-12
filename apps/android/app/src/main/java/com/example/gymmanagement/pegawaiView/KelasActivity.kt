package com.example.gymmanagement.pegawaiView

import android.content.Intent
import android.os.Bundle
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import com.example.gymmanagement.R
import com.example.gymmanagement.adapters.KelasAdapter
import com.example.gymmanagement.ui.showMessages

/** MO: pick one of today's sessions to record the instructor's attendance. */
class KelasActivity : AppCompatActivity() {
    private val viewModel: KelasViewModel by viewModels()

    companion object {
        const val LAUNCH_ADD_ACTIVITY = 123
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_kelas)
        supportActionBar?.hide()

        val adapter = KelasAdapter(emptyList(), this)
        val refresh = findViewById<SwipeRefreshLayout>(R.id.sr_kelas)
        findViewById<RecyclerView>(R.id.rv_kelas).apply {
            layoutManager = LinearLayoutManager(this@KelasActivity)
            this.adapter = adapter
        }
        refresh.setOnRefreshListener { viewModel.load() }

        showMessages(viewModel)
        viewModel.loading.observe(this) { refresh.isRefreshing = it }
        viewModel.kelas.observe(this) { adapter.setKelasList(it.toTypedArray()) }
    }

    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode == LAUNCH_ADD_ACTIVITY && resultCode == RESULT_OK) viewModel.load()
    }
}
