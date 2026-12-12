package com.example.gymmanagement.pegawaiView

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

/** MO profile and logout. */
class FragmentProfilePegawai : Fragment() {
    private val viewModel: ProfilePegawaiViewModel by viewModels()

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_profile_pegawai, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val loading = view.findViewById<View>(R.id.layout_loading)
        view.findViewById<Button>(R.id.btnLogout).setOnClickListener { requireActivity().logout() }

        showMessages(viewModel)
        viewModel.loading.observe(viewLifecycleOwner) { loading.visibility = if (it) View.VISIBLE else View.GONE }
        viewModel.profile.observe(viewLifecycleOwner) { data ->
            view.findViewById<TextView>(R.id.tvNamaProfilPegawai).text = data.nama_pegawai ?: "—"
            view.findViewById<TextView>(R.id.tvInitialsPegawai).text = (data.nama_pegawai ?: "P").take(2).uppercase()
            view.findViewById<TextView>(R.id.tvRolePegawai).text = when (data.id_role) {
                1 -> "Admin"
                2 -> "Manajer Operasional"
                3 -> "Kasir"
                else -> "Pegawai"
            }
            view.findViewById<TextView>(R.id.tvTglLahirProfilPegawai).text = Format.tanggal(data.tanggal_lahir)
            view.findViewById<TextView>(R.id.tvUsernamePegawai).text = data.username ?: "—"
        }
    }
}
