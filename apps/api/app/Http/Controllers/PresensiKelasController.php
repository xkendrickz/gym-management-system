<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Instruktur;
use App\Services\AttendanceService;
use App\Services\BookingService;
use App\Services\ScheduleService;

class PresensiKelasController extends Controller
{
    public function __construct(private ScheduleService $schedule)
    {
    }

    /**
     * Recorded class attendance, newest first; ?search= matches the
     * receipt number, member, class or instructor.
     */
    public function index(Request $request)
    {
        $data = DB::table('presensi_kelas')
            ->join('booking_kelas', 'presensi_kelas.id_booking_kelas', '=', 'booking_kelas.id_booking_kelas')
            ->join('member', 'booking_kelas.id_member', '=', 'member.id_member')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
            ->join('kelas', 'jadwal_harian.id_kelas', '=', 'kelas.id_kelas')
            ->select(
                'presensi_kelas.id_presensi_kelas',
                'presensi_kelas.no_struk',
                'presensi_kelas.tanggal',
                'booking_kelas.jenis',
                'booking_kelas.status',
                'jadwal_harian.hari',
                'kelas.nama_kelas',
                'instruktur.nama_instruktur',
                'member.nama_member'
            )
            ->orderBy('presensi_kelas.tanggal', 'desc')
            ->orderBy('presensi_kelas.id_presensi_kelas', 'desc');

        $data = $this->search($data, $request,
            ['presensi_kelas.no_struk', 'member.nama_member', 'kelas.nama_kelas', 'instruktur.nama_instruktur']);

        return $this->paginated($data, $request, null, 'Data Presensi Kelas Berhasil Ditampilkan!');
    }

    /**
     * Today's participants of the sessions an instructor teaches.
     */
    public function show(Request $request, $id_instruktur)
    {
        $this->abortUnlessSelf($request, $id_instruktur);

        $data = DB::table('booking_kelas')
            ->join('member', 'booking_kelas.id_member', '=', 'member.id_member')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('kelas', 'jadwal_harian.id_kelas', '=', 'kelas.id_kelas')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
            ->select(
                'kelas.nama_kelas',
                'instruktur.nama_instruktur',
                'member.nama_member',
                'booking_kelas.id_booking_kelas',
                'booking_kelas.jenis',
                'booking_kelas.status',
            )
            ->whereRaw(ScheduleService::teacherSql() . ' = ?', [(int) $id_instruktur])
            ->where('jadwal_harian.hari', Carbon::today()->toDateString())
            ->where('jadwal_harian.status', '!=', ScheduleService::LIBUR)
            ->whereIn('booking_kelas.status', [BookingService::KELAS_BOOKED, BookingService::KELAS_ATTENDED])
            ->get();

        return response()->json([
            'message' => 'Data Presensi Kelas Berhasil Ditampilkan!',
            'data'    => $data,
        ]);
    }

    /**
     * The instructor marks a member present in today's session they teach.
     */
    public function update(Request $request, $id, AttendanceService $attendance)
    {
        $user = $request->user();
        $attendance->markKelas((int) $id, $user instanceof Instruktur ? (int) $user->id_instruktur : null);

        return $this->ok(null, 'Presensi Kelas berhasil dicatat.');
    }

    /**
     * A class attendance receipt, printed from the values stored when
     * attendance was marked.
     */
    public function cetakStruk($id)
    {
        $data = DB::table('presensi_kelas')
            ->join('booking_kelas', 'presensi_kelas.id_booking_kelas', '=', 'booking_kelas.id_booking_kelas')
            ->join('member', 'booking_kelas.id_member', '=', 'member.id_member')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
            ->join('kelas', 'jadwal_harian.id_kelas', '=', 'kelas.id_kelas')
            ->select(
                'presensi_kelas.no_struk',
                'presensi_kelas.tanggal',
                'booking_kelas.jenis',
                'member.member_id',
                'member.nama_member',
                'kelas.nama_kelas',
                'instruktur.nama_instruktur',
                'presensi_kelas.harga as tarif',
                'presensi_kelas.sisa_deposit_reguler',
                'presensi_kelas.sisa_paket as sisa_deposit_paket',
                'presensi_kelas.berlaku_sampai'
            )
            ->where('presensi_kelas.id_presensi_kelas', $id)
            ->first();

        if (!$data) {
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        }

        $data->tanggal = Carbon::parse($data->tanggal)->format('d/m/Y H:i');

        return response()->json([
            'message' => 'Data Struk Berhasil Ditampilkan!',
            'data'    => $data,
        ]);
    }
}
