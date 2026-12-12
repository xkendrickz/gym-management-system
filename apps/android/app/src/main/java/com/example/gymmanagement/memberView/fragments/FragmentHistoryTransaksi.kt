package com.example.gymmanagement.memberView.fragments

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.fragment.app.Fragment
import androidx.fragment.app.viewModels
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import com.example.gymmanagement.R
import com.example.gymmanagement.adapters.TransaksiAdapter
import com.example.gymmanagement.ui.onEndReached
import com.example.gymmanagement.ui.showMessages

class FragmentHistoryTransaksi : Fragment() {
    private val viewModel: HistoryTransaksiViewModel by viewModels()

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_history_transaksi, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val adapter = TransaksiAdapter(emptyList(), requireContext())
        val refresh = view.findViewById<SwipeRefreshLayout>(R.id.sr_transaksi)

        view.findViewById<RecyclerView>(R.id.rv_transaksi).apply {
            layoutManager = LinearLayoutManager(requireContext())
            this.adapter = adapter
            onEndReached { viewModel.loadMore() }
        }
        refresh.setOnRefreshListener { viewModel.refresh() }

        showMessages(viewModel)
        viewModel.loading.observe(viewLifecycleOwner) { refresh.isRefreshing = it }
        viewModel.items.observe(viewLifecycleOwner) { adapter.setTransaksiList(it.toTypedArray()) }
        viewModel.start()
    }
}
