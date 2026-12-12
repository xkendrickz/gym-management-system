package com.example.gymmanagement.memberView.fragments

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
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
 * Member class booking: book an upcoming class session, or cancel one of
 * your bookings. Libur sessions and bookings stay listed, marked, so the
 * member knows the class is off (Q-8).
 */
class FragmentClass : Fragment() {
    private val viewModel: ClassViewModel by viewModels()

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_class, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val classAdapter = ScheduleAdapter { confirmBooking(it) }
        val myBookingAdapter = ScheduleAdapter { confirmCancel(it) }

        view.findViewById<RecyclerView>(R.id.classRecyclerView).apply {
            layoutManager = LinearLayoutManager(requireContext())
            adapter = classAdapter
        }
        view.findViewById<RecyclerView>(R.id.myBookingRecyclerView).apply {
            layoutManager = LinearLayoutManager(requireContext())
            adapter = myBookingAdapter
        }

        showMessages(viewModel)
        viewModel.classes.observe(viewLifecycleOwner) { classAdapter.setData(it) }
        viewModel.myBookings.observe(viewLifecycleOwner) { myBookingAdapter.setData(it) }
    }

    private fun confirmBooking(item: ScheduleItem) {
        if (item.off) {
            Toast.makeText(requireContext(), "Kelas ini libur.", Toast.LENGTH_SHORT).show()
            return
        }
        AlertDialog.Builder(requireContext())
            .setTitle("Booking ${item.title}?")
            .setMessage(item.description)
            .setPositiveButton("Booking") { _, _ -> viewModel.book(item.id) }
            .setNegativeButton("Batal", null)
            .show()
    }

    private fun confirmCancel(item: ScheduleItem) {
        if (item.off) {
            Toast.makeText(requireContext(), "Kelas ini libur dan pembayarannya sudah dikembalikan.", Toast.LENGTH_SHORT).show()
            return
        }
        AlertDialog.Builder(requireContext())
            .setTitle("Batalkan booking ${item.title}?")
            .setMessage("Deposit akan dikembalikan.")
            .setPositiveButton("Batalkan") { _, _ -> viewModel.cancel(item.id) }
            .setNegativeButton("Tidak", null)
            .show()
    }
}
