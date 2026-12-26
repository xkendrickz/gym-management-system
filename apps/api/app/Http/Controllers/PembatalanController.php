<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Enums\VoidStatus;
use App\Http\Resources\PembatalanResource;
use App\Models\DepositKelas;
use App\Models\Pembatalan;
use App\Services\VoidService;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Voiding a transaction: the kasir asks, the MO decides.
 */
class PembatalanController extends Controller
{
    public function __construct(private VoidService $void) {}

    /**
     * @return array<int|string, mixed>
     */
    private function details(): array
    {
        return [
            'transaksi' => fn (MorphTo $q) => $q->morphWith([DepositKelas::class => ['kelas']]),
            'transaksi.member',
            'transaksi.pegawai',
            'requestedBy',
            'decidedBy',
        ];
    }

    /**
     * Requests to void a transaction, pending first, then the latest;
     * ?status=0 (or a list, 1,2) narrows to those states.
     */
    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', 'regex:/^[012](,[012])*$/']]);

        $page = $this->paginate(
            Pembatalan::with($this->details())
                ->when($request->filled('status'), fn ($q) => $q->whereIn('status', array_map('intval', explode(',', $request->query('status')))))
                ->orderByRaw('CASE WHEN status = ' . VoidStatus::Pending->value . ' THEN 0 ELSE 1 END')
                ->orderByDesc('id_pembatalan'),
            $request,
        );

        return $this->page(PembatalanResource::collection($page->items()), $page);
    }

    /**
     * The kasir asks to void a transaction, with a reason. Nothing changes
     * until the MO approves it.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jenis'        => ['required', Rule::enum(TransactionType::class)],
            'id_transaksi' => 'required|integer|min:1',
            'alasan'       => 'required|string|max:500',
        ]);

        $pembatalan = $this->void->request(
            TransactionType::from($validated['jenis']),
            (int) $validated['id_transaksi'],
            $validated['alasan'],
            (int) $this->cashierId($request),
        );

        return $this->ok(new PembatalanResource($pembatalan->load($this->details())), 'Pembatalan diajukan. Menunggu persetujuan MO.', 201);
    }

    /**
     * Approve (status = 1) or reject (status = 2) a pending request.
     * Approval takes the money, package or membership back from the member;
     * it is refused when they have already used it.
     */
    public function update(Request $request, Pembatalan $pembatalan)
    {
        $request->validate(['status' => 'required|in:1,2']);

        $status = VoidStatus::from((int) $request->input('status'));
        $pembatalan = $this->void->decide($pembatalan->id_pembatalan, $status, (int) $this->cashierId($request));

        return $this->ok(
            new PembatalanResource($pembatalan->load($this->details())),
            $status === VoidStatus::Approved ? 'Transaksi dibatalkan.' : 'Pembatalan ditolak.',
        );
    }
}
