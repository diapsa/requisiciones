<?php

namespace App\Providers;

use App\Enums\RequisitionStatus;
use App\Models\EquipmentLoan;
use App\Models\ExpenseReport;
use App\Models\Payment;
use App\Models\Requisition;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMorphMap();
        $this->configureAuthentication();
        $this->configureAuthorization();
    }

    /**
     * Store short aliases instead of class names in polymorphic columns
     * (`approvals.approvable_type`, `model_has_roles.model_type`).
     */
    protected function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            'user' => User::class,
            'requisition' => Requisition::class,
            'expense_report' => ExpenseReport::class,
            'payment' => Payment::class,
        ]);
    }

    /**
     * Register the user provider of `config/auth.php`, which ignores deactivated users. Signing in, open sessions,
     * the "remember me" cookie and the password reset links all go through it, so none of them works for those users.
     */
    protected function configureAuthentication(): void
    {
        Auth::provider('enabled-users', function (Application $app, array $config): EloquentUserProvider {
            return (new EloquentUserProvider($app->make('hash'), $config['model']))
                ->withQuery(fn (Builder $query) => $query->whereNull('deactivated_at'));
        });
    }

    /**
     * Grant administrator access while preserving approval and closure rules. Not even the administrator changes a
     * requisition that is no longer a draft, cancels one that no longer accepts it, registers someone else's deposit or
     * refund, or opens their expense report.
     */
    protected function configureAuthorization(): void
    {
        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            $subject = $arguments[0] ?? null;

            if (
                $subject instanceof ExpenseReport
                && in_array($ability, ['update', 'delete', 'decide'], true)
            ) {
                return null;
            }

            if ($subject instanceof EquipmentLoan) {
                return null;
            }

            if (
                $subject instanceof Requisition
                && (in_array($ability, ['closeSettlement', 'registerRefund', 'registerDeposit', 'createExpenseReport'], true)
                    || ($subject->status !== RequisitionStatus::Draft && in_array($ability, ['update', 'delete'], true))
                    || ($ability === 'cancel' && ! $subject->acceptsCancellation()))
            ) {
                return null;
            }

            return $user->hasRole('admin') ? true : null;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
