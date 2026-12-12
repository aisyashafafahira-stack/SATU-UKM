<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksAchievementAccess;
use App\Models\Achievement;
use App\Models\AchievementDocument;
use App\Support\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Berkas sertifikat atau bukti pendukung prestasi. Berkas disimpan privat di storage/app, bukan di folder publik. */
class AchievementDocumentController extends Controller
{
    use ChecksAchievementAccess;

    public static function storeFile(Achievement $achievement, UploadedFile $file, string $type): AchievementDocument
    {
        $path = $file->store('achievements/' . $achievement->id, 'local');

        return $achievement->documents()->create([
            'document_type' => $type,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }

    public function store(Request $request, Achievement $achievement): RedirectResponse
    {
        abort_unless($this->canEditAchievement($achievement), 403);

        $data = $request->validate($this->rules(true), $this->messages());

        self::storeFile($achievement, $request->file('document'), $data['document_type']);

        return redirect()->route('achievements.show', $achievement)->with('success', 'Berkas berhasil diunggah.');
    }

    /** Melihat berkas di browser, atau mengunduhnya dengan ?unduh=1. */
    public function show(Request $request, AchievementDocument $document)
    {
        abort_unless($this->canViewAchievement($document->achievement), 403);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->file_path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        if ($request->boolean('unduh')) {
            return $disk->download($document->file_path, $document->original_name);
        }

        return response()->file($disk->path($document->file_path), ['Content-Type' => $document->mime_type]);
    }

    public function edit(AchievementDocument $document): View
    {
        abort_unless($this->canEditAchievement($document->achievement), 403);

        return view('documents.edit', [
            'document' => $document,
            'documentTypes' => Options::DOCUMENT_TYPES,
        ]);
    }

    public function update(Request $request, AchievementDocument $document): RedirectResponse
    {
        abort_unless($this->canEditAchievement($document->achievement), 403);

        $data = $request->validate($this->rules(false), $this->messages());

        $attributes = ['document_type' => $data['document_type']];

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            Storage::disk('local')->delete($document->file_path);

            $attributes += [
                'file_path' => $file->store('achievements/' . $document->achievement_id, 'local'),
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ];
        }

        $document->update($attributes);

        return redirect()->route('achievements.show', $document->achievement_id)->with('success', 'Berkas berhasil diperbarui.');
    }

    public function destroy(AchievementDocument $document): RedirectResponse
    {
        abort_unless($this->canEditAchievement($document->achievement), 403);

        if ($document->achievement->documents()->count() <= 1) {
            return back()->with('error', 'Prestasi harus memiliki minimal satu berkas bukti. Ganti berkasnya lewat menu Ubah.');
        }

        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Berkas dihapus.');
    }

    private function rules(bool $fileRequired): array
    {
        return [
            'document_type' => ['required', Rule::in(array_keys(Options::DOCUMENT_TYPES))],
            'document' => [$fileRequired ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    private function messages(): array
    {
        return [
            'document.required' => 'Pilih berkas yang akan diunggah.',
            'document.mimes' => 'Berkas harus berformat PDF, JPG, atau PNG.',
            'document.max' => 'Ukuran berkas maksimal 2 MB.',
            'document.uploaded' => 'Berkas gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ];
    }
}
