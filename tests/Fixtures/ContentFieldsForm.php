<?php

namespace Tests\Fixtures;

use App\Filament\Schemas\ContentEditor;
use App\Filament\Schemas\PublishStatusSelect;
use App\Filament\Schemas\SeoSection;
use App\Filament\Schemas\SlugInputs;
use App\Models\Page;
use App\Models\Post;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;

/**
 * Hosts the shared form components until resources use them. Without a record it
 * creates a post, the way a Filament create page does.
 */
class ContentFieldsForm extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public ?Model $record = null;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(?Model $record = null): void
    {
        $this->record = $record;

        $this->form->fill($record?->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...SlugInputs::make('title', 'Tiêu đề', '/tin-tuc/', Page::RESERVED_SLUGS),
                PublishStatusSelect::make(),
                ContentEditor::make('content'),
                SeoSection::make('title'),
            ])
            ->statePath('data')
            ->model($this->record ?? Post::class);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        if ($this->record) {
            $this->record->update($data);
        } else {
            $this->record = Post::create($data);
        }

        $this->form->model($this->record)->saveRelationships();
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}
