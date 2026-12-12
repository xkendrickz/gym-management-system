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
import com.example.gymmanagement.adapters.PresensiAdapter
import com.example.gymmanagement.ui.onEndReached
import com.example.gymmanagement.ui.showMessages

class FragmentHistoryPresensi : Fragment() {
    private val viewModel: HistoryPresensiViewModel by viewModels()

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_history_presensi, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val adapter = PresensiAdapter(emptyList(), requireContext())
        val refresh = view.findViewById<SwipeRefreshLayout>(R.id.sr_presensi)

        view.findViewById<RecyclerView>(R.id.rv_presensi).apply {
            layoutManager = LinearLayoutManager(requireContext())
            this.adapter = adapter
            onEndReached { viewModel.loadMore() }
        }
        refresh.setOnRefreshListener { viewModel.refresh() }

        showMessages(viewModel)
        viewModel.loading.observe(viewLifecycleOwner) { refresh.isRefreshing = it }
        viewModel.items.observe(viewLifecycleOwner) { adapter.setPresensiList(it.toTypedArray()) }
        viewModel.start()
    }
}
