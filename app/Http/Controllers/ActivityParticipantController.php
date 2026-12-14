<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\Student;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ActivityParticipantController extends CrudController
{
    protected string $model = ActivityParticipant::class;
    protected string $routeName = 'participants';
    protected string $title = 'Partisipasi Kegiatan';
    protected string $singular = 'peserta kegiatan';
    protected array $viewRoles = ['admin', 'dosen', 'pengurus', 'anggota'];
    protected array $writeRoles = ['admin', 'pengurus', 'anggota'];
    protected array $searchable = ['student.user.name', 'student.nim', 'activity.title'];
    protected array $with = ['student.user', 'activity.ukm'];

    protected function intro(): ?string
    {
        return $this->hasAnyRole(['admin', 'pengurus'])
            ? 'Kelola peserta kegiatan UKM. Anggota juga dapat mendaftar sendiri dari menu Kegiatan UKM.'
            : 'Kegiatan yang Anda ikuti. Anda dapat membatalkan pendaftaran selama statusnya masih Terdaftar.';
    }

    /** Admin: semua. Lainnya: peserta kegiatan di UKM terkait, ditambah keikutsertaan milik sendiri. */
    protected function scope(Builder $query): Builder
    {
        if ($this->hasRole('admin')) {
            return $query;
        }

        $ukmIds = $this->staffUkmIds();
        $student = $this->currentStudent();

        return $query->where(function (Builder $where) use ($ukmIds, $student) {
            $where->whereHas('activity', fn ($activity) => $activity->whereIn('ukm_id', $ukmIds));

            if ($student) {
                $where->orWhere('student_id', $student->id);
            }
        });
    }

    protected function can(string $action, ?Model $record = null): bool
    {
        if ($action === 'create') {
            return $this->hasAnyRole(['admin', 'pengurus']);
        }

        return parent::can($action, $record);
    }

    protected function canManage(Model $record, string $action): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        $manages = in_array($record->activity->ukm_id, $this->managedUkmIds(), true);

        if ($action === 'delete') {
            $own = $this->currentStudent()?->id === $record->student_id;

            return $manages || ($own && $record->attendance_status === 'terdaftar');
        }

        return $manages;
    }

    protected function recordLabel(Model $record): string
    {
        return ($record->student->user->name ?? '-') . ' pada ' . ($record->activity->title ?? '-');
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Mahasiswa', 'key' => 'student.user.name'],
            ['label' => 'NIM', 'key' => 'student.nim'],
            ['label' => 'Kegiatan', 'key' => 'activity.title'],
            ['label' => 'UKM', 'key' => 'activity.ukm.name'],
            ['label' => 'Peran', 'value' => fn ($row) => Options::ACTIVITY_ROLES[$row->participation_role] ?? $row->participation_role],
            ['label' => 'Kehadiran', 'value' => fn ($row) => Options::ATTENDANCE[$row->attendance_status] ?? $row->attendance_status],
        ];
    }

    protected function filters(): array
    {
        $activities = Activity::query();

        if (! $this->hasRole('admin')) {
            $activities->whereIn('ukm_id', array_merge($this->staffUkmIds(), $this->memberUkmIds()));
        }

        return [[
            'name' => 'activity',
            'label' => 'Semua kegiatan',
            'options' => $activities->orderByDesc('start_date')->pluck('title', 'id')->all(),
            'apply' => fn ($query, $value) => $query->where('activity_id', $value),
        ]];
    }

    protected function fields(?Model $record): array
    {
        $activities = Activity::with('ukm')
            ->when(! $this->hasRole('admin'), fn ($query) => $query->whereIn('ukm_id', $this->managedUkmIds()))
            ->orderByDesc('start_date')->get()
            ->mapWithKeys(fn ($activity) => [$activity->id => $activity->title . ' (' . $activity->ukm->name . ')'])
            ->all();

        $students = Student::with('user')
            ->when(! $this->hasRole('admin'), function ($query) {
                $query->whereHas('memberships', fn ($member) => $member
                    ->where('status', 'aktif')->whereIn('ukm_id', $this->managedUkmIds()));
            })
            ->orderBy('nim')->get()
            ->mapWithKeys(fn ($student) => [$student->id => $student->nim . ' - ' . $student->user->name])
            ->all();

        return [
            ['name' => 'activity_id', 'label' => 'Kegiatan', 'type' => 'select', 'options' => $activities, 'required' => true,
                'value' => $record ? null : request('activity')],
            ['name' => 'student_id', 'label' => 'Mahasiswa', 'type' => 'select', 'options' => $students, 'required' => true,
                'help' => 'Untuk pengurus: hanya anggota aktif UKM Anda.'],
            ['name' => 'participation_role', 'label' => 'Peran', 'type' => 'select', 'options' => Options::ACTIVITY_ROLES, 'required' => true,
                'value' => $record ? null : 'peserta'],
            ['name' => 'attendance_status', 'label' => 'Kehadiran', 'type' => 'select', 'options' => Options::ATTENDANCE, 'required' => true,
                'value' => $record ? null : 'terdaftar'],
        ];
    }

    protected function rules(?Model $record): array
    {
        $activityIds = array_keys($this->fields($record)[0]['options']);
        $studentIds = array_keys($this->fields($record)[1]['options']);

        return [
            'activity_id' => ['required', Rule::in($activityIds)],
            'student_id' => [
                'required', Rule::in($studentIds),
                Rule::unique('activity_participants', 'student_id')
                    ->where('activity_id', request('activity_id'))
                    ->ignore($record?->id),
            ],
            'participation_role' => ['required', Rule::in(array_keys(Options::ACTIVITY_ROLES))],
            'attendance_status' => ['required', Rule::in(array_keys(Options::ATTENDANCE))],
        ];
    }

    protected function messages(): array
    {
        return [
            'student_id.unique' => 'Mahasiswa ini sudah terdaftar pada kegiatan tersebut.',
            'student_id.in' => 'Mahasiswa harus anggota aktif UKM yang Anda kelola.',
            'activity_id.in' => 'Anda hanya dapat mengelola kegiatan UKM yang menjadi tanggung jawab Anda.',
        ];
    }
}
