<?php

namespace App\Http\Controllers;

use App\Models\ManagementPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManagementPeriodController extends CrudController
{
    protected string $model = ManagementPeriod::class;
    protected string $routeName = 'periods';
    protected string $title = 'Periode Kepengurusan';
    protected string $singular = 'periode kepengurusan';
    protected array $searchable = ['name'];

    protected function intro(): ?string
    {
        return 'Hanya satu periode yang berstatus aktif. Mengaktifkan satu periode otomatis menonaktifkan yang lain.';
    }

    protected function orderBy(Builder $query): Builder
    {
        return $query->orderByDesc('start_date');
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Periode', 'key' => 'name'],
            ['label' => 'Mulai', 'key' => 'start_date'],
            ['label' => 'Selesai', 'key' => 'end_date'],
            ['label' => 'Aktif', 'value' => fn ($row) => $row->is_active],
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama periode (mis. 2026/2027)', 'required' => true],
            ['name' => 'start_date', 'label' => 'Tanggal mulai', 'type' => 'date', 'required' => true],
            ['name' => 'end_date', 'label' => 'Tanggal selesai', 'type' => 'date', 'required' => true],
            ['name' => 'is_active', 'label' => 'Periode aktif', 'type' => 'checkbox'],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('management_periods', 'name')->ignore($record?->id)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function afterSave(Model $record, Request $request): void
    {
        if ($record->is_active) {
            ManagementPeriod::where('id', '!=', $record->id)->update(['is_active' => false]);
        }
    }
}
