<?php

namespace App\Filament\Resources\TemplatWas;

use App\Enums\Izin;
use App\Enums\KejadianWa;
use App\Filament\Clusters\Whatsapp\WhatsappCluster;
use App\Filament\Resources\TemplatWas\Pages\ManageTemplatWas;
use App\Models\TemplatWa;
use App\Services\Fonnte\TemplatPesan;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Templat pesan per kejadian dengan placeholder dan pratinjau (FR-17). */
class TemplatWaResource extends Resource
{
    protected static ?string $model = TemplatWa::class;

    protected static ?string $modelLabel = 'templat pesan';

    protected static ?string $pluralModelLabel = 'templat pesan WhatsApp';

    protected static ?string $navigationLabel = 'Templat pesan';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = WhatsappCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Izin::PengaturanFonnte->value) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $placeholder = collect(KejadianWa::placeholder())->map(fn (string $p) => '{'.$p.'}')->join(', ');

        return $schema->components([
            Toggle::make('aktif')->label('Kejadian ini mengirim notifikasi')
                ->disabled(fn (TemplatWa $record) => ! $record->kejadian->dapatDinonaktifkan())
                ->helperText(fn (TemplatWa $record) => $record->kejadian->dapatDinonaktifkan() ? null : 'Kode verifikasi selalu aktif.'),
            Textarea::make('isi')->label('Isi pesan')->required()->rows(6)->maxLength(2000)->live(onBlur: true)
                ->helperText('Placeholder: '.$placeholder)
                ->rule(fn (TemplatWa $record) => function (string $atribut, mixed $nilai, Closure $gagal) use ($record) {
                    preg_match_all('/\{(\w+)\}/', (string) $nilai, $cocok);
                    $asing = array_diff($cocok[1], KejadianWa::placeholder());
                    if ($asing !== []) {
                        $gagal('Placeholder tidak dikenal: {'.implode('}, {', array_unique($asing)).'}.');
                    }
                    if ($record->kejadian->mendesak() && ! str_contains((string) $nilai, '{kode}')) {
                        $gagal('Templat berkode (verifikasi dan reset password) harus memuat {kode}.');
                    }
                }),
            Section::make('Pratinjau (data contoh)')->schema([
                Text::make(fn (Get $get, TemplatWa $record) => app(TemplatPesan::class)->render($record->kejadian, KejadianWa::dataContoh(), (string) $get('isi'))),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kejadian')->label('Kejadian')->formatStateUsing(fn (KejadianWa $state) => $state->label())->wrap(),
                IconColumn::make('aktif')->label('Aktif')->boolean(),
                TextColumn::make('isi')->label('Isi')->limit(80)->wrap(),
            ])
            ->recordActions([EditAction::make()])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTemplatWas::route('/')];
    }
}
