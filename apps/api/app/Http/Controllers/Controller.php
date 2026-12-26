<?php

namespace App\Http\Controllers;

use App\Models\BookingGym;
use App\Models\BookingKelas;
use App\Models\Instruktur;
use App\Models\Member;
use App\Models\Pegawai;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Every success answers {"message", "data"}, plus "meta" on a list or a
 * report; every error answers {"message"}, plus "errors" on a 422 (DPPL 5.1).
 */
abstract class Controller
{
    public const PER_PAGE = 50;

    public const MAX_PER_PAGE = 100;

    protected function ok(mixed $data = null, string $message = 'OK', int $status = 200, ?array $meta = null): JsonResponse
    {
        $body = ['message' => $message, 'data' => $data];
        if ($meta !== null) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $status);
    }

    /**
     * One page of a list (NFR-PRF-01): ?page= from 1 and ?per_page= up to
     * 100, 50 by default.
     */
    protected function paginate(QueryBuilder|EloquentBuilder $query, Request $request): LengthAwarePaginator
    {
        $request->validate([
            'page'     => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:' . self::MAX_PER_PAGE,
        ]);

        return $query->paginate((int) $request->query('per_page', self::PER_PAGE));
    }

    /**
     * Answer one page: the rows as data, and page, per_page, total and
     * last_page as meta.
     */
    protected function page(mixed $data, LengthAwarePaginator $page, string $message = 'OK'): JsonResponse
    {
        return $this->ok($data, $message, 200, [
            'page'      => $page->currentPage(),
            'per_page'  => $page->perPage(),
            'total'     => $page->total(),
            'last_page' => $page->lastPage(),
        ]);
    }

    /**
     * Narrow a list to rows where any of $columns contains ?search=,
     * ignoring letter case. A column of a related model is written
     * "relation:column", e.g. "booking.member:nama_member".
     */
    protected function search(QueryBuilder|EloquentBuilder $query, Request $request, array $columns): QueryBuilder|EloquentBuilder
    {
        $term = trim((string) $request->query('search', ''));
        if ($term === '') {
            return $query;
        }

        // % and _ in the term are plain characters, not wildcards
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term)) . '%';
        $matches = fn ($q, string $column) => $q->whereRaw("LOWER(CAST({$column} AS TEXT)) LIKE ? ESCAPE '!'", [$like]);

        return $query->where(function ($q) use ($columns, $matches) {
            foreach ($columns as $column) {
                if (str_contains($column, ':')) {
                    [$relation, $column] = explode(':', $column, 2);
                    $q->orWhereHas($relation, fn ($related) => $matches($related, $column));
                } else {
                    $q->orWhere(fn ($own) => $matches($own, $column));
                }
            }
        });
    }

    /**
     * The staff member recording a transaction: the logged-in pegawai when
     * there is one, otherwise the id_pegawai sent with the request.
     */
    protected function cashierId(Request $request): ?int
    {
        $user = $request->user();

        if ($user instanceof Pegawai) {
            return $user->id_pegawai;
        }

        return $request->input('id_pegawai');
    }

    /**
     * The kasir who books for a member, null when the member does it.
     */
    protected function kasirId(Request $request): ?int
    {
        $user = $request->user();

        return $user instanceof Pegawai ? $user->id_pegawai : null;
    }

    /**
     * Who a booking is for: always the signed-in member themselves, or the
     * member the kasir names in id_member.
     */
    protected function bookingMemberId(Request $request): int
    {
        if (!$request->user() instanceof Pegawai) {
            return $this->memberId($request);
        }

        return (int) $request->validate([
            'id_member' => ['bail', 'required', 'integer', Rule::exists('member', 'id_member')->whereNull('deleted_at')],
        ])['id_member'];
    }

    /**
     * A member may touch only their own booking; the kasir any member's.
     */
    protected function ownsBooking(Request $request, BookingGym|BookingKelas $booking): bool
    {
        $user = $request->user();

        return $user instanceof Pegawai || ($user instanceof Member && $user->id_member === (int) $booking->id_member);
    }

    /**
     * Sign an account out everywhere after its password changed, except the
     * session that changed it.
     */
    protected function revokeTokens(Member|Instruktur|Pegawai $account, Request $request): void
    {
        $current = $account->is($request->user()) ? $request->user()->currentAccessToken()->getKey() : null;

        $account->tokens()
            ->when($current !== null, fn ($q) => $q->whereKeyNot($current))
            ->delete();
    }

    /**
     * The signed-in member's id. /me routes read the account from the token,
     * never from the URL.
     */
    protected function memberId(Request $request): int
    {
        $user = $request->user();
        abort_unless($user instanceof Member, 403, 'Anda tidak memiliki akses ke data ini.');

        return $user->id_member;
    }

    /**
     * The signed-in instructor's id.
     */
    protected function instrukturId(Request $request): int
    {
        $user = $request->user();
        abort_unless($user instanceof Instruktur, 403, 'Anda tidak memiliki akses ke data ini.');

        return $user->id_instruktur;
    }
}
