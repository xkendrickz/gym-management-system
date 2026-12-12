package com.example.gymmanagement.memberView.fragments

import android.app.DatePickerDialog
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.ArrayAdapter
import android.widget.AutoCompleteTextView
import android.widget.Button
import android.widget.EditText
import android.widget.Toast
import androidx.fragment.app.Fragment
import androidx.fragment.app.viewModels
import com.example.gymmanagement.R
import com.example.gymmanagement.models.BookingGym
import com.example.gymmanagement.models.GymSlot
import com.example.gymmanagement.ui.Format
import com.example.gymmanagement.ui.showMessages
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Locale

/** Book a 2-hour gym slot up to 7 days ahead, or cancel a booking. */
class FragmentGym : Fragment() {

    companion object {
        // Matches gym.booking.days_ahead in the API's config/gym.php
        private const val DAYS_AHEAD = 7
    }

    private val viewModel: GymViewModel by viewModels()

    private lateinit var etTanggal: EditText
    private lateinit var edSlotWaktu: AutoCompleteTextView
    private lateinit var edBooking: AutoCompleteTextView

    private var tanggal: String? = null
    private var slots: List<GymSlot> = emptyList()
    private var selectedSlot: GymSlot? = null
    private var bookings: List<BookingGym> = emptyList()
    private var selectedBooking: BookingGym? = null

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_gym, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        etTanggal = view.findViewById(R.id.etTanggal)
        edSlotWaktu = view.findViewById(R.id.edSlotWaktu)
        edBooking = view.findViewById(R.id.edTanggal2)
        val loading = view.findViewById<View>(R.id.layout_loading)

        etTanggal.isFocusable = false
        edSlotWaktu.isFocusable = false
        edBooking.isFocusable = false
        etTanggal.setOnClickListener { showDatePicker() }

        edSlotWaktu.setOnItemClickListener { _, _, position, _ -> selectedSlot = slots.getOrNull(position) }
        edBooking.setOnItemClickListener { _, _, position, _ -> selectedBooking = bookings.getOrNull(position) }

        view.findViewById<Button>(R.id.btn_save).setOnClickListener { book() }
        view.findViewById<Button>(R.id.btn_cancel).setOnClickListener {
            val booking = selectedBooking
            if (booking == null) {
                Toast.makeText(requireContext(), "Pilih booking terlebih dahulu.", Toast.LENGTH_SHORT).show()
            } else {
                viewModel.cancel(booking)
            }
        }

        showMessages(viewModel)
        viewModel.loading.observe(viewLifecycleOwner) { loading.visibility = if (it) View.VISIBLE else View.GONE }

        viewModel.slots.observe(viewLifecycleOwner) { list ->
            slots = list
            selectedSlot = null
            edSlotWaktu.setText("", false)
            val labels = list.map { slot ->
                val sisa = if (slot.tersedia > 0) "sisa ${slot.tersedia} dari ${slot.kapasitas}" else "penuh"
                "${Format.jam(slot.slot_waktu)} · $sisa"
            }
            edSlotWaktu.setAdapter(ArrayAdapter(requireContext(), R.layout.item_list, labels))
        }

        viewModel.bookings.observe(viewLifecycleOwner) { list ->
            bookings = list
            selectedBooking = null
            edBooking.setText("", false)
            val labels = list.map { "${Format.hariTanggal(it.tanggal)} · ${Format.jam(it.slot_waktu)}" }
            edBooking.setAdapter(ArrayAdapter(requireContext(), R.layout.item_list, labels))
        }

        viewModel.booked.observe(viewLifecycleOwner) {
            selectedSlot = null
            edSlotWaktu.setText("", false)
        }
    }

    private fun book() {
        val date = tanggal
        val slot = selectedSlot
        if (date == null || slot == null) {
            Toast.makeText(requireContext(), "Tanggal dan slot waktu harus diisi.", Toast.LENGTH_SHORT).show()
            return
        }
        viewModel.book(date, slot.slot_waktu)
    }

    /** Only today through 7 days ahead can be picked. */
    private fun showDatePicker() {
        val cal = Calendar.getInstance()
        val dialog = DatePickerDialog(requireContext(), { _, y, m, d ->
            cal.set(y, m, d)
            val picked = SimpleDateFormat("yyyy-MM-dd", Locale.ROOT).format(cal.time)
            tanggal = picked
            etTanggal.setText(Format.hariTanggal(picked))
            viewModel.loadSlots(picked)
        }, cal.get(Calendar.YEAR), cal.get(Calendar.MONTH), cal.get(Calendar.DAY_OF_MONTH))

        val today = Calendar.getInstance().apply {
            set(Calendar.HOUR_OF_DAY, 0)
            set(Calendar.MINUTE, 0)
            set(Calendar.SECOND, 0)
            set(Calendar.MILLISECOND, 0)
        }
        dialog.datePicker.minDate = today.timeInMillis
        dialog.datePicker.maxDate = today.timeInMillis + DAYS_AHEAD * 24L * 60 * 60 * 1000
        dialog.show()
    }
}
