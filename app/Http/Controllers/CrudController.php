<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\InteractsWithRoles;
use App\Models\Ukm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Kelas dasar untuk modul CRUD biasa.
 * Setiap modul (mis. Program Studi) cukup menurunkan kelas ini dan mengisi:
 * kolom tabel (columns), isian form (fields), dan aturan validasi (rules).
 * Alur tambah, lihat, ubah, hapus, pencarian, dan pembatasan akses diurus di sini.
 */
abstract class CrudController extends Controller
{
    use InteractsWithRoles;

    protected string $model;       // kelas model, mis. StudyProgram::class
    protected string $routeName;   // awalan nama route, mis. 'study-programs'
    protected string $title;       // judul halaman, mis. 'Program Studi'
    protected string $singular;    // sebutan satu data, mis. 'program studi'
    protected array $viewRoles = ['admin'];   // siapa yang boleh membuka modul
    protected array $writeRoles = ['admin'];  // siapa yang boleh tambah/ubah/hapus
    protected array $searchable = [];         // kolom yang dicari lewat kotak pencarian
    protected array $with = [];               // relasi yang dimuat sekaligus
    protected int $perPage = 15;

    abstract protected function columns(): array;

    abstract protected function fields(?Model $record): array;

    abstract protected function rules(?Model $record): array;

    // ------------------------------------------------------------------
    // Hook yang boleh diganti oleh tiap modul
    // ------------------------------------------------------------------

    protected function filters(): array
    {
        return [];
    }

    protected function intro(): ?string
    {
        return null;
    }

    /** Membatasi data yang boleh dilihat user (mis. pengurus hanya UKM-nya). */
    protected function scope(Builder $query): Builder
    {
        return $query;
    }

    /** Pembatasan per baris untuk aksi 'update' atau 'delete'. */
    protected function canManage(Model $record, string $action): bool
    {
        return true;
    }

    /** Isi pesan jika data tidak boleh dihapus (null = boleh). */
    protected function deleteBlockedReason(Model $record): ?string
    {
        return null;
    }

    protected function beforeSave(array $data, ?Model $record, Request $request): array
    {
        return $data;
    }

    protected function afterSave(Model $record, Request $request): void
    {
    }

    protected function extraActions(Model $record): array
    {
        return [];
    }

    protected function orderBy(Builder $query): Builder
    {
        return $query->latest('id');
    }

    protected function messages(): array
    {
        return [];
    }

    protected function recordLabel(Model $record): string
    {
        return (string) ($record->name ?? $record->title ?? ('#' . $record->getKey()));
    }

    // ------------------------------------------------------------------
    // Hak akses
    // ------------------------------------------------------------------

    protected function can(string $action, ?Model $record = null): bool
    {
        $roles = $action === 'view' ? $this->viewRoles : $this->writeRoles;

        if (! $this->hasAnyRole($roles)) {
            return false;
        }

        if ($record !== null && in_array($action, ['update', 'delete'], true)) {
            return $this->canManage($record, $action);
        }

        return true;
    }

    // ------------------------------------------------------------------
    // Pilihan dropdown yang sering dipakai
    // ------------------------------------------------------------------

    /** UKM yang boleh dipilih saat menulis data: semua untuk admin, UKM yang dikelola untuk pengurus. */
    protected function writableUkmOptions(): array
    {
        $query = Ukm::orderBy('name');

        if (! $this->hasRole('admin')) {
            $query->whereIn('id', $this->managedUkmIds());
        }

        return $query->pluck('name', 'id')->all();
    }

    /** UKM yang boleh dilihat user di dropdown filter: semua untuk admin, selain itu sesuai UKM terkait. */
    protected function visibleUkmOptions(array $extraIds = []): array
    {
        $query = Ukm::orderBy('name');

        if (! $this->hasRole('admin')) {
            $query->whereIn('id', array_merge($this->staffUkmIds(), $extraIds));
        }

        return $query->pluck('name', 'id')->all();
    }

    // ------------------------------------------------------------------
    // Aksi bawaan: index, create, store, edit, update, destroy
    // ------------------------------------------------------------------

    public function index(Request $request): View
    {
        abort_unless($this->can('view'), 403);

        $query = $this->scope($this->model::query())->with($this->with);

        $keyword = trim((string) $request->query('q', ''));

        if ($keyword !== '' && $this->searchable) {
            $query->where(function (Builder $where) use ($keyword) {
                foreach ($this->searchable as $column) {
                    if (str_contains($column, '.')) {
                        $position = strrpos($column, '.');
                        $relation = substr($column, 0, $position);
                        $field = substr($column, $position + 1);
                        $where->orWhereHas($relation, fn ($related) => $related->where($field, 'like', "%{$keyword}%"));
                    } else {
                        $where->orWhere($column, 'like', "%{$keyword}%");
                    }
                }
            });
        }

        foreach ($this->filters() as $filter) {
            $value = $request->query($filter['name']);

            if ($value !== null && $value !== '') {
                $filter['apply']($query, $value);
            }
        }

        $records = $this->orderBy($query)->paginate($this->perPage)->withQueryString();

        return view('crud.index', [
            'title' => $this->title,
            'singular' => $this->singular,
            'routeName' => $this->routeName,
            'intro' => $this->intro(),
            'columns' => $this->columns(),
            'filters' => $this->filters(),
            'hasSearch' => count($this->searchable) > 0,
            'keyword' => $keyword,
            'records' => $records,
            'canCreate' => $this->can('create'),
            'canUpdate' => fn ($row) => $this->can('update', $row),
            'canDelete' => fn ($row) => $this->can('delete', $row),
            'extraActions' => fn ($row) => $this->extraActions($row),
            'recordLabel' => fn ($row) => $this->recordLabel($row),
        ]);
    }

    public function create(): View
    {
        abort_unless($this->can('create'), 403);

        return $this->form(null);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->can('create'), 403);

        $this->persist($request, null);

        return redirect()->route($this->routeName . '.index')
            ->with('success', ucfirst($this->singular) . ' berhasil ditambahkan.');
    }

    public function edit(string $id): View
    {
        $record = $this->findRecord($id);
        abort_unless($this->can('update', $record), 403);

        return $this->form($record);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $record = $this->findRecord($id);
        abort_unless($this->can('update', $record), 403);

        $this->persist($request, $record);

        return redirect()->route($this->routeName . '.index')
            ->with('success', ucfirst($this->singular) . ' berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $record = $this->findRecord($id);
        abort_unless($this->can('delete', $record), 403);

        if ($reason = $this->deleteBlockedReason($record)) {
            return back()->with('error', $reason);
        }

        try {
            $record->delete();
        } catch (QueryException $exception) {
            // Foreign key restrict dari database menolak penghapusan data yang masih dipakai.
            return back()->with('error', 'Data tidak dapat dihapus karena masih dipakai oleh data lain.');
        }

        return back()->with('success', ucfirst($this->singular) . ' berhasil dihapus.');
    }

    // ------------------------------------------------------------------
    // Bagian dalam
    // ------------------------------------------------------------------

    protected function findRecord(string $id): Model
    {
        return $this->scope($this->model::query())->findOrFail($id);
    }

    protected function form(?Model $record): View
    {
        return view('crud.form', [
            'record' => $record,
            'fields' => $this->fields($record),
            'title' => $this->title,
            'singular' => $this->singular,
            'routeName' => $this->routeName,
        ]);
    }

    protected function persist(Request $request, ?Model $record): Model
    {
        $fields = $this->fields($record);
        $names = array_column($fields, 'name');

        // Hanya aturan untuk isian yang memang tampil di form yang dipakai.
        $rules = collect($this->rules($record))
            ->filter(fn ($rule, $key) => in_array(Str::before($key, '.'), $names, true))
            ->all();

        $validated = $request->validate($rules, $this->messages());

        foreach ($fields as $field) {
            if (($field['type'] ?? 'text') === 'checkbox') {
                $validated[$field['name']] = $request->boolean($field['name']);
            }
        }

        // Isian "checkboxes" (banyak pilihan) disimpan lewat afterSave, bukan kolom tabel.
        $columnNames = collect($fields)
            ->reject(fn ($field) => ($field['type'] ?? 'text') === 'checkboxes')
            ->pluck('name')
            ->all();

        $data = $this->beforeSave(Arr::only($validated, $columnNames), $record, $request);

        return DB::transaction(function () use ($record, $data, $request) {
            if ($record) {
                $record->update($data);
            } else {
                $record = $this->model::create($data);
            }

            $this->afterSave($record, $request);

            return $record;
        });
    }
}
