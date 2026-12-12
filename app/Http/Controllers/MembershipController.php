<?php

namespace App\Http\Controllers;

use App\Models\ManagementPeriod;
use App\Models\Membership;
use App\Models\Position;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MembershipController extends CrudController
{
    protected string $model = Membership::class;
    protected string $routeName = 'memberships';
    protected string $title = 'Data Keanggotaan';
    protected string $singular = 'keanggotaan';
    protected array $viewRoles = ['admin', 'pengurus', 'dosen'];
    protected array $writeRoles = ['admin', 'pengurus'];
    protected array $searchable = ['student.user.name', 'student.nim', 'ukm.name'];
    protected array $with = ['student.user', 'ukm', 'position', 'managementPeriod'];

    protected function intro(): ?string
    {
        return 'Anggota, jabatan, dan periode kepengurusan. Anggota yang pernah aktif tidak dihapus, cukup diubah statusnya menjadi Nonaktif.';
    }

    protected function scope(Builder $query): Builder
    {
        if ($this->hasRole('admin')) {
            return $query;
        }

        return $query->whereIn('ukm_id', $this->staffUkmIds());
    }

    protected function canManage(Model $record, string $action): bool
    {
        return $this->hasRole('admin') || in_array($record->ukm_id, $this->managedUkmIds(), true);
    }

    protected function recordLabel(Model $record): string
    {
        return ($record->student->user->name ?? '-') . ' di ' . ($record->ukm->name ?? '-');
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Mahasiswa', 'value' => fn ($row) => $row->student->user->name . ' (' . $row->student->nim . ')'],
            ['label' => 'UKM', 'key' => 'ukm.name'],
            ['label' => 'Jabatan', 'key' => 'position.name'],
            ['label' => 'Periode', 'key' => 'managementPeriod.name'],
            ['label' => 'Bergabung', 'key' => 'joined_at'],
            ['label' => 'Status', 'badge' => fn ($row) => [$row->status_class, $row->status_label]],
        ];
    }

    protected function filters(): array
    {
        return [
            [
                'name' => 'ukm_id', 'label' => 'Semua UKM',
                'options' => $this->visibleUkmOptions(),
                'apply' => fn ($query, $value) => $query->where('ukm_id', $value),
            ],
            [
                'name' => 'status', 'label' => 'Semua status',
                'options' => Membership::STATUS_LABELS,
                'apply' => fn ($query, $value) => $query->where('status', $value),
            ],
            [
                'name' => 'management_period_id', 'label' => 'Semua periode',
                'options' => ManagementPeriod::orderByDesc('start_date')->pluck('name', 'id')->all(),
                'apply' => fn ($query, $value) => $query->where('management_period_id', $value),
            ],
        ];
    }

    protected function fields(?Model $record): array
    {
        $students = Student::with('user')->orderBy('nim')->get()
            ->mapWithKeys(fn ($student) => [$student->id => $student->nim . ' - ' . $student->user->name])
            ->all();

        return [
            ['name' => 'student_id', 'label' => 'Mahasiswa', 'type' => 'select', 'options' => $students, 'required' => true],
            ['name' => 'ukm_id', 'label' => 'UKM', 'type' => 'select', 'options' => $this->writableUkmOptions(), 'required' => true],
            ['name' => 'position_id', 'label' => 'Jabatan', 'type' => 'select',
                'options' => Position::orderBy('id')->pluck('name', 'id')->all(), 'required' => true],
            ['name' => 'management_period_id', 'label' => 'Periode', 'type' => 'select',
                'options' => ManagementPeriod::orderByDesc('start_date')->pluck('name', 'id')->all(), 'required' => true,
                'value' => $record ? null : ManagementPeriod::where('is_active', true)->value('id')],
            ['name' => 'status', 'label' => 'Status keanggotaan', 'type' => 'select', 'options' => Membership::STATUS_LABELS, 'required' => true,
                'value' => $record ? null : 'aktif'],
            ['name' => 'joined_at', 'label' => 'Tanggal bergabung', 'type' => 'date'],
            ['name' => 'rejection_reason', 'label' => 'Alasan penolakan', 'type' => 'textarea', 'help' => 'Wajib diisi jika status Ditolak.'],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'student_id' => [
                'required', 'exists:students,id',
                Rule::unique('memberships', 'student_id')
                    ->where(fn ($query) => $query
                        ->where('ukm_id', request('ukm_id'))
                        ->where('management_period_id', request('management_period_id')))
                    ->ignore($record?->id),
            ],
            'ukm_id' => ['required', Rule::in(array_keys($this->writableUkmOptions()))],
            'position_id' => ['required', 'exists:positions,id'],
            'management_period_id' => ['required', 'exists:management_periods,id'],
            'status' => ['required', Rule::in(array_keys(Membership::STATUS_LABELS))],
            'joined_at' => ['nullable', 'date'],
            'rejection_reason' => ['nullable', 'string', 'max:500', 'required_if:status,ditolak'],
        ];
    }

    protected function messages(): array
    {
        return [
            'student_id.unique' => 'Mahasiswa ini sudah tercatat di UKM dan periode tersebut.',
            'ukm_id.in' => 'Anda hanya dapat mengelola UKM yang menjadi tanggung jawab Anda.',
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi.',
        ];
    }

    protected function beforeSave(array $data, ?Model $record, Request $request): array
    {
        if (in_array($data['status'], ['aktif', 'ditolak', 'nonaktif'], true)) {
            $data['processed_by'] = $request->user()->id;
            $data['processed_at'] = now();
        }

        if ($data['status'] === 'aktif' && empty($data['joined_at'])) {
            $data['joined_at'] = today()->toDateString();
        }

        if ($data['status'] !== 'ditolak') {
            $data['rejection_reason'] = null;
        }

        return $data;
    }

    protected function deleteBlockedReason(Model $record): ?string
    {
        return in_array($record->status, ['aktif', 'nonaktif'], true)
            ? 'Riwayat keanggotaan tidak dihapus. Ubah statusnya menjadi Nonaktif.'
            : null;
    }
}
