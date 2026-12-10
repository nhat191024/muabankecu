<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageSettings extends Page
{
    use HasPageShield;

    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Hệ thống';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Cấu hình';

    protected static ?string $title = 'Cấu hình';

    /**
     * The settings this page edits.
     *
     * @var list<string>
     */
    private const array KEYS = [
        'site_name',
        'hotline',
        'zalo_phone',
        'email',
        'address',
        'google_maps_embed',
        'ga_measurement_id',
        'gsc_verification',
        'notify_email',
    ];

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::cached());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Thông tin liên hệ')
                        ->columns(2)
                        ->schema([
                            TextInput::make('site_name')
                                ->label('Tên website')
                                ->maxLength(100),
                            TextInput::make('hotline')
                                ->label('Hotline')
                                ->regex('/^[0-9+(). \-]{6,20}$/D')
                                ->validationMessages(['regex' => 'Hotline gồm 6 đến 20 ký tự: số, +, khoảng trắng, dấu chấm, gạch hoặc ngoặc.']),
                            TextInput::make('zalo_phone')
                                ->label('Số Zalo')
                                ->stripCharacters([' ', '.', '-'])
                                ->regex('/^0\d{9}$/D')
                                ->validationMessages(['regex' => 'Số Zalo gồm 10 số, bắt đầu bằng 0.']),
                            TextInput::make('email')
                                ->label('Email hiển thị')
                                ->email()
                                ->maxLength(255),
                            Textarea::make('address')
                                ->label('Địa chỉ')
                                ->rows(3)
                                ->maxLength(500)
                                ->columnSpanFull(),
                        ]),
                    // These three end up inside the markup of public pages, so only exact shapes pass.
                    Section::make('Bản đồ và đo lường')
                        ->schema([
                            Textarea::make('google_maps_embed')
                                ->label('Bản đồ')
                                ->helperText('Dán đường dẫn nhúng hoặc cả thẻ <iframe> lấy từ Google Maps.')
                                ->rows(3)
                                ->maxLength(2000)
                                ->live(onBlur: true)
                                ->afterStateUpdated(self::extract('google_maps_embed', 'iframe', 'src'))
                                ->regex('~^https://www\.google\.com/maps/embed(?:[/?][^\s"\'<>`\\\\]*)?$~D')
                                ->validationMessages(['regex' => 'Bản đồ phải là đường dẫn bắt đầu bằng https://www.google.com/maps/embed.']),
                            TextInput::make('ga_measurement_id')
                                ->label('Mã Google Analytics')
                                ->placeholder('G-XXXXXXXXXX')
                                ->maxLength(50)
                                ->regex('/^G-[A-Z0-9]+$/D')
                                ->validationMessages(['regex' => 'Mã Google Analytics có dạng G-XXXXXXXXXX.']),
                            TextInput::make('gsc_verification')
                                ->label('Mã xác minh Search Console')
                                ->helperText('Dán mã hoặc cả thẻ <meta> Google đưa cho.')
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(self::extract('gsc_verification', 'meta', 'content'))
                                ->regex('/^[A-Za-z0-9_-]+$/D')
                                ->validationMessages(['regex' => 'Mã xác minh chỉ gồm chữ, số, dấu gạch dưới và gạch ngang.']),
                        ]),
                    Section::make('Thông báo')
                        ->schema([
                            TextInput::make('notify_email')
                                ->label('Email nhận báo liên hệ')
                                ->email()
                                ->maxLength(255),
                        ]),
                ])
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Lưu')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        // The page checks access when it opens; a permission can be taken away while it stays open.
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        foreach (self::KEYS as $key) {
            Setting::query()->updateOrCreate(
                ['setting_key' => $key],
                ['setting_value' => filled($data[$key] ?? null) ? $data[$key] : null],
            );
        }

        Notification::make()
            ->success()
            ->title('Đã lưu cấu hình')
            ->send();
    }

    /**
     * Keep only one attribute when someone pastes the whole tag Google hands out.
     */
    private static function extract(string $field, string $tag, string $attribute): Closure
    {
        return function (Set $set, ?string $state) use ($field, $tag, $attribute): void {
            if (preg_match('/<'.$tag.'\b[^>]*?\s'.$attribute.'\s*=\s*(["\'])(.*?)\1/is', (string) $state, $matches)) {
                $set($field, trim(html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            }
        };
    }
}
