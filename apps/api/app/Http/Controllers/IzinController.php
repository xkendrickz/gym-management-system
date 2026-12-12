<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Izin;
use App\Models\Instruktur;

class IzinController extends Controller
{
    public function index()
    {
        $izin = Izin::select('izin.*', 'instruktur.nama_instruktur')
            ->join('instruktur', 'izin.id_instruktur', '=', 'instruktur.id_instruktur')
            ->orderBy('izin.tanggal_izin', 'desc')
            ->get();
        return response()->json([
            'success' => true,
            'data'    => $izin,
        ]);
    }

    public function store(Request $request)
    {
        // An instructor can only request leave for themselves
        if ($request->user() instanceof Instruktur) {
            $request->merge(['id_instruktur' => $request->user()->id_instruktur]);
        }

        $request->validate([
            'id_instruktur'    => 'required|exists:instruktur,id_instruktur',
            'id_jadwal_harian' => 'required|exists:jadwal_harian,id_jadwal_harian',
            'detail_izin'      => 'required|string|max:500',
            'tanggal_izin'     => 'required|date',
        ]);

        $izin = Izin::create([
            'id_instruktur'    => $request->id_instruktur,
            'id_jadwal_harian' => $request->id_jadwal_harian,
            'detail_izin'      => $request->detail_izin,
            'tanggal_izin'     => $request->tanggal_izin,
            'konfirmasi'       => 0,
        ]);

        return response()->json([
            'message' => 'Izin berhasil diajukan.',
            'data'    => $izin,
        ], 201);
    }

    /**
     * Approve (konfirmasi = 1, the default) or reject (konfirmasi = 2) a leave request.
     */
    public function update(Request $request, $id)
    {
        $request->validate(['konfirmasi' => 'nullable|in:1,2']);

        $izin = Izin::findOrFail($id);
        $izin->timestamps = false;
        $izin->konfirmasi = (int) $request->input('konfirmasi', 1);
        $izin->save();

        return response()->json([
            'message' => $izin->konfirmasi === 1 ? 'Izin berhasil dikonfirmasi.' : 'Izin ditolak.',
        ]);
    }
}