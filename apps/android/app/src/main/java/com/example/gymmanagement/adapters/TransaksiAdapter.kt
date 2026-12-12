package com.example.gymmanagement.adapters

import com.example.gymmanagement.ui.Format
import android.content.Context
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.RecyclerView
import com.example.gymmanagement.R
import com.example.gymmanagement.models.Transaksi

class TransaksiAdapter(private var list: List<Transaksi>, private val context: Context) :
    RecyclerView.Adapter<TransaksiAdapter.ViewHolder>() {

    fun setTransaksiList(data: Array<Transaksi>) { list = data.toList(); notifyDataSetChanged() }
    override fun getItemCount() = list.size
    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) =
        ViewHolder(LayoutInflater.from(parent.context).inflate(R.layout.item_transaksi, parent, false))

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val item = list[position]
        holder.tvNama.text    = item.nama_aktivitas ?: "—"
        holder.tvTanggal.text = Format.tanggal(item.tanggal)
        holder.tvHarga.text   = item.harga ?: Format.rupiah(item.nominal)
        holder.tvJenis.text   = listOfNotNull(item.kelas, item.no_struk).joinToString(" · ").ifEmpty { "—" }
    }

    inner class ViewHolder(v: View) : RecyclerView.ViewHolder(v) {
        val tvNama: TextView    = v.findViewById(R.id.tv_nama_aktivitas)
        val tvTanggal: TextView = v.findViewById(R.id.tv_tanggal)
        val tvHarga: TextView   = v.findViewById(R.id.tv_harga)
        val tvJenis: TextView   = v.findViewById(R.id.tv_jenis)
    }
}