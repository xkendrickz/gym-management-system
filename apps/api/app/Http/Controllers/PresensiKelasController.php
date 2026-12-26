<?php

namespace App\Http\Controllers;

use App\Enums\ClassBookingStatus;
use App\Http\Resources\PesertaKelasResource;
use App\Http\Resources\PresensiKelasResource;
use App\Http\Resources\StrukKelasResource;
use App\Models\BookingKelas;
use App\Models\Instruktur;
use App\Models\Pegawai;
use App\Models\PresensiKelas;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PresensiKelasController extends Controller
{
    private const DETAILS = ['booking.member', 'booking.jadwalHarian.kelas', 'booking.jadwalHarian.instruktur', 'booking.jadwalHarian.pengganti'];

    /**
     * Recorded class attendance, newest first; ?search= matches the
     * receipt number, member, class or instructor.
     */
    public function index(Request $request)
    {
        $query = PresensiKelas::with(self::DETAILS)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_presensi_kelas');

        $query = $this->search($query, $request, [
            'no_struk',
            'booking.member:nama_member',
            'booking.jadwalHarian.kelas:nama_kelas',
            'booking.jadwalHarian.instruktur:nama_instruktur',
            'booking.jadwalHarian.pengganti:nama_instruktur',
        ]);

        $page = $this->paginate($query, $request);

        return $this->page(PresensiKelasResource::collection($page->items()), $page, 'Data Presensi Kelas Berhasil Ditampilkan!');
    }

    /**
     * Today's participants of the sessions an instructor teaches.
     */
    public function peserta(Request $request)
    {
        $id_instruktur = $this->instrukturId($request);

        $data = BookingKelas::with('member', 'jadwalHarian.kelas', 'jadwalHarian.instruktur', 'jadwalHarian.pengganti')
            ->whereIn('status', ClassBookingStatus::holdingPlace())
            ->whereHas('jadwalHarian', fn ($q) => $q
                ->onDate(Carbon::today())
                ->takingPlace()
                ->taughtBy($id_instruktur))
            ->get()
            ->sortBy(fn (BookingKelas $b) => $b->jadwalHarian->jam . ' ' . $b->member->nama_member)
            ->values();

        return $this->ok(PesertaKelasResource::collection($data), 'Data Presensi Kelas Berhasil Ditampilkan!');
    }

    /**
     * The instructor marks a member present in today's session they teach;
     * the MO also up to two days after the class.
     */
    public function update(Request $request, $id, AttendanceService $attendance)
    {
        /** @var Instruktur|Pegawai $user */
        $user = $request->user();
        $attendance->markKelas((int) $id, $user);

        return $this->ok(null, 'Presensi Kelas berhasil dicatat.');
    }

    /**
     * A class attendance receipt, printed from the values stored when
     * attendance was marked.
     */
    public function struk($id)
    {
        $presensi = PresensiKelas::with(self::DETAILS)->find((int) $id);
        if (!$presensi) {
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        }

        return $this->ok(new StrukKelasResource($presensi), 'Data Struk Berhasil Ditampilkan!');
    }
}
