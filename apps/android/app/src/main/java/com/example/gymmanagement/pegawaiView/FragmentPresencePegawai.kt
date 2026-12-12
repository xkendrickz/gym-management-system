package com.example.gymmanagement.pegawaiView

import android.content.Intent
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Button
import androidx.fragment.app.Fragment
import com.example.gymmanagement.R

/** MO presence tab: opens today's sessions to record instructor attendance. */
class FragmentPresencePegawai : Fragment() {
    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? = inflater.inflate(R.layout.fragment_presence_pegawai, container, false)

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        view.findViewById<Button>(R.id.btnKelas_activity).setOnClickListener {
            startActivity(Intent(requireActivity(), KelasActivity::class.java))
        }
    }
}
