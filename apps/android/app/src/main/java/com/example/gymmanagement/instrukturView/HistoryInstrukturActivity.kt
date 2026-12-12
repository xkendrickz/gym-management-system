package com.example.gymmanagement.instrukturView

import android.os.Bundle
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import com.example.gymmanagement.R
import com.example.gymmanagement.adapters.InstrukturAdapter
import com.example.gymmanagement.ui.onEndReached
import com.example.gymmanagement.ui.showMessages

class HistoryInstrukturActivity : AppCompatActivity() {
    private val viewModel: HistoryInstrukturViewModel by viewModels()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_history_instruktur)
        supportActionBar?.hide()

        val adapter = InstrukturAdapter(emptyList(), this)
        val refresh = findViewById<SwipeRefreshLayout>(R.id.sr_instruktur)
        findViewById<RecyclerView>(R.id.rv_instruktur).apply {
            layoutManager = LinearLayoutManager(this@HistoryInstrukturActivity)
            this.adapter = adapter
            onEndReached { viewModel.loadMore() }
        }
        refresh.setOnRefreshListener { viewModel.refresh() }

        showMessages(viewModel)
        viewModel.loading.observe(this) { refresh.isRefreshing = it }
        viewModel.items.observe(this) { adapter.setInstrukturList(it.toTypedArray()) }
        viewModel.start()
    }
}
