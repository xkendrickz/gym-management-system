package com.example.gymmanagement.instrukturView

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.EditText
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.fragment.app.Fragment
import androidx.fragment.app.viewModels
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.example.gymmanagement.R
import com.example.gymmanagement.adapters.ScheduleAdapter
import com.example.gymmanagement.models.ScheduleItem
import com.example.gymmanagement.ui.showMessages

/**
 * Instructor leave requests: pick one of your upcoming classes and give a
 * reason. The Manajer Operasional approves or rejects it on the web.
 */
class FragmentIzin : Fragment() {
    private val viewModel: IzinViewModel by viewModels()

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_izin, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val adapter = ScheduleAdapter { askReason(it) }
        view.findViewById<RecyclerView>(R.id.izinRecyclerView).apply {
            layoutManager = LinearLayoutManager(requireContext())
            this.adapter = adapter
        }

        showMessages(viewModel)
        viewModel.classes.observe(viewLifecycleOwner) { adapter.setData(it) }
    }

    private fun askReason(item: ScheduleItem) {
        if (item.off) {
            Toast.makeText(requireContext(), "Kelas ini sudah libur.", Toast.LENGTH_SHORT).show()
            return
        }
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
                    viewModel.submit(item, reason)
                }
            }
            .setNegativeButton("Batal", null)
            .show()
    }
}
