<?php

namespace AmidEsfahani\FilamentPersianChronoPicker\Tests\Fixtures;

use Closure;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;

/** A form or infolist of whatever components the test asks for. */
class FormComponent extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public static Closure $components;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<string, mixed>|null */
    public ?array $saved = null;

    /**
     * @param  array<string, mixed>  $state
     */
    public function mount(array $state = []): void
    {
        $this->form->fill($state);
    }

    public function save(): void
    {
        $this->saved = $this->form->getState();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components((static::$components)())->statePath('data');
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}
