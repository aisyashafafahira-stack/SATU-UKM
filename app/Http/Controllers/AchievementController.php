<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksAchievementAccess;
use App\Models\Achievement;
use App\Models\Competition;
use App\Models\Ukm;
use App\Models\Verification;
use App\Models\VerificationNote;
use App\Support\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AchievementController extends Controller
{
    use ChecksAchievementAccess;

    public function index(Request $request): View
    {
        $query = Achievement::with(['student.user', 'ukm']);

        if (! $this->hasRole('admin')) {
            $ukmIds = $this->staffUkmIds();
            $student = $this->currentStudent();

            $query->where(function ($where) use ($ukmIds, $student) {
                $where->whereIn('ukm_id', $ukmIds);

                if ($student) {
                    $where->orWhere('student_id', $student->id);
                }
            });
        }

        $keyword = trim((string) $request->query('q', ''));

        if ($keyword !== '') {
            $query->where(function ($where) use ($keyword) {
                $where->where('title', 'like', "%{$keyword}%")
                    ->orWhereHas('student', fn ($student) => $student->where('nim', 'like', "%{$keyword}%"))
                    ->orWhereHas('student.user', fn ($user) => $user->where('name', 'like', "%{$keyword}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('ukm_id')) {
            $query->where('ukm_id', $request->query('ukm_id'));
        }

        $ukmQuery = Ukm::orderBy('name');

        if (! $this->hasRole('admin')) {
            $ukmQuery->whereIn('id', array_merge($this->staffUkmIds(), $this->memberUkmIds()));
        }

        return view('achievements.index', [
            'achievements' => $query->latest('achievement_date')->latest('id')->paginate(15)->withQueryString(),
            'keyword' => $keyword,
            'ukmOptions' => $ukmQuery->pluck('name', 'id')->all(),
            'canCreate' => auth()->user()->isMahasiswa() && $this->currentStudent() !== null,
        ]);
    }

    public function create(): View
    {
        abort_unless(auth()->user()->isMahasiswa() && $this->currentStudent(), 403);

        return view('achievements.form', $this->formData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $student = $this->currentStudent();
        abort_unless(auth()->user()->isMahasiswa() && $student, 403);

        $data = $request->validate($this->rules(true), $this->messages());

        $achievement = DB::transaction(function () use ($data, $request, $student) {
            $achievement = Achievement::create([
                'student_id' => $student->id,
                'ukm_id' => $data['ukm_id'],
                'competition_id' => $data['competition_id'] ?? null,
                'title' => $data['title'],
                'organizer' => $data['organizer'],
                'participation_type' => $data['participation_type'],
                'level' => $data['level'],
                'result' => $data['result'] ?? null,
                'achievement_date' => $data['achievement_date'],
                'description' => $data['description'] ?? null,
                'status' => Achievement::STATUS_MENUNGGU_PENGURUS,
                'is_published' => false,
            ]);

            AchievementDocumentController::storeFile($achievement, $request->file('document'), $data['document_type']);

            $this->record($achievement, 'mahasiswa', 'diajukan', 'baru', Achievement::STATUS_MENUNGGU_PENGURUS);

            return $achievement;
        });

        return redirect()->route('achievements.show', $achievement)
            ->with('success', 'Prestasi berhasil dikirim dan menunggu pemeriksaan pengurus UKM.');
    }

    public function show(Achievement $achievement): View
    {
        abort_unless($this->canViewAchievement($achievement), 403);

        $achievement->load([
            'student.user', 'student.studyProgram', 'ukm', 'competition', 'documents',
            'verifications' => fn ($query) => $query->orderBy('verified_at')->orderBy('id'),
            'verifications.verifier', 'verifications.notes.author',
        ]);

        // Prestasi yang belum pernah diperiksa pihak lain boleh ditarik kembali oleh pemiliknya.
        $untouched = $achievement->verifications->every(fn ($v) => $v->stage === 'mahasiswa');

        return view('achievements.show', [
            'achievement' => $achievement,
            'canEdit' => $this->canEditAchievement($achievement),
            'canDelete' => $this->isOwner($achievement)
                && $achievement->status === Achievement::STATUS_MENUNGGU_PENGURUS && $untouched,
            'stage' => $this->verificationStage($achievement),
            'canPublish' => $achievement->status === Achievement::STATUS_DISETUJUI
                && ($this->hasRole('admin') || (auth()->user()->isDosen() && $this->isBinaan($achievement->ukm_id))),
        ]);
    }

    public function edit(Achievement $achievement): View
    {
        abort_unless($this->canEditAchievement($achievement), 403);

        return view('achievements.form', $this->formData($achievement));
    }

    public function update(Request $request, Achievement $achievement): RedirectResponse
    {
        abort_unless($this->canEditAchievement($achievement), 403);

        $data = $request->validate($this->rules(false), $this->messages());

        DB::transaction(function () use ($achievement, $data) {
            $wasRevision = $achievement->status === Achievement::STATUS_PERLU_REVISI;

            $achievement->update([
                'ukm_id' => $data['ukm_id'],
                'competition_id' => $data['competition_id'] ?? null,
                'title' => $data['title'],
                'organizer' => $data['organizer'],
                'participation_type' => $data['participation_type'],
                'level' => $data['level'],
                'result' => $data['result'] ?? null,
                'achievement_date' => $data['achievement_date'],
                'description' => $data['description'] ?? null,
            ]);

            // Setelah revisi, prestasi kembali ke tahap pemeriksaan pengurus dan perubahan itu dicatat.
            if ($wasRevision) {
                $achievement->update(['status' => Achievement::STATUS_MENUNGGU_PENGURUS]);

                $verification = $this->record($achievement, 'mahasiswa', 'diajukan_ulang',
                    Achievement::STATUS_PERLU_REVISI, Achievement::STATUS_MENUNGGU_PENGURUS);

                if (! empty($data['revision_note'])) {
                    VerificationNote::create([
                        'verification_id' => $verification->id,
                        'created_by' => auth()->id(),
                        'note' => $data['revision_note'],
                    ]);
                }
            }
        });

        return redirect()->route('achievements.show', $achievement)->with('success', 'Prestasi berhasil diperbarui.');
    }

    public function destroy(Achievement $achievement): RedirectResponse
    {
        abort_unless($this->isOwner($achievement), 403);

        $achievement->load(['verifications.notes', 'documents']);

        $untouched = $achievement->verifications->every(fn ($v) => $v->stage === 'mahasiswa');

        if ($achievement->status !== Achievement::STATUS_MENUNGGU_PENGURUS || ! $untouched) {
            return back()->with('error', 'Prestasi yang sudah diperiksa tidak dapat dihapus agar riwayat verifikasi tetap tersimpan.');
        }

        DB::transaction(function () use ($achievement) {
            foreach ($achievement->documents as $document) {
                Storage::disk('local')->delete($document->file_path);
                $document->delete();
            }

            foreach ($achievement->verifications as $verification) {
                $verification->notes()->delete();
                $verification->delete();
            }

            $achievement->delete();
        });

        return redirect()->route('achievements.index')->with('success', 'Prestasi berhasil dihapus.');
    }

    /** Admin atau dosen pembimbing menentukan apakah prestasi yang disetujui tampil di halaman publik. */
    public function togglePublish(Achievement $achievement): RedirectResponse
    {
        abort_unless(
            $achievement->status === Achievement::STATUS_DISETUJUI
            && ($this->hasRole('admin') || (auth()->user()->isDosen() && $this->isBinaan($achievement->ukm_id))),
            403
        );

        $achievement->update(['is_published' => ! $achievement->is_published]);

        return back()->with('success', $achievement->is_published
            ? 'Prestasi dipublikasikan di halaman publik.'
            : 'Prestasi tidak lagi ditampilkan di halaman publik.');
    }

    // ------------------------------------------------------------------

    private function formData(?Achievement $achievement): array
    {
        return [
            'achievement' => $achievement,
            'ukmOptions' => Ukm::whereIn('id', $this->memberUkmIds())->orderBy('name')->pluck('name', 'id')->all(),
            'competitionOptions' => Competition::orderByDesc('event_date')->pluck('name', 'id')->all(),
            'participationTypes' => Options::PARTICIPATION_TYPES,
            'levels' => Options::LEVELS,
            'documentTypes' => Options::DOCUMENT_TYPES,
        ];
    }

    private function rules(bool $creating): array
    {
        $rules = [
            'ukm_id' => ['required', Rule::in($this->memberUkmIds())],
            'competition_id' => ['nullable', 'exists:competitions,id'],
            'title' => ['required', 'string', 'max:200'],
            'organizer' => ['required', 'string', 'max:200'],
            'participation_type' => ['required', Rule::in(array_keys(Options::PARTICIPATION_TYPES))],
            'level' => ['required', Rule::in(array_keys(Options::LEVELS))],
            'result' => ['nullable', 'string', 'max:100'],
            'achievement_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];

        if ($creating) {
            $rules['document_type'] = ['required', Rule::in(array_keys(Options::DOCUMENT_TYPES))];
            $rules['document'] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
        } else {
            $rules['revision_note'] = ['nullable', 'string', 'max:500'];
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'ukm_id.in' => 'Pilih UKM yang Anda ikuti sebagai anggota aktif.',
            'achievement_date.before_or_equal' => 'Tanggal kegiatan tidak boleh di masa depan.',
            'document.required' => 'Unggah minimal satu berkas bukti (sertifikat, foto, atau surat tugas).',
            'document.mimes' => 'Berkas harus berformat PDF, JPG, atau PNG.',
            'document.max' => 'Ukuran berkas maksimal 2 MB.',
            'document.uploaded' => 'Berkas gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ];
    }

    /** Mencatat satu perubahan status ke riwayat (tidak pernah menimpa catatan lama). */
    private function record(Achievement $achievement, string $stage, string $decision, string $from, string $to): Verification
    {
        return Verification::create([
            'achievement_id' => $achievement->id,
            'verifier_id' => auth()->id(),
            'stage' => $stage,
            'decision' => $decision,
            'from_status' => $from,
            'to_status' => $to,
            'verified_at' => now(),
        ]);
    }
}
