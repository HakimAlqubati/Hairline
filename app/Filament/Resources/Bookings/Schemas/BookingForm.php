<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Schemas;

use App\Models\Booking;
use App\Models\Service;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make(__('admin.steps.booking_details'))
                        ->schema([
                            Grid::make(4)->schema([
                                TextInput::make('booking_number')
                                    ->label(__('admin.fields.booking_number'))
                                    ->default(fn (): string => 'HL-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(2))))
                                    ->required()
                                    ->unique(ignoreRecord: true),

                                Select::make('customer_id')
                                    ->label(__('admin.fields.customer'))
                                    ->relationship('customer', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                TextInput::make('guests_count')
                                    ->label(__('admin.fields.guests_count'))
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->required(),

                                Select::make('status')
                                    ->label(__('admin.fields.status'))
                                    ->options([
                                        'pending' => __('admin.statuses.pending'),
                                        'confirmed' => __('admin.statuses.confirmed'),
                                        'in_progress' => __('admin.statuses.in_progress'),
                                        'completed' => __('admin.statuses.completed'),
                                        'cancelled' => __('admin.statuses.cancelled'),
                                        'no_show' => __('admin.statuses.no_show'),
                                    ])
                                    ->default('confirmed')
                                    ->required(),
                            ]),

                            Grid::make(3)->schema([
                                DatePicker::make('booking_date')
                                    ->label(__('admin.fields.booking_date'))
                                    ->required(),

                                TimePicker::make('overall_start_time')
                                    ->label(__('admin.fields.overall_start_time'))
                                    ->required(),

                                TimePicker::make('overall_end_time')
                                    ->label(__('admin.fields.overall_end_time'))
                                    ->required(),
                            ]),

                            Textarea::make('admin_notes.ar')
                                ->label(__('admin.fields.admin_notes'))
                                ->rows(3)
                                ->columnSpanFull()
                                ->nullable(),

                            Hidden::make('admin_notes.en'),

                            Textarea::make('customer_notes')
                                ->label(__('admin.fields.customer_notes'))
                                ->placeholder(__('admin.placeholders.customer_notes'))
                                ->rows(3)
                                ->columnSpanFull()
                                ->nullable()
                                ->hidden(),

                            Select::make('customer_type')
                                ->label(__('admin.fields.customer_type'))
                                ->options([
                                    Booking::CUSTOMER_TYPE_REGISTERED => __('admin.options.customer_type_registered'),
                                ])
                                ->default(Booking::CUSTOMER_TYPE_REGISTERED)
                                ->required()
                                ->hidden(),

                            Select::make('booking_type')
                                ->label(__('admin.fields.booking_type'))
                                ->options([
                                    'salon' => __('admin.options.booking_type_salon'),
                                    'home' => __('admin.options.booking_type_home'),
                                ])
                                ->default('salon')
                                ->required()
                                ->hidden(),

                            Select::make('customer_address_id')
                                ->label(__('admin.fields.customer_address'))
                                ->relationship('customerAddress', 'street_name')
                                ->searchable()
                                ->preload()
                                ->nullable()
                                ->hidden(),
                        ]),

                    Step::make(__('admin.steps.booking_items'))
                        ->schema([
                            Repeater::make('items')
                                ->label(__('admin.resources.booking_items'))
                                ->hiddenLabel()
                                ->relationship('items')
                                ->defaultItems(0)
                                ->compact()
                                ->addActionLabel(__('admin.actions.add_booking_item'))
                                ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => [
                                    'unit_price' => 0.00,
                                    'duration_minutes' => self::calculateDurationMinutes($data),
                                    ...$data,
                                ])
                                ->mutateRelationshipDataBeforeSaveUsing(function (array $data): array {
                                    $durationMinutes = self::calculateDurationMinutes($data);

                                    if ($durationMinutes > 0) {
                                        $data['duration_minutes'] = $durationMinutes;
                                    }

                                    return $data;
                                })
                                ->table([
                                    TableColumn::make(__('admin.fields.service'))
                                        ->markAsRequired(),
                                    TableColumn::make(__('admin.fields.specialist'))
                                        ->markAsRequired(),
                                    TableColumn::make(__('admin.fields.hair_length')),
                                    TableColumn::make(__('admin.fields.scheduled_start_time'))
                                        ->markAsRequired(),
                                    TableColumn::make(__('admin.fields.scheduled_end_time'))
                                        ->markAsRequired(),
                                    TableColumn::make(__('admin.fields.status'))
                                        ->markAsRequired(),
                                ])
                                ->schema([
                                    Select::make('service_id')
                                        ->label(__('admin.fields.service'))
                                        ->relationship('service', 'name')
                                        ->searchable()
                                        ->preload()
                                        ->required(),

                                    Select::make('specialist_id')
                                        ->label(__('admin.fields.specialist'))
                                        ->relationship('specialist', 'name')
                                        ->searchable()
                                        ->preload()
                                        ->required(),

                                    Select::make('hair_length_id')
                                        ->label(__('admin.fields.hair_length'))
                                        ->relationship('hairLength', 'name')
                                        ->searchable()
                                        ->preload()
                                        ->nullable(),

                                    TimePicker::make('scheduled_start_time')
                                        ->label(__('admin.fields.scheduled_start_time'))
                                        ->required(),

                                    TimePicker::make('scheduled_end_time')
                                        ->label(__('admin.fields.scheduled_end_time'))
                                        ->required(),

                                    Select::make('status')
                                        ->label(__('admin.fields.status'))
                                        ->options([
                                            'pending' => __('admin.statuses.pending'),
                                            'confirmed' => __('admin.statuses.confirmed'),
                                            'in_progress' => __('admin.statuses.in_progress'),
                                            'completed' => __('admin.statuses.completed'),
                                            'cancelled' => __('admin.statuses.cancelled'),
                                        ])
                                        ->default('confirmed')
                                        ->required(),
                                ])
                                ->columnSpanFull(),
                        ]),
                ])
                    ->skippable()
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function calculateDurationMinutes(array $data): int
    {
        $startTime = $data['scheduled_start_time'] ?? null;
        $endTime = $data['scheduled_end_time'] ?? null;

        if (filled($startTime) && filled($endTime)) {
            $minutes = (int) Carbon::parse((string) $startTime)->diffInMinutes(Carbon::parse((string) $endTime), false);

            if ($minutes > 0) {
                return $minutes;
            }
        }

        $serviceId = $data['service_id'] ?? null;

        if (filled($serviceId)) {
            return (int) (Service::query()->whereKey($serviceId)->value('duration_minutes') ?? 0);
        }

        return 0;
    }
}
