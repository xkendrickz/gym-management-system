package com.example.gymmanagement.instrukturView

import android.os.Bundle
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import com.example.gymmanagement.R
import com.example.gymmanagement.adapters.MemberAdapter
import com.example.gymmanagement.ui.showMessages

/** Mark which booked members attended the instructor's classes today. */
class PresensiMember : AppCompatActivity() {
    private val viewModel: PresensiMemberViewModel by viewModels()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_presensi_member)
        supportActionBar?.hide()

        val adapter = MemberAdapter(emptyList(), this)
        val refresh = findViewById<SwipeRefreshLayout>(R.id.sr_member)
        findViewById<RecyclerView>(R.id.rv_member).apply {
            layoutManager = LinearLayoutManager(this@PresensiMember)
            this.adapter = adapter
        }
        refresh.setOnRefreshListener { viewModel.load() }

        showMessages(viewModel)
        viewModel.loading.observe(this) { refresh.isRefreshing = it }
        viewModel.bookings.observe(this) { adapter.setMemberList(it.toTypedArray()) }
    }

    /** Called by MemberAdapter after the instructor confirms. */
    fun updateStatus(id: Int) = viewModel.markPresent(id)
}
