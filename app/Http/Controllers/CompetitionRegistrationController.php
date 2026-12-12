<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionRegistration;
use App\Models\Membership;
use App\Models\Student;
use App\Models\Ukm;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompetitionRegistrationController extends CrudController
{
    protected string $model = CompetitionRegistration::class;
    protected string $routeName = 'registrations';
    protected string $title = 'Pendaftaran Perlombaan';
    protected string $singular = 'pendaftaran lomba';
    protected array $viewRoles = ['admin', 'dosen', 'pengurus', 'anggota'];
    protected array $writeRoles = ['admin', 'pengurus', 'anggota'];
    protected array $searchable = ['student.user.name', 'student.nim', 'competition.name'];
    protected array $with = ['student.user', 'competition', 'ukm'];

    protected function intro(): ?string
    {
        return 'Anggota mendaftar lomba atas nama UKM-nya. Pengurus memeriksa partisipasi anggota dengan mengubah status pendaftaran.';
    }

    protected function scope(Builder $query): Builder
    {
        if ($this->hasRole('admin')) {
            return $query;
        }

        $ukmIds = $this->staffUkmIds();
        $student = $this->currentStudent();

        return $query->where(function (Builder $where) use ($ukmIds, $student) {
            $where->whereIn('ukm_id', $ukmIds);

            if ($student) {
                $where->orWhere('student_id', $student->id);
            }
        });
    }

    protected function can(string $action, ?Model $record = null): bool
    {
        if ($action === 'create') {
            return $this->hasAnyRole(['admin', 'anggota']);
        }

        return parent::can($action, $record);
    }

    private function isOwn(Model $record): bool
    {
        return $this->currentStudent()?->id === $record->student_id;
    }

    /** Admin atau pengurus UKM terkait (bukan untuk pendaftarannya sendiri) boleh memeriksa. */
    private function staffMayCheck(Model $record): bool
    {
        return $this->hasRole('admin')
            || (in_array($record->ukm_id, $this->managedUkmIds(), true) && ! $this->isOwn($record));
    }

    protected function canManage(Model $record, string $action): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        $ownPending = $this->isOwn($record) && $record->status === 'menunggu';

        if ($action === 'delete') {
            return $ownPending;
        }

        return $this->staffMayCheck($record) || $ownPending;
    }

    protected function recordLabel(Model $record): string
    {
        return ($record->student->user->name ?? '-') . ' - ' . ($record->competition->name ?? '-');
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Mahasiswa', 'value' => fn ($row) => $row->student->user->name . ' (' . $row->student->nim . ')'],
            ['label' => 'Lomba', 'key' => 'competition.name'],
            ['label' => 'Mewakili UKM', 'key' => 'ukm.name'],
            ['label' => 'Didaftarkan', 'key' => 'registered_at'],
            ['label' => 'Status', 'badge' => fn ($row) => [$row->status_class, $row->status_label]],
            ['label' => 'Catatan', 'key' => 'note'],
        ];
    }

    protected function filters(): array
    {
        return [
            [
                'name' => 'status', 'label' => 'Semua status', 'options' => CompetitionRegistration::STATUS_LABELS,
                'apply' => fn ($query, $value) => $query->where('status', $value),
            ],
            [
                'name' => 'ukm_id', 'label' => 'Semua UKM', 'options' => $this->visibleUkmOptions($this->memberUkmIds()),
                'apply' => fn ($query, $value) => $query->where('ukm_id', $value),
            ],
        ];
    }

    private function memberUkmOptions(): array
    {
        return Ukm::whereIn('id', $this->memberUkmIds())->orderBy('name')->pluck('name', 'id')->all();
    }

    protected function fields(?Model $record): array
    {
        if ($record === null) {
            $fields = [];

            if ($this->hasRole('admin')) {
                $students = Student::with('user')->orderBy('nim')->get()
                    ->mapWithKeys(fn ($student) => [$student->id => $student->nim . ' - ' . $student->user->name])->all();
                $fields[] = ['name' => 'student_id', 'label' => 'Mahasiswa', 'type' => 'select', 'options' => $students, 'required' => true];
            }

            $fields[] = ['name' => 'competition_id', 'label' => 'Lomba (yang pendaftarannya masih dibuka)', 'type' => 'select', 'required' => true,
                'options' => Competition::open()->orderBy('registration_deadline')->pluck('name', 'id')->all(),
                'value' => request('competition')];
            $fields[] = ['name' => 'ukm_id', 'label' => 'Mewakili UKM', 'type' => 'select', 'required' => true,
                'options' => $this->hasRole('admin') ? Ukm::orderBy('name')->pluck('name', 'id')->all() : $this->memberUkmOptions(),
                'value' => request('ukm')];
            $fields[] = ['name' => 'note', 'label' => 'Catatan', 'type' => 'textarea'];

            return $fields;
        }

        if ($this->staffMayCheck($record)) {
            return [
                ['name' => 'status', 'label' => 'Status pemeriksaan partisipasi', 'type' => 'select',
                    'options' => Options::REGISTRATION_STATUS, 'required' => true],
                ['name' => 'note', 'label' => 'Catatan', 'type' => 'textarea', 'help' => 'Wajib diisi jika status Ditolak.'],
            ];
        }

        return [
            ['name' => 'ukm_id', 'label' => 'Mewakili UKM', 'type' => 'select', 'options' => $this->memberUkmOptions(), 'required' => true],
            ['name' => 'note', 'label' => 'Catatan', 'type' => 'textarea'],
        ];
    }

    private function resolveStudentId(?Model $record): ?int
    {
        if ($record) {
            return $record->student_id;
        }

        if ($this->hasRole('admin')) {
            return (int) request('student_id');
        }

        return $this->currentStudent()?->id;
    }

    protected function rules(?Model $record): array
    {
        $studentId = $this->resolveStudentId($record);

        return [
            'student_id' => ['required', 'exists:students,id'],
            'competition_id' => [
                'required',
                Rule::exists('competitions', 'id')->where(fn ($query) => $query->whereDate('registration_deadline', '>=', today())),
                Rule::unique('competition_registrations', 'competition_id')->where('student_id', $studentId),
            ],
            'ukm_id' => ['required', 'exists:ukms,id', function ($attribute, $value, $fail) use ($studentId) {
                $isMember = Membership::where('student_id', $studentId)
                    ->where('ukm_id', $value)->where('status', 'aktif')->exists();

                if (! $isMember) {
                    $fail('Mahasiswa tersebut bukan anggota aktif UKM yang dipilih.');
                }
            }],
            'status' => ['required', Rule::in(array_keys(Options::REGISTRATION_STATUS))],
            'note' => ['nullable', 'string', 'max:500', 'required_if:status,ditolak'],
        ];
    }

    protected function messages(): array
    {
        return [
            'competition_id.unique' => 'Mahasiswa ini sudah terdaftar pada lomba tersebut.',
            'competition_id.exists' => 'Lomba tidak ditemukan atau pendaftarannya sudah ditutup.',
            'note.required_if' => 'Catatan wajib diisi jika pendaftaran ditolak.',
        ];
    }

    protected function beforeSave(array $data, ?Model $record, Request $request): array
    {
        if (! $record) {
            $data['student_id'] = $this->resolveStudentId(null);
            $data['status'] = 'menunggu';
            $data['registered_at'] = now();
        } elseif (isset($data['status'])) {
            $data['checked_by'] = $request->user()->id;
            $data['checked_at'] = now();
        }

        return $data;
    }
}
