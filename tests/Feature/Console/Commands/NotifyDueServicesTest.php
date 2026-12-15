<?php

namespace Tests\Feature\Console\Commands;

use App\Enums\Role;
use App\Models\ScheduledService;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Notifications\VehicleServicesDue;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class NotifyDueServicesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-08 08:00:00');
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create(['name' => 'Ana Ruiz'])->assignRole(Role::Admin);
        $this->vehicle = Vehicle::factory()->create(['model' => 'Nissan NP300', 'plate_number' => 'ABC-123']);
    }

    public function test_emails_each_service_once_when_it_is_close_and_once_when_it_is_overdue(): void
    {
        Notification::fake();
        $service = $this->serviceDueOn('2026-12-18');

        $this->artisan('vehicles:notify-due-services')->assertSuccessful();
        $this->artisan('vehicles:notify-due-services')->assertSuccessful();
        Notification::assertSentToTimes($this->admin, VehicleServicesDue::class, 1);

        $this->travelTo('2026-12-19 08:00:00');
        $this->artisan('vehicles:notify-due-services')->assertSuccessful();
        $this->travelTo('2026-12-20 08:00:00');
        $this->artisan('vehicles:notify-due-services')->assertSuccessful();
        Notification::assertSentToTimes($this->admin, VehicleServicesDue::class, 2);

        VehicleMaintenance::factory()->for($this->vehicle)->hasAttached($service)->create(['performed_on' => '2026-12-20']);
        $this->travelTo('2027-06-10 08:00:00');
        $this->artisan('vehicles:notify-due-services')->assertSuccessful();
        Notification::assertSentToTimes($this->admin, VehicleServicesDue::class, 3);
    }

    public function test_only_writes_to_active_accounts_that_look_after_the_maintenances(): void
    {
        Notification::fake();
        $manager = User::factory()->create()->assignRole(Role::Manager);
        $coordinator = User::factory()->create()->assignRole(Role::Coordinator);
        $requester = User::factory()->create()->assignRole(Role::Requester);
        $invited = User::factory()->unverified()->create()->assignRole(Role::Admin);
        $deactivated = User::factory()->deactivated()->create()->assignRole(Role::Admin);
        $this->serviceDueOn('2026-12-18');

        $this->artisan('vehicles:notify-due-services')->assertSuccessful();

        Notification::assertSentTo([$this->admin, $manager, $coordinator], VehicleServicesDue::class);
        Notification::assertNotSentTo([$requester, $invited, $deactivated], VehicleServicesDue::class);
    }

    public function test_sends_nothing_when_no_active_vehicle_needs_a_service(): void
    {
        Notification::fake();
        $this->serviceDueOn('2027-03-01');
        ScheduledService::factory()
            ->for(Vehicle::factory()->create(['is_active' => false]))
            ->create(['baseline_on' => '2026-01-01']);

        $this->artisan('vehicles:notify-due-services')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_the_email_says_what_each_vehicle_needs_and_links_to_it(): void
    {
        Notification::fake();
        $this->serviceDueOn('2026-12-18');
        ScheduledService::factory()->for($this->vehicle)->create(['name' => 'Frenos', 'interval_km' => null, 'baseline_on' => '2026-06-07']);

        $this->artisan('vehicles:notify-due-services')->assertSuccessful();

        Notification::assertSentTo($this->admin, function (VehicleServicesDue $notification): bool {
            $mail = $notification->toMail($this->admin);
            $html = (string) $mail->render();
            $text = view('mail.vehicle-services-due-text', $mail->data())->render();

            $this->assertSame('Le toca servicio a Nissan NP300', $mail->subject);

            foreach ([$html, $text] as $content) {
                $this->assertStringContainsString('Hola, Ana Ruiz. Hay 1 servicio vencido y 1 por vencer.', $content);
                $this->assertStringContainsString('ABC-123', $content);
                $this->assertStringContainsString('Le toca el 18/12/2026 o a los ', $content);
                $this->assertStringContainsString('En 10,000 km o 10 días', $content);
                $this->assertStringContainsString('Le tocaba el 07/12/2026', $content);
                $this->assertStringContainsString('Vencido por 1 día', $content);
                $this->assertStringContainsString(route('vehicles.maintenances.index', $this->vehicle), $content);
            }

            return true;
        });
    }

    public function test_tries_again_on_the_next_run_when_the_email_could_not_be_sent(): void
    {
        $service = $this->serviceDueOn('2026-12-18');
        Mail::shouldReceive('mailer')->andThrow(new TransportException('Connection refused'));

        $this->artisan('vehicles:notify-due-services')->assertFailed();

        $this->assertNull($service->refresh()->last_notice);
    }

    /**
     * An oil change every 6 months or 10,000 km, due on the given date.
     */
    private function serviceDueOn(string $date): ScheduledService
    {
        return ScheduledService::factory()->for($this->vehicle)->create(['baseline_on' => today()->parse($date)->subMonths(6)]);
    }
}
