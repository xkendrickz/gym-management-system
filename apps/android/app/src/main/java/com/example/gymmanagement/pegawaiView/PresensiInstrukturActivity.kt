package com.example.gymmanagement.pegawaiView

import android.os.Bundle
import android.widget.Button
import android.widget.TextView
import android.widget.TimePicker
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import com.example.gymmanagement.R
import com.example.gymmanagement.ui.Format
import com.example.gymmanagement.ui.showMessages

/** MO records when the instructor started and ended one session. */
class PresensiInstrukturActivity : AppCompatActivity() {
    private val viewModel: PresensiInstrukturViewModel by viewModels()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_presensi_instruktur)
        supportActionBar?.hide()

        val mulai = findViewById<TimePicker>(R.id.timePicker_mulai_kelas).apply { setIs24HourView(true) }
        val selesai = findViewById<TimePicker>(R.id.timePicker_selesai_kelas).apply { setIs24HourView(true) }

        val bundle = intent.getBundleExtra("id") ?: return finish()
        findViewById<TextView>(R.id.tv_presensi_kelas).text = bundle.getString("nama_kelas")
        findViewById<TextView>(R.id.tv_presensi_instruktur).text = bundle.getString("nama_instruktur")
        val idJadwalHarian = bundle.getInt("id_jadwal_harian")

        findViewById<Button>(R.id.btn_cancel).setOnClickListener { finish() }
        findViewById<Button>(R.id.btn_save).setOnClickListener {
            // The API expects H:i, e.g. 07:05
            viewModel.save(idJadwalHarian, Format.jam(mulai.hour, mulai.minute), Format.jam(selesai.hour, selesai.minute))
        }

        showMessages(viewModel)
        viewModel.saved.observe(this) { saved ->
            if (saved) {
                setResult(RESULT_OK)
                finish()
            }
        }
    }
}
