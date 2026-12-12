<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Achievement;

/**
 * Aturan akses untuk satu prestasi. Dipakai oleh controller prestasi, dokumen, verifikasi, dan catatan.
 */
trait ChecksAchievementAccess
{
    use InteractsWithRoles;

    protected function isOwner(Achievement $achievement): bool
    {
        $student = $this->currentStudent();

        return $student !== null && $student->id === $achievement->student_id;
    }

    protected function managesUkm(int $ukmId): bool
    {
        return in_array($ukmId, $this->managedUkmIds(), true);
    }

    protected function isBinaan(int $ukmId): bool
    {
        return in_array($ukmId, $this->binaanUkmIds(), true);
    }

    /** Yang boleh melihat: admin, pemilik, pengurus UKM terkait, dosen pembimbing UKM terkait. */
    protected function canViewAchievement(Achievement $achievement): bool
    {
        return $this->hasRole('admin')
            || $this->isOwner($achievement)
            || $this->managesUkm($achievement->ukm_id)
            || (auth()->user()->isDosen() && $this->isBinaan($achievement->ukm_id));
    }

    /** Pemilik hanya boleh mengubah saat belum dinilai atau diminta revisi. */
    protected function canEditAchievement(Achievement $achievement): bool
    {
        return $this->isOwner($achievement)
            && in_array($achievement->status, [Achievement::STATUS_MENUNGGU_PENGURUS, Achievement::STATUS_PERLU_REVISI], true);
    }

    /** Tahap verifikasi yang boleh dilakukan user saat ini pada prestasi ini: 'pengurus', 'dosen', atau null. */
    protected function verificationStage(Achievement $achievement): ?string
    {
        if ($this->isOwner($achievement)) {
            return null; // tidak boleh memeriksa prestasi sendiri
        }

        if ($achievement->status === Achievement::STATUS_MENUNGGU_PENGURUS && $this->managesUkm($achievement->ukm_id)) {
            return 'pengurus';
        }

        if ($achievement->status === Achievement::STATUS_MENUNGGU_DOSEN
            && auth()->user()->isDosen() && $this->isBinaan($achievement->ukm_id)) {
            return 'dosen';
        }

        return null;
    }
}
