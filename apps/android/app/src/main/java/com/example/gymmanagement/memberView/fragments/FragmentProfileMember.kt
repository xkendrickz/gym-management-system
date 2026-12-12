package com.example.gymmanagement.memberView.fragments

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
import com.example.gymmanagement.memberView.HistoryMemberActivity
import com.example.gymmanagement.ui.Format
import com.example.gymmanagement.ui.showMessages

class FragmentProfileMember : Fragment() {
    private val viewModel: ProfileMemberViewModel by viewModels()

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_profile_member, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val tvNama = view.findViewById<TextView>(R.id.tvNamaProfilMember)
        val tvInitials = view.findViewById<TextView>(R.id.tvInitials)
        val tvAlamat = view.findViewById<TextView>(R.id.tvAlamatProfilMember)
        val tvTglLahir = view.findViewById<TextView>(R.id.tvTglLahirProfilMember)
        val tvTelepon = view.findViewById<TextView>(R.id.tvTeleponProfilMember)
        val tvEmail = view.findViewById<TextView>(R.id.tvEmailProfilMember)
        val tvMasaBerlaku = view.findViewById<TextView>(R.id.tvMasaBerlakuProfilMember)
        val tvPaket = view.findViewById<TextView>(R.id.tvJenisPaketBerlakuProfilMember)
        val tvDepositPaket = view.findViewById<TextView>(R.id.tvDepositPaketBerlakuProfilMember)
        val tvDepositReguler = view.findViewById<TextView>(R.id.tvDepositRegulerBerlakuProfilMember)
        val loading = view.findViewById<View>(R.id.layout_loading)

        view.findViewById<Button>(R.id.btnLogout).setOnClickListener { requireActivity().logout() }
        view.findViewById<Button>(R.id.button4).setOnClickListener {
            startActivity(Intent(requireActivity(), HistoryMemberActivity::class.java))
        }

        showMessages(viewModel)
        viewModel.loading.observe(viewLifecycleOwner) { loading.visibility = if (it) View.VISIBLE else View.GONE }
        viewModel.member.observe(viewLifecycleOwner) { member ->
            val paket = member.paket.orEmpty()
            tvNama.text = member.nama_member ?: "—"
            tvInitials.text = initials(member.nama_member)
            tvAlamat.text = member.alamat ?: "—"
            tvTglLahir.text = Format.tanggal(member.tanggal_lahir)
            tvTelepon.text = member.telepon ?: "—"
            tvEmail.text = member.email ?: "—"
            tvMasaBerlaku.text = Format.tanggal(member.masa_aktif)
            tvDepositReguler.text = Format.rupiah(member.sisa_deposit_reguler ?: 0.0)
            tvDepositPaket.text = "${paket.sumOf { it.jumlah_deposit_paket }} sesi"
            // One line per class package
            tvPaket.text = if (paket.isEmpty()) "—" else paket.joinToString("\n") {
                "${it.nama_kelas ?: "-"}: ${it.jumlah_deposit_paket} sesi, s/d ${Format.tanggal(it.berlaku_sampai)}"
            }
        }
    }

    private fun initials(name: String?): String =
        name.orEmpty().split(" ").filter { it.isNotBlank() }.take(2)
            .joinToString("") { it.first().uppercase() }.ifEmpty { "M" }
}
