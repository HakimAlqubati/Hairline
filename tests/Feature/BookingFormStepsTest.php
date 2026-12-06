<?php

declare(strict_types=1);

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Pages\CreateBooking;
use App\Filament\Resources\Bookings\Pages\EditBooking;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\User;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

test('booking form uses two skippable steps with translated labels and no relation managers', function (): void {
    $user = User::factory()->create();

    expect(BookingResource::getRelations())->toBe([]);

    expect(__('admin.fields.overall_start_time', [], 'ar'))->toBe('وقت البدء')
        ->and(__('admin.fields.overall_end_time', [], 'ar'))->toBe('وقت الانتهاء')
        ->and(__('admin.fields.overall_start_time', [], 'en'))->toBe('Start Time')
        ->and(__('admin.fields.overall_end_time', [], 'en'))->toBe('End Time');

    $response = $this->actingAs($user)->get('/admin/bookings/create');

    $response->assertSuccessful()
        ->assertSee(__('admin.steps.booking_details'))
        ->assertSee(__('admin.steps.booking_items'))
        ->assertSee(__('admin.fields.overall_start_time'))
        ->assertSee(__('admin.fields.overall_end_time'))
        ->assertDontSee('وقت البدء العام')
        ->assertDontSee('وقت الانتهاء العام')
        ->assertDontSee(__('admin.sections.status_and_notes'))
        ->assertDontSee(__('admin.fields.customer_notes'))
        ->assertDontSee('(English)')
        ->assertDontSee('(العربية)');

    Livewire::actingAs($user)
        ->test(CreateBooking::class)
        ->assertWizardStepExists(1)
        ->assertWizardStepExists(2)
        ->assertWizardCurrentStep(1)
        ->assertFormFieldIsHidden('customer_notes')
        ->assertFormFieldExists('admin_notes.en', fn ($field): bool => $field instanceof Hidden)
        ->assertFormFieldExists('items', fn ($field): bool => $field instanceof Repeater && $field->isTable() && count($field->getTableColumns() ?? []) === 6)
        ->assertFormFieldDoesNotExist('items.duration_minutes')
        ->goToNextWizardStep()
        ->assertHasNoFormErrors()
        ->assertWizardCurrentStep(2)
        ->goToPreviousWizardStep()
        ->assertWizardCurrentStep(1)
        ->goToWizardStep(2)
        ->assertWizardCurrentStep(2);
});

test('booking create page saves booking details and service items from step two repeater', function (): void {
    $user = User::factory()->create();
    $customer = Customer::factory()->create();
    $service = Service::query()->firstOrFail();
    $specialist = Specialist::query()->firstOrFail();

    $undoRepeaterFake = Repeater::fake();

    try {
        Livewire::actingAs($user)
            ->test(CreateBooking::class)
            ->fillForm([
                'booking_number' => 'HL-STEPS-CREATE-01',
                'customer_id' => $customer->id,
                'guests_count' => 2,
                'booking_date' => now()->addDay()->toDateString(),
                'overall_start_time' => '14:00:00',
                'overall_end_time' => '16:00:00',
                'status' => 'confirmed',
                'admin_notes' => [
                    'ar' => 'ملاحظة إدارية للحجز الجديد',
                ],
                'items' => [
                    [
                        'service_id' => $service->id,
                        'specialist_id' => $specialist->id,
                        'hair_length_id' => null,
                        'scheduled_start_time' => '14:00:00',
                        'scheduled_end_time' => '15:30:00',
                        'status' => 'confirmed',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    } finally {
        $undoRepeaterFake();
    }

    $booking = Booking::query()
        ->with('items')
        ->where('booking_number', 'HL-STEPS-CREATE-01')
        ->firstOrFail();

    expect($booking->guests_count)->toBe(2)
        ->and($booking->getTranslation('admin_notes', 'ar'))->toBe('ملاحظة إدارية للحجز الجديد')
        ->and($booking->items)->toHaveCount(1)
        ->and($booking->items->first()->service_id)->toBe($service->id)
        ->and($booking->items->first()->specialist_id)->toBe($specialist->id)
        ->and($booking->items->first()->duration_minutes)->toBe(90);
});

test('booking edit page preserves hidden english admin notes and updates service items in step two', function (): void {
    $user = User::factory()->create();
    $customer = Customer::factory()->create();
    $service = Service::query()->firstOrFail();
    $specialist = Specialist::query()->firstOrFail();

    $booking = Booking::create([
        'booking_number' => 'HL-STEPS-EDIT-01',
        'customer_id' => $customer->id,
        'booking_type' => 'salon',
        'guests_count' => 1,
        'booking_date' => now()->addDay()->toDateString(),
        'overall_start_time' => '10:00:00',
        'overall_end_time' => '12:00:00',
        'status' => 'pending',
        'subtotal_amount' => 150,
        'total_amount' => 150,
        'customer_notes' => 'ملاحظة خاصة من العميلة',
        'admin_notes' => [
            'ar' => 'ملاحظة قديمة',
            'en' => 'Existing English note',
        ],
    ]);

    $item = BookingItem::create([
        'booking_id' => $booking->id,
        'service_id' => $service->id,
        'specialist_id' => $specialist->id,
        'hair_length_id' => null,
        'unit_price' => 150.00,
        'duration_minutes' => 60,
        'scheduled_start_time' => '10:00:00',
        'scheduled_end_time' => '11:00:00',
        'status' => 'pending',
    ]);

    $viewResponse = $this->actingAs($user)->get("/admin/bookings/{$booking->id}");
    $viewResponse->assertSuccessful()
        ->assertSee(__('admin.steps.booking_details'))
        ->assertSee(__('admin.steps.booking_items'))
        ->assertSee('fi-fo-table-repeater', false)
        ->assertDontSee(__('admin.fields.customer_notes'))
        ->assertDontSee(__('admin.fields.duration_minutes'));

    Livewire::actingAs($user)
        ->test(ViewBooking::class, ['record' => $booking->id])
        ->assertWizardStepExists(1)
        ->assertWizardStepExists(2)
        ->assertFormFieldIsHidden('customer_notes');

    Livewire::actingAs($user)
        ->test(EditBooking::class, ['record' => $booking->id])
        ->assertWizardStepExists(1)
        ->assertWizardStepExists(2)
        ->fillForm([
            'status' => 'confirmed',
            'admin_notes.ar' => 'ملاحظة محدثة',
            "items.record-{$item->id}.scheduled_end_time" => '11:15:00',
            "items.record-{$item->id}.status" => 'confirmed',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $booking->refresh();
    $item->refresh();

    expect($booking->status)->toBe('confirmed')
        ->and($booking->customer_notes)->toBe('ملاحظة خاصة من العميلة')
        ->and($booking->getTranslation('admin_notes', 'ar'))->toBe('ملاحظة محدثة')
        ->and($booking->getTranslation('admin_notes', 'en'))->toBe('Existing English note')
        ->and($item->duration_minutes)->toBe(75)
        ->and($item->status)->toBe('confirmed')
        ->and($item->unit_price)->toBe(150.0);
});
