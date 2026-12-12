<?php

namespace App\Http\Controllers;

use App\Models\Verification;
use App\Models\VerificationNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Catatan verifikasi: hanya penulisnya yang boleh menambah, mengubah, atau menghapus. */
class VerificationNoteController extends Controller
{
    public function store(Request $request, Verification $verification): RedirectResponse
    {
        abort_unless($verification->verifier_id === $request->user()->id, 403);

        $data = $request->validate(['note' => ['required', 'string', 'max:1000']], ['note.required' => 'Catatan tidak boleh kosong.']);

        VerificationNote::create([
            'verification_id' => $verification->id,
            'created_by' => $request->user()->id,
            'note' => $data['note'],
        ]);

        return back()->with('success', 'Catatan ditambahkan.');
    }

    public function update(Request $request, VerificationNote $note): RedirectResponse
    {
        abort_unless($note->created_by === $request->user()->id, 403);

        $data = $request->validate(['note' => ['required', 'string', 'max:1000']], ['note.required' => 'Catatan tidak boleh kosong.']);

        $note->update(['note' => $data['note']]);

        return back()->with('success', 'Catatan diperbarui.');
    }

    public function destroy(Request $request, VerificationNote $note): RedirectResponse
    {
        abort_unless($note->created_by === $request->user()->id, 403);

        $verification = $note->verification;

        // Keputusan revisi atau penolakan harus selalu punya minimal satu catatan.
        if (in_array($verification->decision, ['perlu_revisi', 'ditolak'], true) && $verification->notes()->count() <= 1) {
            return back()->with('error', 'Catatan terakhir pada keputusan revisi atau penolakan tidak dapat dihapus. Ubah isinya saja.');
        }

        $note->delete();

        return back()->with('success', 'Catatan dihapus.');
    }
}
