<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Payments\CmiGateway;
use App\Domain\Payments\StripeGateway;
use App\Filament\Support\AdminOnly;
use App\Support\Settings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Réglages du riad : nom, contacts, textes de l'accueil, règles de réservation.
 *
 * @property-read Schema $form
 */
class SettingsPage extends Page
{
    use AdminOnly;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Réglages du riad';

    protected static ?string $title = 'Réglages du riad';

    protected static string|\UnitEnum|null $navigationGroup = 'Réglages';

    protected static ?string $slug = 'reglages';

    /** @var array<string,mixed> */
    public ?array $data = [];

    public function mount(Settings $settings): void
    {
        $this->form->fill($settings->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Tabs::make()->tabs([
                Tab::make('Le riad')->columns(2)->schema([
                    TextInput::make('riad_name')->label('Nom du riad')->required()->maxLength(80),
                    TextInput::make('tagline')->label('Phrase de présentation (pied de page)')->maxLength(160),
                    TextInput::make('district')->label('Quartier')->required()->maxLength(60),
                    TextInput::make('city')->label('Ville')->required()->maxLength(60),
                    TextInput::make('address')->label('Adresse complète')->required()->maxLength(255)->columnSpanFull(),
                    TextInput::make('map_lat')->label('Latitude')->required()->numeric(),
                    TextInput::make('map_lng')->label('Longitude')->required()->numeric(),
                ]),
                Tab::make('Contacts')->columns(2)->schema([
                    TextInput::make('phone')->label('Téléphone affiché')->required()->maxLength(40),
                    TextInput::make('whatsapp')->label('WhatsApp (chiffres, avec indicatif)')->required()->regex('/^\d{8,15}$/')->helperText('ex. 212600000000'),
                    TextInput::make('email')->label('E-mail de la réception')->email()->required()->helperText('Reçoit les alertes de nouvelles demandes.'),
                    TextInput::make('reception_hours')->label('Horaires de la réception')->required()->maxLength(80),
                    TextInput::make('instagram')->label('Instagram (URL)')->url(),
                    TextInput::make('facebook')->label('Facebook (URL)')->url(),
                ]),
                Tab::make('Textes de l\'accueil')->columns(2)->schema([
                    TextInput::make('hero_title')->label('Titre (début)')->required()->maxLength(80),
                    TextInput::make('hero_title_em')->label('Titre (partie dorée)')->required()->maxLength(80),
                    Textarea::make('hero_lead')->label('Texte sous le titre')->required()->rows(2)->maxLength(300)->columnSpanFull(),
                    TextInput::make('intro_title')->label('La maison : titre')->maxLength(80),
                    TextInput::make('intro_title_em')->label('La maison : partie dorée')->maxLength(80),
                    TextInput::make('intro_text')->label('La maison : texte')->maxLength(255),
                    TextInput::make('intro_text_em')->label('La maison : texte doré')->maxLength(255),
                    TextInput::make('minutes_to_square')->label('Minutes à pied de Jemaa el-Fna')->numeric()->integer()->minValue(1),
                    Textarea::make('medina_intro')->label('Texte « La médina, à pied »')->rows(2)->maxLength(300),
                    Repeater::make('direct_perks')->label('Avantages de la réservation directe')->columns(2)->maxItems(6)->columnSpanFull()->schema([
                        TextInput::make('title')->label('Titre')->required()->maxLength(40),
                        TextInput::make('text')->label('Détail')->required()->maxLength(120),
                    ]),
                ]),
                Tab::make('Réservation')->columns(3)->schema([
                    TimePicker::make('check_in_from')->label('Arrivée à partir de')->seconds(false)->required(),
                    TimePicker::make('check_out_until')->label('Départ avant')->seconds(false)->required(),
                    TextInput::make('pending_hold_hours')->label('Délai de confirmation')->numeric()->integer()->minValue(1)->maxValue(168)->suffix('heures')->required()
                        ->helperText('Après ce délai sans confirmation, la demande expire et la chambre est libérée.'),
                    Textarea::make('cancellation_policy')->label('Conditions d\'annulation')->rows(2)->maxLength(500)->columnSpanFull(),
                ]),
                Tab::make('Facturation')->columns(3)->schema([
                    TextInput::make('legal_name')->label('Raison sociale')->maxLength(120)->helperText('Vide = nom du riad.'),
                    TextInput::make('legal_ice')->label('ICE')->maxLength(20),
                    TextInput::make('legal_if')->label('Identifiant fiscal (IF)')->maxLength(20),
                    TextInput::make('legal_rc')->label('Registre de commerce (RC)')->maxLength(30),
                    TextInput::make('legal_tp')->label('Taxe professionnelle (TP)')->maxLength(30),
                    TextInput::make('vat_rate')->label('TVA incluse dans les prix')->numeric()->minValue(0)->maxValue(30)->suffix('%')->required()
                        ->helperText('Hébergement au Maroc : 10 % en général. À confirmer avec le comptable.'),
                ]),
                Tab::make('Paiement')->columns(2)->schema([
                    Select::make('payment_provider')->label('Paiement en ligne de l\'acompte')->required()
                        ->options(['none' => 'Désactivé (paiement sur place)', 'cmi' => 'CMI (cartes marocaines et internationales)', 'stripe' => 'Stripe (cartes internationales)'])
                        ->helperText(fn () => 'CMI : '.(CmiGateway::fromConfig()->isConfigured() ? 'clés présentes' : 'clés absentes du fichier .env')
                            .' · Stripe : '.(StripeGateway::fromConfig()->isConfigured() ? 'clés présentes' : 'clés absentes du fichier .env')
                            .'. Sans clés, le bouton de paiement reste caché.'),
                    TextInput::make('deposit_percent')->label('Acompte demandé')->numeric()->integer()->minValue(0)->maxValue(100)->suffix('%')->required()
                        ->helperText('Acompte payé = demande confirmée automatiquement.'),
                ]),
                Tab::make('English')->columns(2)->schema([
                    Text::make('Version anglaise du site (/en). Un champ vide affiche le texte français.')->columnSpanFull(),
                    TextInput::make('tagline_en')->label('Tagline')->maxLength(160),
                    TextInput::make('reception_hours_en')->label('Reception hours')->maxLength(80),
                    TextInput::make('hero_title_en')->label('Hero title')->maxLength(80),
                    TextInput::make('hero_title_em_en')->label('Hero title (gold part)')->maxLength(80),
                    Textarea::make('hero_lead_en')->label('Hero text')->rows(2)->maxLength(300)->columnSpanFull(),
                    TextInput::make('intro_title_en')->label('The house: title')->maxLength(80),
                    TextInput::make('intro_title_em_en')->label('The house: gold part')->maxLength(80),
                    TextInput::make('intro_text_en')->label('The house: text')->maxLength(255),
                    TextInput::make('intro_text_em_en')->label('The house: gold text')->maxLength(255),
                    Textarea::make('medina_intro_en')->label('“The medina, on foot” text')->rows(2)->maxLength(300)->columnSpanFull(),
                    Repeater::make('direct_perks_en')->label('Direct booking perks')->columns(2)->maxItems(6)->columnSpanFull()->schema([
                        TextInput::make('title')->label('Title')->required()->maxLength(40),
                        TextInput::make('text')->label('Detail')->required()->maxLength(120),
                    ]),
                    Textarea::make('cancellation_policy_en')->label('Cancellation policy')->rows(2)->maxLength(500)->columnSpanFull(),
                    Textarea::make('legal_notice_en')->label('Legal notice')->rows(6)->columnSpanFull(),
                    Textarea::make('privacy_policy_en')->label('Privacy policy')->rows(6)->columnSpanFull(),
                ]),
                Tab::make('Pages légales')->schema([
                    Textarea::make('legal_notice')->label('Mentions légales')->rows(10),
                    Textarea::make('privacy_policy')->label('Politique de confidentialité')->rows(10),
                ]),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Enregistrer')->submit('save')])]),
        ]);
    }

    public function save(Settings $settings): void
    {
        $data = $this->form->getState();
        foreach (['check_in_from', 'check_out_until'] as $k) {
            if (isset($data[$k])) {
                $data[$k] = substr((string) $data[$k], 0, 5);
            }
        }
        $settings->set($data);
        Notification::make()->title('Réglages enregistrés')->success()->send();
    }
}
