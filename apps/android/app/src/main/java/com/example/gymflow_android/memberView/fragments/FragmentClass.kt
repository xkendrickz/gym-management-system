package com.example.gymflow_android.memberView.fragments

import android.content.Context
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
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
import com.example.gymflow_android.models.BookingKelasRequest
import com.example.gymflow_android.models.ScheduleItem
import com.example.gymflow_android.models.toScheduleItem
import kotlinx.coroutines.launch

/**
 * Member class booking: book an upcoming class session, or cancel one of
 * your bookings. The API pays from a class package first, then from the
 * regular deposit.
 */
class FragmentClass : Fragment() {

    private lateinit var classAdapter: ScheduleAdapter
    private lateinit var myBookingAdapter: ScheduleAdapter
    private var userId: Int = -1

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_class, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        userId = requireContext()
            .getSharedPreferences("myPref", Context.MODE_PRIVATE)
            .getInt("userId", -1)

        classAdapter = ScheduleAdapter { confirmBooking(it) }
        myBookingAdapter = ScheduleAdapter { confirmCancel(it) }

        view.findViewById<RecyclerView>(R.id.classRecyclerView).apply {
            layoutManager = LinearLayoutManager(requireContext())
            adapter = classAdapter
        }
        view.findViewById<RecyclerView>(R.id.myBookingRecyclerView).apply {
            layoutManager = LinearLayoutManager(requireContext())
            adapter = myBookingAdapter
        }

        loadData()
    }

    private fun loadData() {
        viewLifecycleOwner.lifecycleScope.launch {
            try {
                val classes = RetrofitClient.api.getJadwalHarian()
                if (classes.isSuccessful && classes.body() != null) {
                    // Cancelled classes (approved instructor leave) can't be booked
                    classAdapter.setData(classes.body()!!.data.filter { it.status == null }.map { it.toScheduleItem() })
                }

                val mine = RetrofitClient.api.getBookingKelas(userId)
                if (mine.isSuccessful && mine.body() != null) {
                    myBookingAdapter.setData(mine.body()!!.data.map {
                        ScheduleItem(
                            title = it.nama_kelas ?: "-",
                            description = "${it.hari} · ${it.jam?.take(5)}\n${it.nama_instruktur ?: ""} · ${it.jenis}",
                            id = it.id_booking_kelas,
                            date = it.hari ?: "",
                        )
                    })
                }
            } catch (e: Exception) {
                Toast.makeText(requireContext(), "Error: ${e.message}", Toast.LENGTH_SHORT).show()
            }
        }
    }

    private fun confirmBooking(item: ScheduleItem) {
        AlertDialog.Builder(requireContext())
            .setTitle("Booking ${item.title}?")
            .setMessage(item.description)
            .setPositiveButton("Booking") { _, _ -> book(item.id) }
            .setNegativeButton("Batal", null)
            .show()
    }

    private fun confirmCancel(item: ScheduleItem) {
        AlertDialog.Builder(requireContext())
            .setTitle("Batalkan booking ${item.title}?")
            .setMessage("Deposit akan dikembalikan.")
            .setPositiveButton("Batalkan") { _, _ -> cancel(item.id) }
            .setNegativeButton("Tidak", null)
            .show()
    }

    private fun book(idJadwalHarian: Int) {
        viewLifecycleOwner.lifecycleScope.launch {
            try {
                val response = RetrofitClient.api.createBookingKelas(BookingKelasRequest(idJadwalHarian))
                val message = if (response.isSuccessful) "Booking kelas berhasil." else response.apiMessage("Gagal booking kelas.")
                Toast.makeText(requireContext(), message, Toast.LENGTH_SHORT).show()
                if (response.isSuccessful) loadData()
            } catch (e: Exception) {
                Toast.makeText(requireContext(), "Error: ${e.message}", Toast.LENGTH_SHORT).show()
            }
        }
    }

    private fun cancel(idBookingKelas: Int) {
        viewLifecycleOwner.lifecycleScope.launch {
            try {
                val response = RetrofitClient.api.cancelBookingKelas(idBookingKelas)
                val message = if (response.isSuccessful) "Booking dibatalkan." else response.apiMessage("Gagal membatalkan booking.")
                Toast.makeText(requireContext(), message, Toast.LENGTH_SHORT).show()
                if (response.isSuccessful) loadData()
            } catch (e: Exception) {
                Toast.makeText(requireContext(), "Error: ${e.message}", Toast.LENGTH_SHORT).show()
            }
        }
    }
}
