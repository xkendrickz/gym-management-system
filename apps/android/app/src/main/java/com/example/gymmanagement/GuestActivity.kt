package com.example.gymmanagement

import android.os.Bundle
import android.view.View
import android.widget.Button
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.example.gymmanagement.adapters.ScheduleAdapter
import com.example.gymmanagement.api.RetrofitClient
import com.example.gymmanagement.models.ScheduleItem
import com.example.gymmanagement.models.toScheduleItem
import com.example.gymmanagement.ui.BaseViewModel
import com.example.gymmanagement.ui.showMessages

/** Guest schedule: the weekly classes and prices, no login (Q-7, GET jadwalPublik). */
class GuestViewModel : BaseViewModel() {
    private val _schedule = MutableLiveData<List<ScheduleItem>>(emptyList())
    val schedule: LiveData<List<ScheduleItem>> = _schedule

    init {
        call("Gagal memuat jadwal.", { RetrofitClient.api.getJadwalPublik() }) { body ->
            _schedule.value = body.data.map { it.toScheduleItem() }
        }
    }
}

class GuestActivity : AppCompatActivity() {
    private val viewModel: GuestViewModel by viewModels()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_guest)
        supportActionBar?.hide()

        val adapter = ScheduleAdapter()
        findViewById<RecyclerView>(R.id.guestRecyclerView).apply {
            layoutManager = LinearLayoutManager(this@GuestActivity)
            this.adapter = adapter
        }
        // Back to the login screen this was opened from
        findViewById<Button>(R.id.btnGuestLogin).setOnClickListener { finish() }

        val loading = findViewById<View>(R.id.layout_loading)
        showMessages(viewModel)
        viewModel.loading.observe(this) { loading.visibility = if (it) View.VISIBLE else View.GONE }
        viewModel.schedule.observe(this) { adapter.setData(it) }
    }
}
