<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\ActivityParticipant;
use App\Models\ManagementPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends CrudController
{
    protected string $model = Activity::class;
    protected string $routeName = 'activities';
    protected string $title = 'Kegiatan UKM';
    protected string $singular = 'kegiatan';
    protected array $viewRoles = ['admin', 'dosen', 'pengurus', 'anggota'];
    protected array $writeRoles = ['admin', 'pengurus'];
    protected array $searchable = ['title', 'location', 'ukm.name'];
    protected array $with = ['ukm', 'category'];

    private array $joinedIds = [];

    protected function scope(Builder $query): Builder
    {
        $query->withCount('participants');

        if ($this->hasRole('admin')) {
            return $query;
        }

        $ukmIds = array_values(array_unique(array_merge($this->staffUkmIds(), $this->memberUkmIds())));

        return $query->whereIn('ukm_id', $ukmIds);
    }

    protected function orderBy(Builder $query): Builder
    {
        return $query->orderByDesc('start_date');
    }

    protected function canManage(Model $record, string $action): bool
    {
        return $this->hasRole('admin') || in_array($record->ukm_id, $this->managedUkmIds(), true);
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kegiatan', 'key' => 'title'],
            ['label' => 'UKM', 'key' => 'ukm.name'],
            ['label' => 'Kategori', 'key' => 'category.name'],
            ['label' => 'Tanggal', 'key' => 'start_date'],
            ['label' => 'Lokasi', 'key' => 'location'],
            ['label' => 'Peserta', 'key' => 'participants_count'],
        ];
    }

    protected function filters(): array
    {
        return [
            [
                'name' => 'ukm_id', 'label' => 'Semua UKM',
                'options' => $this->visibleUkmOptions($this->memberUkmIds()),
                'apply' => fn ($query, $value) => $query->where('ukm_id', $value),
            ],
            [
                'name' => 'activity_category_id', 'label' => 'Semua kategori',
                'options' => ActivityCategory::orderBy('name')->pluck('name', 'id')->all(),
                'apply' => fn ($query, $value) => $query->where('activity_category_id', $value),
            ],
        ];
    }

    protected function joinedActivityIds(): array
    {
        $userId = auth()->id();

        if (! isset($this->joinedIds[$userId])) {
            $student = $this->currentStudent();
            $this->joinedIds[$userId] = $student
                ? ActivityParticipant::where('student_id', $student->id)->pluck('activity_id')->map(fn ($id) => (int) $id)->all()
                : [];
        }

        return $this->joinedIds[$userId];
    }

    protected function extraActions(Model $record): array
    {
        $actions = [[
            'label' => 'Peserta',
            'url' => route('participants.index', ['activity' => $record->id]),
            'class' => 'btn-outline',
        ]];

        if ($this->currentStudent()
            && in_array($record->ukm_id, $this->memberUkmIds(), true)
            && ! in_array($record->id, $this->joinedActivityIds(), true)) {
            $actions[] = [
                'label' => 'Daftar',
                'url' => route('activities.join', $record->id),
                'method' => 'POST',
                'class' => 'btn-primary',
            ];
        }

        return $actions;
    }

    protected function fields(?Model $record): array
    {
        return [
            ['name' => 'ukm_id', 'label' => 'UKM', 'type' => 'select', 'options' => $this->writableUkmOptions(), 'required' => true],
            ['name' => 'activity_category_id', 'label' => 'Kategori kegiatan', 'type' => 'select',
                'options' => ActivityCategory::orderBy('name')->pluck('name', 'id')->all(), 'required' => true],
            ['name' => 'management_period_id', 'label' => 'Periode', 'type' => 'select',
                'options' => ManagementPeriod::orderByDesc('start_date')->pluck('name', 'id')->all(), 'required' => true,
                'value' => $record ? null : ManagementPeriod::where('is_active', true)->value('id')],
            ['name' => 'title', 'label' => 'Nama kegiatan', 'required' => true, 'full' => true],
            ['name' => 'location', 'label' => 'Lokasi'],
            ['name' => 'start_date', 'label' => 'Tanggal mulai', 'type' => 'date', 'required' => true],
            ['name' => 'end_date', 'label' => 'Tanggal selesai', 'type' => 'date'],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'ukm_id' => ['required', Rule::in(array_keys($this->writableUkmOptions()))],
            'activity_category_id' => ['required', 'exists:activity_categories,id'],
            'management_period_id' => ['required', 'exists:management_periods,id'],
            'title' => ['required', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:200'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function messages(): array
    {
        return ['ukm_id.in' => 'Anda hanya dapat mengelola kegiatan UKM yang menjadi tanggung jawab Anda.'];
    }

    protected function beforeSave(array $data, ?Model $record, Request $request): array
    {
        if (! $record) {
            $data['created_by'] = $request->user()->id;
        }

        return $data;
    }

    protected function deleteBlockedReason(Model $record): ?string
    {
        return $record->participants()->exists()
            ? 'Kegiatan ini sudah punya peserta. Hapus data pesertanya terlebih dahulu.'
            : null;
    }

    /** Anggota mendaftar ke kegiatan UKM yang dia ikuti. */
    public function join(Activity $activity): RedirectResponse
    {
        $student = $this->currentStudent();

        abort_unless($student && in_array($activity->ukm_id, $this->memberUkmIds(), true), 403);

        ActivityParticipant::firstOrCreate(
            ['activity_id' => $activity->id, 'student_id' => $student->id],
            ['participation_role' => 'peserta', 'attendance_status' => 'terdaftar']
        );

        return back()->with('success', 'Anda berhasil mendaftar pada kegiatan "' . $activity->title . '".');
    }
}
