<?php

namespace App\Livewire\Concerns;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;

trait ManagesRecords
{
    #[Locked]
    public ?int $recordId = null;

    #[Locked]
    public ?int $retiringId = null;

    #[Locked]
    public string $mode = '';

    public array $data = [];

    public string $notice = '';

    abstract protected function recordClass(): string;

    abstract protected function defaults(): array;

    abstract protected function storeRecord(?Model $record): void;

    protected function validFilters(array $rules): bool
    {
        $validator = Validator::make($this->only(array_keys($rules)), $rules);
        if ($validator->fails()) {
            foreach ($validator->errors()->messages() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return false;
        }

        return true;
    }

    public function create(): void
    {
        Gate::authorize('create', $this->recordClass());
        $this->closeEditor();
        $this->mode = 'create';
        $this->data = $this->defaults();
    }

    public function inspect(int $id): void
    {
        $this->openRecord($id, 'view');
    }

    public function edit(int $id): void
    {
        $this->openRecord($id, 'update');
    }

    protected function openRecord(int $id, string $ability): void
    {
        $record = $this->recordClass()::findOrFail($id);
        Gate::authorize($ability, $record);
        $this->closeEditor();
        $this->recordId = $record->id;
        $this->mode = $ability === 'view' ? 'view' : 'edit';
        foreach ($this->defaults() as $field => $default) {
            $value = $record->getAttribute($field);
            $this->data[$field] = $value instanceof DateTimeInterface ? $value->format('Y-m-d') : ($value ?? $default);
        }
    }

    public function save(): void
    {
        $this->notice = '';
        $record = $this->recordId ? $this->recordClass()::findOrFail($this->recordId) : null;
        Gate::authorize($record ? 'update' : 'create', $record ?? $this->recordClass());
        $this->storeRecord($record);
        $this->closeEditor();
        $this->notice = __('Registro guardado correctamente.');
    }

    public function confirmRetirement(int $id): void
    {
        $record = $this->recordClass()::findOrFail($id);
        Gate::authorize('delete', $record);
        $this->retiringId = $id;
    }

    public function retire(): void
    {
        $this->notice = '';
        abort_unless($this->retiringId !== null, 422);
        $record = $this->recordClass()::findOrFail($this->retiringId);
        Gate::authorize('delete', $record);
        $this->removeRecord($record);
        $this->closeEditor();
        $this->resetPage();
        $this->notice = __('Registro retirado. Se conserva su histórico.');
    }

    protected function removeRecord(Model $record): void
    {
        $record->delete();
    }

    public function closeEditor(): void
    {
        $this->reset('recordId', 'retiringId', 'mode', 'data', 'notice');
        $this->resetValidation();
    }
}
