<?php

namespace Database\Seeders;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStage;
use App\Enums\RequisitionStatus;
use App\Models\BankAccount;
use App\Models\BusinessUnit;
use App\Models\Department;
use App\Models\ExpenseRate;
use App\Models\ExpenseType;
use App\Models\Project;
use App\Models\Requisition;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Requisitions\CalculateRequisitionItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Realistic but made-up data to try the system locally. DatabaseSeeder only runs it in the local environment,
 * after the catalog seeders. All the people sign in with the password "password".
 */
class LocalDemoSeeder extends Seeder
{
    /**
     * Clients the trips go to, by the code that goes in the folio: 001_SALT_AUTOPARTES.
     *
     * @var array<string, string>
     */
    private const PROJECTS = [
        'AUTOPARTES' => 'Autopartes Ramos Arizpe',
        'ACEROS' => 'Aceros de Coahuila',
        'ENVASES' => 'Envases del Norte',
    ];

    /** Price per liter of regular gasoline used in the demo trips. */
    private const FUEL_PRICE_PER_LITER = '24.50';

    /** Authorized amount per meal, as in the company's Excel files. */
    private const MEAL_PRICE = '170.00';

    public function __construct(private CalculateRequisitionItem $calculateRequisitionItem) {}

    /**
     * Create or refresh the demo data. Safe to run more than once: the requisitions are only created the first time.
     */
    public function run(): void
    {
        $this->person('admin@requisiciones.test', 'Sofía Garza Villarreal', 'admin', 'HSBC', '021180003456789017');
        $manager = $this->person('gerente@requisiciones.test', 'Ricardo Méndez Garza', 'manager', 'BBVA', '012180001234567899');
        $coordinator = $this->person('coordinador@requisiciones.test', 'Laura Castillo Rivas', 'coordinator', 'Santander', '014180004567890128');
        $requester = $this->person('solicitante@requisiciones.test', 'Daniel Herrera Ortiz', 'requester', 'Banorte', '072180009876543213');

        Department::query()->firstOrCreate(['name' => 'Servicio técnico']);

        foreach (self::PROJECTS as $code => $name) {
            Project::query()->firstOrCreate(['code' => $code], ['name' => $name]);
        }

        $this->rates();

        if (! $requester->requisitions()->withTrashed()->exists()) {
            $this->requisitions($requester, $coordinator, $manager);
        }
    }

    /**
     * Rates in force since the start of the year, offered as shortcuts when adding an item.
     * The meal, breakfast and pantry rates are the ones administration confirmed.
     */
    private function rates(): void
    {
        $rates = [
            ['fuel', 'Gasolina regular', self::FUEL_PRICE_PER_LITER],
            ['meals', 'Comida o cena', self::MEAL_PRICE],
            ['breakfast', 'Desayuno', '80.00'],
            ['pantry', 'Despensa por persona', '47.16'],
            ['lodging', 'Hotel estándar', '950.00'],
        ];

        foreach ($rates as [$expenseTypeCode, $name, $amount]) {
            ExpenseRate::query()->firstOrCreate(
                ['expense_type_id' => ExpenseType::query()->where('code', $expenseTypeCode)->firstOrFail()->id, 'name' => $name],
                ['amount' => $amount, 'valid_from' => CarbonImmutable::today()->startOfYear(), 'valid_until' => null],
            );
        }
    }

    /**
     * A verified person with one role and an active bank account for the deposit.
     * The CLABEs are made up, with a valid check digit.
     */
    private function person(string $email, string $name, string $role, string $bankName, string $clabe): User
    {
        $person = User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'email_verified_at' => now()],
        );
        $person->syncRoles([$role]);

        BankAccount::query()->updateOrCreate(['user_id' => $person->id], [
            'bank_name' => $bankName,
            'account_holder' => $name,
            'account_type' => 'clabe',
            'account_number' => $clabe,
            'is_active' => true,
        ]);

        return $person;
    }

    /**
     * Daniel's trips from Saltillo, one in each stage the system already handles, dated around today.
     */
    private function requisitions(User $requester, User $coordinator, User $manager): void
    {
        $today = CarbonImmutable::today();
        $versa = Vehicle::query()->where('model', 'Nissan Versa')->firstOrFail();
        $vigus = Vehicle::query()->where('model', 'JMC Vigus')->firstOrFail();

        $rearming = $this->requisition($requester, 'AUTOPARTES', RequisitionStatus::Approved, $today->subDays(15), $today->subDays(12), $today->subDays(12),
            'Mantenimiento preventivo a los compresores de la línea de pintura.');
        $this->addFuel($rearming, $versa, 'Ramos Arizpe, Coah.', 26, 2);
        $this->addMeals($rearming, people: 2, days: 1, mealsPerDay: 1);
        $this->addFixed($rearming, 'materials', 'Consumibles para el mantenimiento: lijas, solventes y cinta', '650.00', 1);
        $this->decide($rearming, $coordinator, ApprovalStage::Coordinator, ApprovalDecision::Approved, $today->subDays(15)->setTime(11, 0));
        $this->decide($rearming, $manager, ApprovalStage::Manager, ApprovalDecision::Approved, $today->subDays(14)->setTime(10, 15));

        $monterrey = $this->requisition($requester, 'ENVASES', RequisitionStatus::Rejected, $today->subDays(8), $today->subDays(5), $today->subDays(4),
            'Diagnóstico de falla en la llenadora de la línea 2.');
        $this->addFuel($monterrey, $versa, 'Monterrey, N.L.', 86, 2);
        $this->addFixed($monterrey, 'tolls', 'Caseta Saltillo – Monterrey', '168.00', 2);
        $this->addMeals($monterrey, people: 2, days: 2, mealsPerDay: 2);
        $this->addLodging($monterrey, 'Hotel en Monterrey, una habitación doble', '1050.00', 1);
        $this->decide($monterrey, $coordinator, ApprovalStage::Coordinator, ApprovalDecision::Rejected, $today->subDays(7)->setTime(16, 40),
            'El cliente movió la visita; se atiende en la del próximo mes.');

        $monclova = $this->requisition($requester, 'ACEROS', RequisitionStatus::Submitted, $today->subDay(), $today->addDays(6), $today->addDays(8),
            'Instalación y arranque del nuevo equipo de enfriamiento en planta.');
        $this->addFuel($monclova, $vigus, 'Monclova, Coah.', 200, 2);
        $this->addFixed($monclova, 'tolls', 'Casetas Saltillo – Monclova', '245.00', 2);
        $this->addMeals($monclova, people: 2, days: 3, mealsPerDay: 2);
        $this->addLodging($monclova, 'Hotel en Monclova, una habitación doble', '950.00', 2);
        $this->addFixed($monclova, 'materials', 'Refacciones y consumibles para el arranque', '1200.00', 1);

        $nextVisit = $this->requisition($requester, 'ENVASES', RequisitionStatus::Draft, $today, $today->addDays(13), $today->addDays(14),
            'Visita reprogramada: diagnóstico de la llenadora de la línea 2.');
        $this->addFuel($nextVisit, $versa, 'Monterrey, N.L.', 86, 2);
        $this->addMeals($nextVisit, people: 2, days: 2, mealsPerDay: 2);
    }

    /**
     * A requisition with the next folio. Sent ones also record when the terms were accepted.
     */
    private function requisition(User $requester, string $projectCode, RequisitionStatus $status, CarbonImmutable $requestedOn, CarbonImmutable $startsOn, CarbonImmutable $endsOn, string $serviceDescription): Requisition
    {
        $submittedAt = $status === RequisitionStatus::Draft ? null : $requestedOn->setTime(9, 30);

        $requisition = new Requisition([
            'sequence' => (int) Requisition::withTrashed()->max('sequence') + 1,
            'requester_id' => $requester->id,
            'bank_account_id' => $requester->bankAccounts()->firstOrFail()->id,
            'department_id' => Department::query()->where('name', 'Servicio técnico')->firstOrFail()->id,
            'business_unit_id' => BusinessUnit::query()->where('code', 'SALT')->firstOrFail()->id,
            'project_id' => Project::query()->where('code', $projectCode)->firstOrFail()->id,
            'service_description' => $serviceDescription,
            'requested_on' => $requestedOn,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'status' => $status,
            'approved_amount' => 0,
            'submitted_at' => $submittedAt,
            'terms_accepted_at' => $submittedAt,
        ]);
        $requisition->number = $requisition->folio();
        $requisition->save();

        return $requisition;
    }

    /**
     * Fuel for the round trip from Saltillo, with the vehicle's tank and mileage copied into the item.
     */
    private function addFuel(Requisition $requisition, Vehicle $vehicle, string $destination, int $distanceKm, int $trips): void
    {
        $this->addItem($requisition, 'fuel', [
            'distance_km' => $distanceKm,
            'km_per_liter' => $vehicle->km_per_liter,
            'fuel_price_per_liter' => self::FUEL_PRICE_PER_LITER,
            'quantity' => $trips,
        ], [
            'vehicle_id' => $vehicle->id,
            'tank_capacity_liters' => $vehicle->tank_capacity_liters,
            'origin' => 'Saltillo, Coah.',
            'destination' => $destination,
            'description' => "Traslado en {$vehicle->model}, ida y vuelta",
        ]);
    }

    private function addMeals(Requisition $requisition, int $people, int $days, int $mealsPerDay): void
    {
        $this->addItem($requisition, 'meals', [
            'people_count' => $people,
            'days' => $days,
            'meals_per_day' => $mealsPerDay,
            'unit_price' => self::MEAL_PRICE,
        ], [
            'description' => 'Comida y cena',
        ]);
    }

    /**
     * @param  numeric-string  $pricePerNight
     */
    private function addLodging(Requisition $requisition, string $description, string $pricePerNight, int $nights): void
    {
        $this->addItem($requisition, 'lodging', ['unit_price' => $pricePerNight, 'quantity' => $nights], ['description' => $description]);
    }

    /**
     * @param  numeric-string  $unitPrice
     */
    private function addFixed(Requisition $requisition, string $expenseTypeCode, string $description, string $unitPrice, int $quantity): void
    {
        $this->addItem($requisition, $expenseTypeCode, ['unit_price' => $unitPrice, 'quantity' => $quantity], ['description' => $description]);
    }

    /**
     * Add an item with its amount calculated the same way the application does, and keep the requisition total in step.
     *
     * @param  array{unit_price?: numeric-string|int|null, quantity?: numeric-string|int|null, distance_km?: numeric-string|int|null, km_per_liter?: numeric-string|int|null, fuel_price_per_liter?: numeric-string|int|null, people_count?: int|null, days?: int|null, meals_per_day?: int|null}  $inputs
     * @param  array<string, mixed>  $details
     */
    private function addItem(Requisition $requisition, string $expenseTypeCode, array $inputs, array $details): void
    {
        $expenseType = ExpenseType::query()->where('code', $expenseTypeCode)->firstOrFail();

        $requisition->items()->create([
            ...$details,
            ...$inputs,
            ...$this->calculateRequisitionItem->handle($expenseType->calculation_method, $inputs),
            'expense_type_id' => $expenseType->id,
            'unit' => $expenseType->default_unit,
        ]);

        $requisition->refreshTotal();
    }

    /**
     * Record the decision of the coordinator or the manager (docs/reglas-de-negocio.md#autorizaciones-approvals).
     */
    private function decide(Requisition $requisition, User $approver, ApprovalStage $stage, ApprovalDecision $decision, CarbonImmutable $decidedAt, ?string $comments = null): void
    {
        $requisition->approvals()->create([
            'approver_id' => $approver->id,
            'stage' => $stage,
            'decision' => $decision,
            'comments' => $comments,
            'decided_at' => $decidedAt,
        ]);
    }
}
