<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksAchievementAccess;
use App\Models\Achievement;
use App\Models\Verification;
use App\Models\VerificationNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Validasi bertingkat:
 * tahap 1 pengurus UKM  : menunggu_pengurus -> menunggu_dosen / perlu_revisi / ditolak
 * tahap 2 dosen pembimbing: menunggu_dosen    -> disetujui / perlu_revisi / ditolak
 * Setiap keputusan menjadi satu baris baru di tabel verifications (riwayat tidak pernah ditimpa).
 */
class VerificationController extends Controller
{
    use ChecksAchievementAccess;

    private const NEXT_STATUS = [
        'pengurus' => [
            'disetujui' => Achievement::STATUS_MENUNGGU_DOSEN,
            'perlu_revisi' => Achievement::STATUS_PERLU_REVISI,
            'ditolak' => Achievement::STATUS_DITOLAK,
        ],
        'dosen' => [
            'disetujui' => Achievement::STATUS_DISETUJUI,
            'perlu_revisi' => Achievement::STATUS_PERLU_REVISI,
            'ditolak' => Achievement::STATUS_DITOLAK,
        ],
    ];

    public function store(Request $request, Achievement $achievement): RedirectResponse
    {
        abort_unless($this->canViewAchievement($achievement), 403);

        $stage = $this->verificationStage($achievement);
        abort_unless($stage, 403, 'Anda tidak dapat memverifikasi prestasi ini pada tahap saat ini.');

        $data = $request->validate([
            'decision' => ['required', Rule::in(array_keys(self::NEXT_STATUS[$stage]))],
            'note' => ['nullable', 'string', 'max:1000', 'required_if:decision,perlu_revisi,ditolak'],
            'publish' => ['nullable', 'boolean'],
        ], [
            'decision.required' => 'Pilih keputusan verifikasi.',
            'note.required_if' => 'Catatan wajib diisi untuk revisi atau penolakan.',
        ]);

        $from = $achievement->status;
        $to = self::NEXT_STATUS[$stage][$data['decision']];

        $saved = DB::transaction(function () use ($achievement, $stage, $data, $from, $to, $request) {
            // Kunci baris agar dua orang tidak memutuskan prestasi yang sama bersamaan.
            $fresh = Achievement::lockForUpdate()->find($achievement->id);

            if ($fresh->status !== $from) {
                return false;
            }

            $verification = Verification::create([
                'achievement_id' => $fresh->id,
                'verifier_id' => $request->user()->id,
                'stage' => $stage,
                'decision' => $data['decision'],
                'from_status' => $from,
                'to_status' => $to,
                'verified_at' => now(),
            ]);

            if (! empty($data['note'])) {
                VerificationNote::create([
                    'verification_id' => $verification->id,
                    'created_by' => $request->user()->id,
                    'note' => $data['note'],
                ]);
            }

            $fresh->update([
                'status' => $to,
                'is_published' => $stage === 'dosen' && $data['decision'] === 'disetujui' && $request->boolean('publish'),
            ]);

            return true;
        });

        if (! $saved) {
            return redirect()->route('achievements.show', $achievement)
                ->with('error', 'Status prestasi sudah berubah. Silakan periksa kembali.');
        }

        return redirect()->route('achievements.show', $achievement)
            ->with('success', 'Keputusan verifikasi tersimpan. Status prestasi: ' . Achievement::STATUS_LABELS[$to] . '.');
    }
}
