<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Enums\VoidStatus;
use App\Models\Pembatalan;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The money the kasir took, over activations, top-ups and class packages.
 */
class TransaksiController extends Controller
{
    /**
     * The transactions of a day (today unless ?tanggal=), newest first.
     * ?saya=1 keeps those the signed-in kasir recorded, to count a shift's
     * cash; ?search= matches the receipt number and the member. The totals in
     * meta cover the whole day, whatever the search or page, without voided
     * transactions.
     */
    public function index(Request $request)
    {
        $request->validate([
            'tanggal' => 'nullable|date_format:Y-m-d',
            'saya'    => 'nullable|boolean',
        ]);

        $tanggal = (string) ($request->query('tanggal') ?? Carbon::today()->toDateString());
        $idPegawai = $request->boolean('saya') ? $this->cashierId($request) : null;
        $day = fn () => DB::query()->fromSub($this->ofDay($tanggal, $idPegawai), 't');

        $page = $this->paginate(
            $this->search($day(), $request, ['no_struk', 'member_id', 'nama_member'])
                ->orderByDesc('created_at')
                ->orderBy('jenis')
                ->orderByDesc('id'),
            $request,
        );
        $totals = $day()->whereNull('dibatalkan_pada')->groupBy('jenis')
            ->selectRaw('jenis, COUNT(*) as jumlah, SUM(nominal) as nominal')
            ->get()
            ->keyBy('jenis');

        // The latest request to void each row, if any
        $pembatalan = Pembatalan::whereIn('id_transaksi', collect($page->items())->pluck('id'))
            ->orderBy('id_pembatalan')
            ->get()
            ->keyBy(fn (Pembatalan $p) => "{$p->jenis->value}-{$p->id_transaksi}");

        return $this->ok(collect($page->items())->map(fn ($row) => [
            /** @var TransactionType */
            'jenis'        => TransactionType::from((string) $row->jenis),
            /** The id of the activation, top-up or package, for its receipt */
            'id'           => (int) $row->id,
            'no_struk'     => (string) $row->no_struk,
            /** H:i, null for rows without a recorded time */
            'jam'          => $row->created_at === null ? null : Carbon::parse($row->created_at)->format('H:i'),
            'id_member'    => (int) $row->id_member,
            'member_id'    => (string) $row->member_id,
            'nama_member'  => (string) $row->nama_member,
            /** The class of a package */
            'nama_kelas'   => $row->nama_kelas === null ? null : (string) $row->nama_kelas,
            /** What the member paid, without bonus */
            'nominal'      => (float) $row->nominal,
            'nama_pegawai' => $row->nama_pegawai === null ? null : (string) $row->nama_pegawai,
            /**
             * The latest request to void it: 0 pending, 1 approved (voided), 2 rejected, null without one
             *
             * @var VoidStatus|null
             */
            'status_pembatalan' => $pembatalan->get("{$row->jenis}-{$row->id}")?->status,
            'alasan_pembatalan' => $pembatalan->get("{$row->jenis}-{$row->id}")?->alasan,
        ]), 'Daftar transaksi', 200, [
            'page'      => $page->currentPage(),
            'per_page'  => $page->perPage(),
            'total'     => $page->total(),
            'last_page' => $page->lastPage(),
            'tanggal'   => $tanggal,
            /** Count and money per kind, for the whole day, without voided ones */
            'ringkasan' => collect(TransactionType::cases())->map(fn (TransactionType $jenis) => [
                'jenis'   => $jenis,
                'jumlah'  => (int) ($totals[$jenis->value]->jumlah ?? 0),
                'nominal' => (float) ($totals[$jenis->value]->nominal ?? 0),
            ]),
            'nominal'   => (float) $totals->sum('nominal'),
        ]);
    }

    /**
     * Activations, top-ups and packages of one day as one list.
     */
    private function ofDay(string $tanggal, ?int $idPegawai): Builder
    {
        $rows = fn (string $table, string $jenis, string $key, string $date, string $amount) => DB::table($table)
            ->join('member', "{$table}.id_member", '=', 'member.id_member')
            ->leftJoin('pegawai', "{$table}.id_pegawai", '=', 'pegawai.id_pegawai')
            ->whereDate("{$table}.{$date}", $tanggal)
            ->when($idPegawai !== null, fn ($q) => $q->where("{$table}.id_pegawai", $idPegawai))
            ->select(
                DB::raw("'{$jenis}' as jenis"),
                "{$table}.{$key} as id",
                "{$table}.no_struk",
                "{$table}.created_at",
                "{$table}.dibatalkan_pada",
                "{$table}.{$amount} as nominal",
                'member.id_member',
                'member.member_id',
                'member.nama_member',
                'pegawai.nama_pegawai',
            );

        // UNION ALL: two equal top-ups on one day are two rows
        return $rows('aktivasi', 'aktivasi', 'id_aktivasi', 'tanggal_aktivasi', 'harga')->selectRaw('NULL as nama_kelas')
            ->unionAll($rows('deposit_reguler', 'depositReguler', 'id_deposit_reguler', 'tanggal', 'deposit')->selectRaw('NULL as nama_kelas'))
            ->unionAll($rows('deposit_paket', 'depositKelas', 'id_deposit_paket', 'tanggal', 'harga')
                ->join('kelas', 'deposit_paket.id_kelas', '=', 'kelas.id_kelas')
                ->addSelect('kelas.nama_kelas'));
    }
}
