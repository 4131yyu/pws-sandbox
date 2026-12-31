<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeedbackRequest;
use App\Http\Requests\UpdateFeedbackRequest;
use App\Http\Resources\FeedbackResource;
use App\Models\Feedback;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Feedbacks')]
class FeedbackController extends Controller
{
    /**
     * Daftar feedback.
     *
     * Mengembalikan daftar feedback beserta relasi peminjaman dan pengguna yang dipaginasi
     * sebanyak 15 data per halaman. Mahasiswa hanya melihat feedback miliknya sendiri,
     * sedangkan petugas dan admin melihat seluruh feedback.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $feedbacks = Feedback::query()
            ->with(['loan', 'user'])
            ->when(
                $user->role === Role::Mahasiswa,
                fn ($query) => $query->where('user_id', $user->id),
            )
            ->latest()
            ->paginate(15);

        return FeedbackResource::collection($feedbacks);
    }

    /**
     * Detail feedback.
     *
     * Mengembalikan detail satu feedback beserta relasi peminjaman dan pengguna.
     * Mahasiswa hanya dapat melihat feedback miliknya sendiri.
     */
    public function show(Request $request, Feedback $feedback): FeedbackResource
    {
        $feedback->loadMissing(['loan', 'user']);

        if ($request->user()->role === Role::Mahasiswa) {
            abort_unless(
                $feedback->user_id === $request->user()->id,
                403,
                'Anda tidak dapat melihat feedback milik pengguna lain.',
            );
        }

        return new FeedbackResource($feedback);
    }

    /**
     * Tambah feedback.
     *
     * Membuat feedback baru untuk sebuah peminjaman dengan user_id diambil dari pengguna yang login.
     * Field user_id tidak dapat diisi melalui endpoint ini.
     *
     * @status 201
     */
    public function store(StoreFeedbackRequest $request): JsonResponse
    {
        $feedback = Feedback::create(array_merge(
            $request->validated(),
            ['user_id' => $request->user()->id],
        ));
        $feedback->load(['loan', 'user']);

        return (new FeedbackResource($feedback))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui feedback.
     *
     * PUT mengganti seluruh data feedback sehingga loan_id, rating, dan comment wajib dikirim
     * (comment boleh null), sedangkan PATCH hanya mengubah field yang dikirim saja.
     * user_id tidak dapat diubah melalui endpoint ini.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function update(UpdateFeedbackRequest $request, Feedback $feedback): FeedbackResource
    {
        $feedback->update($request->validated());

        return new FeedbackResource($feedback->refresh()->load(['loan', 'user']));
    }

    /**
     * Hapus feedback.
     *
     * Menghapus data feedback berdasarkan ID.
     * Hanya admin dan petugas yang dapat mengakses.
     */
    public function destroy(Feedback $feedback): Response
    {
        $feedback->delete();

        return response()->noContent();
    }
}
