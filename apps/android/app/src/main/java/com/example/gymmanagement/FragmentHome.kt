package com.example.gymmanagement

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.fragment.app.Fragment
import androidx.fragment.app.viewModels
import androidx.recyclerview.widget.LinearLayoutManager
import androidx.recyclerview.widget.RecyclerView
import com.example.gymmanagement.adapters.ScheduleAdapter
import com.example.gymmanagement.ui.showMessages

/**
 * Home tab for every role: the class schedule for the next 7 days, with
 * Libur and substitute instructors marked.
 */
class FragmentHome : Fragment() {
    private val viewModel: HomeViewModel by viewModels()

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_home, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val adapter = ScheduleAdapter()
        view.findViewById<RecyclerView>(R.id.scheduleRecyclerView).apply {
            layoutManager = LinearLayoutManager(requireContext())
            this.adapter = adapter
        }

        showMessages(viewModel)
        viewModel.schedule.observe(viewLifecycleOwner) { adapter.setData(it) }
    }
}
