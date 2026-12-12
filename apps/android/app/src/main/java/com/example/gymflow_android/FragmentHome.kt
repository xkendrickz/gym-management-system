package com.example.gymflow_android

import android.content.Context
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Toast
import androidx.fragment.app.Fragment
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.example.gymflow_android.adapters.ScheduleAdapter
import com.example.gymflow_android.api.RetrofitClient
import com.example.gymflow_android.models.toScheduleItem
import kotlinx.coroutines.launch

/**
 * Home tab for every role: the class schedule for the next 7 days.
 * Instructors only see their own classes.
 */
class FragmentHome : Fragment() {

    private lateinit var scheduleRecyclerView: RecyclerView
    private lateinit var scheduleAdapter: ScheduleAdapter

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        return inflater.inflate(R.layout.fragment_home, container, false)
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        scheduleRecyclerView = view.findViewById(R.id.scheduleRecyclerView)
        scheduleAdapter = ScheduleAdapter()
        scheduleRecyclerView.layoutManager = LinearLayoutManager(requireContext())
        scheduleRecyclerView.adapter = scheduleAdapter
        loadSchedule()
    }

    private fun loadSchedule() {
        val prefs = requireContext().getSharedPreferences("myPref", Context.MODE_PRIVATE)
        val idInstruktur = if (prefs.getString("userType", null) == "instruktur") {
            prefs.getInt("userId", -1).takeIf { it > 0 }
        } else null

        viewLifecycleOwner.lifecycleScope.launch {
            try {
                val response = RetrofitClient.api.getJadwalHarian(idInstruktur)
                if (response.isSuccessful && response.body() != null) {
                    scheduleAdapter.setData(response.body()!!.data.map { it.toScheduleItem() })
                } else {
                    Toast.makeText(requireContext(), "Gagal memuat jadwal.", Toast.LENGTH_SHORT).show()
                }
            } catch (e: Exception) {
                Toast.makeText(requireContext(), "Error: ${e.message}", Toast.LENGTH_SHORT).show()
            }
        }
    }
}
