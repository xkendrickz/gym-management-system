package com.example.gymmanagement.instrukturView

import android.content.Intent
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Button
import android.widget.TextView
import androidx.fragment.app.Fragment
import androidx.fragment.app.viewModels
import com.example.gymmanagement.R
import com.example.gymmanagement.logout
import com.example.gymmanagement.ui.Format
import com.example.gymmanagement.ui.showMessages

class FragmentProfileInstruktur : Fragment() {
    private val viewModel: ProfileInstrukturViewModel by viewModels()

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_profile_instruktur, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val loading = view.findViewById<View>(R.id.layout_loading)

        view.findViewById<Button>(R.id.btnLogout).setOnClickListener { requireActivity().logout() }
        view.findViewById<Button>(R.id.button4).setOnClickListener {
            startActivity(Intent(requireActivity(), HistoryInstrukturActivity::class.java))
        }

        showMessages(viewModel)
        viewModel.loading.observe(viewLifecycleOwner) { loading.visibility = if (it) View.VISIBLE else View.GONE }
        viewModel.profile.observe(viewLifecycleOwner) { data ->
            view.findViewById<TextView>(R.id.tvNamaProfilInstruktur).text = data.nama_instruktur ?: "—"
            view.findViewById<TextView>(R.id.tvTglLahirProfilInstruktur).text = Format.tanggal(data.tanggal_lahir)
            view.findViewById<TextView>(R.id.tvWaktuTerlambat).text = "${data.waktu_terlambat ?: 0} menit bulan ini"
        }
    }
}
