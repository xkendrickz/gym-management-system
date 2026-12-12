<?php

namespace App\Http\Controllers;

use App\Models\Instruktur;
use App\Models\Izin;
use App\Models\Pegawai;
use App\Services\LeaveService;
use Illuminate\Http\Request;

class IzinController extends Controller
{
    public function __construct(private LeaveService $leave)
    {
    }

    /**
     * Leave requests, pending first; ?konfirmasi=0 (or a list, 1,2) narrows
     * to those states.
     */
    public function index(Request $request)
    {
        $request->validate(['konfirmasi' => ['nullable', 'regex:/^[012](,[012])*$/']]);

        $izin = Izin::select('izin.*', 'instruktur.nama_instruktur', 'kelas.nama_kelas', 'jadwal_harian.jam',
                'pegawai.nama_pegawai as diputuskan_oleh')
            ->join('instruktur', 'izin.id_instruktur', '=', 'instruktur.id_instruktur')
            ->join('jadwal_harian', 'izin.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('kelas', 'jadwal_harian.id_kelas', '=', 'kelas.id_kelas')
            ->leftJoin('pegawai', 'izin.decided_by', '=', 'pegawai.id_pegawai')
            ->when($request->filled('konfirmasi'), fn ($q) => $q->whereIn('izin.konfirmasi', array_map('intval', explode(',', $request->konfirmasi))))
            ->orderBy('izin.konfirmasi')
            ->orderBy('izin.tanggal_izin', 'desc')
            ->orderBy('izin.id_izin', 'desc');

        return $this->paginated($izin, $request);
    }

    /**
     * An instructor asks leave for one of their own sessions, at least H-1.
     * The date comes from the session; tanggal_izin in the body is ignored.
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_jadwal_harian' => 'required|exists:jadwal_harian,id_jadwal_harian',
            'detail_izin'      => 'required|string|max:500',
        ]);

        $user = $request->user();
        if (!$user instanceof Instruktur) {
            abort(403);
        }

        $id = $this->leave->request((int) $user->id_instruktur, (int) $request->id_jadwal_harian, $request->detail_izin);

        return response()->json([
            'message' => 'Izin berhasil diajukan.',
            'data'    => Izin::find($id),
        ], 201);
    }

    /**
     * Approve (konfirmasi = 1, the default) or reject (konfirmasi = 2) a
     * pending request. On approval, id_instruktur_pengganti names a
     * substitute; without one the session becomes Libur and its bookings are
     * refunded.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'konfirmasi'              => 'nullable|in:1,2',
            'id_instruktur_pengganti' => 'nullable|exists:instruktur,id_instruktur,deleted_at,NULL',
        ]);

        Izin::findOrFail($id);
        $konfirmasi = (int) $request->input('konfirmasi', LeaveService::APPROVED);
        $user = $request->user();

        $this->leave->decide(
            (int) $id,
            $konfirmasi,
            $user instanceof Pegawai ? $user->id_pegawai : null,
            $request->filled('id_instruktur_pengganti') ? (int) $request->id_instruktur_pengganti : null
        );

        return $this->ok(Izin::find($id), $konfirmasi === LeaveService::APPROVED ? 'Izin berhasil dikonfirmasi.' : 'Izin ditolak.');
    }
}
