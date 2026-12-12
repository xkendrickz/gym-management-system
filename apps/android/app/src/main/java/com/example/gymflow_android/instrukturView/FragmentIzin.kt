package com.example.gymflow_android.instrukturView

import android.content.Context
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.EditText
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.fragment.app.Fragment
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.example.gymflow_android.R
import com.example.gymflow_android.adapters.ScheduleAdapter
import com.example.gymflow_android.api.RetrofitClient
import com.example.gymflow_android.api.apiMessage
import com.example.gymflow_android.models.IzinRequest
import com.example.gymflow_android.models.ScheduleItem
import com.example.gymflow_android.models.toScheduleItem
import kotlinx.coroutines.launch

/**
 * Instructor leave requests: pick one of your upcoming classes and give a
 * reason. The Manajer Operasional approves or rejects it on the web.
 */
class FragmentIzin : Fragment() {

    private lateinit var adapter: ScheduleAdapter

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_izin, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        adapter = ScheduleAdapter { askReason(it) }
        view.findViewById<RecyclerView>(R.id.izinRecyclerView).apply {
            layoutManager = LinearLayoutManager(requireContext())
            adapter = this@FragmentIzin.adapter
        }
        loadClasses()
    }

    private fun loadClasses() {
        val userId = requireContext()
            .getSharedPreferences("myPref", Context.MODE_PRIVATE)
            .getInt("userId", -1)

        viewLifecycleOwner.lifecycleScope.launch {
            try {
                val response = RetrofitClient.api.getJadwalHarian(userId)
                if (response.isSuccessful && response.body() != null) {
                    adapter.setData(response.body()!!.data.map { it.toScheduleItem() })
                } else {
                    Toast.makeText(requireContext(), "Gagal memuat jadwal.", Toast.LENGTH_SHORT).show()
                }
            } catch (e: Exception) {
                Toast.makeText(requireContext(), "Error: ${e.message}", Toast.LENGTH_SHORT).show()
            }
        }
    }

    private fun askReason(item: ScheduleItem) {
        val input = EditText(requireContext()).apply { hint = "Alasan izin" }
        AlertDialog.Builder(requireContext())
            .setTitle("Izin untuk ${item.title}")
            .setMessage(item.description)
            .setView(input)
            .setPositiveButton("Ajukan") { _, _ ->
                val reason = input.text.toString().trim()
                if (reason.isEmpty()) {
                    Toast.makeText(requireContext(), "Alasan harus diisi.", Toast.LENGTH_SHORT).show()
                } else {
                    submit(item, reason)
                }
            }
            .setNegativeButton("Batal", null)
            .show()
    }

    private fun submit(item: ScheduleItem, reason: String) {
        viewLifecycleOwner.lifecycleScope.launch {
            try {
                val response = RetrofitClient.api.createIzin(
                    IzinRequest(id_jadwal_harian = item.id, detail_izin = reason, tanggal_izin = item.date)
                )
                val message = if (response.isSuccessful) "Izin diajukan, menunggu konfirmasi." else response.apiMessage("Gagal mengajukan izin.")
                Toast.makeText(requireContext(), message, Toast.LENGTH_SHORT).show()
            } catch (e: Exception) {
                Toast.makeText(requireContext(), "Error: ${e.message}", Toast.LENGTH_SHORT).show()
            }
        }
    }
}
