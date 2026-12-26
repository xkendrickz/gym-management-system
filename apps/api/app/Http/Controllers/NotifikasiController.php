<?php

namespace App\Http\Controllers;

use App\Models\Instruktur;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * The signed-in member's or instructor's own notices (FR-NOT-01).
 */
class NotifikasiController extends Controller
{
    private function account(Request $request): Member|Instruktur
    {
        $user = $request->user();
        abort_unless($user instanceof Member || $user instanceof Instruktur, 403, 'Anda tidak memiliki akses ke data ini.');

        return $user;
    }

    /**
     * The notices, newest first; meta.belum_dibaca counts the unread ones.
     */
    public function index(Request $request)
    {
        $account = $this->account($request);
        $page = $this->paginate($account->notifications()->orderBy('id')->getQuery(), $request);

        $data = collect($page->items())->map(fn (DatabaseNotification $n) => [
            'id'      => $n->id,
            'judul'   => (string) $n->data['judul'],
            'isi'     => (string) $n->data['isi'],
            'dibaca'  => $n->read_at !== null,
            /** When the change was made */
            'tanggal' => (string) $n->created_at?->toDateTimeString(),
        ]);

        return $this->ok($data, 'Pemberitahuan', 200, [
            'page'         => $page->currentPage(),
            'per_page'     => $page->perPage(),
            'total'        => $page->total(),
            'last_page'    => $page->lastPage(),
            'belum_dibaca' => $account->unreadNotifications()->count(),
        ]);
    }

    /**
     * Mark every notice read.
     */
    public function baca(Request $request)
    {
        $this->account($request)->unreadNotifications()->update(['read_at' => now()]);

        return $this->ok(null, 'Pemberitahuan sudah dibaca.');
    }
}
