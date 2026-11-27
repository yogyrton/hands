<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CertificateStatus;
use App\Enums\CertificateType;
use App\Enums\PaymentType;
use App\Models\Certificate;
use App\Models\Master;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Visit;
use App\Support\MonthlyFinance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyFinanceTest extends TestCase
{
    use RefreshDatabase;

    private function master(string $name = 'Анна'): Master
    {
        return Master::create([
            'slug' => 'm-'.uniqid(), 'name' => $name, 'name_dative' => $name, 'role' => 'Массажист',
            'yclients_url' => 'https://e.com', 'bio1' => 'a', 'bio2' => 'b', 'salary_rate' => 35, 'is_active' => true,
        ]);
    }

    private function service(): Service
    {
        return Service::create(['slug' => 's-'.uniqid(), 'name' => 'Услуга', 'level' => 4, 'lead' => 'l']);
    }

    private function visit(Master $m, Service $s, float $price, Carbon $when): void
    {
        Visit::create([
            'master_id' => $m->id, 'service_id' => $s->id,
            'base_price' => $price, 'service_price' => $price, 'paid_amount' => $price,
            'payment_type' => PaymentType::Cash, 'performed_at' => $when,
        ]);
    }

    private function fixedExpenses(): void
    {
        foreach (['expense_rent' => 1000, 'expense_utilities' => 0, 'expense_accountant' => 0, 'other_expenses' => 600, 'owner_fszn' => 300] as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => (string) $v]);
        }
    }

    public function test_profit_is_revenue_minus_half_salary_minus_fixed(): void
    {
        $this->fixedExpenses(); // постоянные = 1000 + 0 + 0 + 600 + 300 = 1900
        $month = Carbon::create(2026, 9, 10, 12);
        $anna = $this->master();
        $service = $this->service();

        // Наработано 5000 (нал), выручка 5000; зарплата ≈ 2500; расходы 1900.
        $this->visit($anna, $service, 3000, $month);
        $this->visit($anna, $service, 2000, $month);

        $f = MonthlyFinance::for(2026, 9);

        $this->assertSame(5000.0, $f->revenue_visits);
        $this->assertSame(5000.0, $f->revenue);
        $this->assertSame(2500.0, $f->salary_total);       // 5000 / 2
        $this->assertSame(1900.0, $f->fixed_total);
        $this->assertSame(4400.0, $f->costs_total);         // 2500 + 1900
        $this->assertSame(600.0, $f->profit);               // 5000 − 4400

        $this->assertCount(1, $f->masters);
        $this->assertSame(5000.0, $f->masters[0]->earned);
        $this->assertSame(2500.0, $f->masters[0]->cost);
    }

    public function test_certificate_sales_are_included_in_revenue(): void
    {
        $this->fixedExpenses();
        Certificate::create([
            'number' => '900', 'type' => CertificateType::Money, 'status' => CertificateStatus::Active,
            'initial_amount' => 300, 'remaining_amount' => 300,
            'sold_at' => Carbon::create(2026, 9, 5), 'expires_at' => Carbon::create(2027, 9, 5),
        ]);

        $f = MonthlyFinance::for(2026, 9);

        // Продажи сертификатов входят в выручку (нет визитов → выручка = 300 серты).
        $this->assertSame(300.0, $f->revenue_certs);
        $this->assertSame(0.0, $f->revenue_visits);
        $this->assertSame(300.0, $f->revenue);
        $this->assertCount(1, $f->certs);
    }

    public function test_special_terms_lists_visits_where_register_got_less(): void
    {
        $this->fixedExpenses();
        $anna = $this->master('Анна');
        $service = $this->service();

        // Обычный визит: по кассе ровно итоговая — в список не попадает.
        $this->visit($anna, $service, 100, Carbon::create(2026, 9, 5, 12));

        // Бесплатно клиенту: стоимость 65, по кассе 0.
        Visit::create([
            'master_id' => $anna->id, 'service_id' => $service->id,
            'base_price' => 65, 'service_price' => 65, 'paid_amount' => 0,
            'payment_type' => PaymentType::Card, 'discount_reason' => 'Короткин Юрий',
            'performed_at' => Carbon::create(2026, 9, 11, 18),
        ]);

        $f = MonthlyFinance::for(2026, 9);

        $this->assertCount(1, $f->special_terms);
        $row = $f->special_terms->first();
        $this->assertSame('Анна', $row->master);
        $this->assertSame(65.0, $row->service_price);
        $this->assertSame(0.0, $row->paid_amount);
        $this->assertSame(65.0, $row->shortfall);
        $this->assertSame('Короткин Юрий', $row->reason);

        // Выручка идёт по кассе (100), наработка мастера — по стоимости (165).
        $this->assertSame(100.0, $f->revenue_visits);
        $this->assertSame(165.0, (float) $f->masters->first()->earned);
    }

    public function test_special_terms_ignores_certificate_surcharge_visits(): void
    {
        $this->fixedExpenses();
        $anna = $this->master();
        $service = $this->service();

        // Доплата по сертификату: paid_amount — это сама доплата, расхождение
        // с итоговой тут нормальное, в «особые условия» не идёт.
        Visit::create([
            'master_id' => $anna->id, 'service_id' => $service->id,
            'base_price' => 100, 'service_price' => 100, 'paid_amount' => 30,
            'payment_type' => PaymentType::CertificateSurcharge, 'surcharge_payment_type' => PaymentType::Cash,
            'performed_at' => Carbon::create(2026, 9, 7, 12),
        ]);

        $this->assertCount(0, MonthlyFinance::for(2026, 9)->special_terms);
    }

    public function test_other_month_is_empty(): void
    {
        $this->fixedExpenses();
        $anna = $this->master();
        $this->visit($anna, $this->service(), 1000, Carbon::create(2026, 9, 10, 12));

        $f = MonthlyFinance::for(2026, 8); // другой месяц — визитов нет

        $this->assertSame(0.0, $f->revenue);
        $this->assertSame(0.0, $f->salary_total);
        $this->assertCount(0, $f->masters);
        // Прибыль отрицательная: 0 − 0 − 1900 постоянных.
        $this->assertSame(-1900.0, $f->profit);
    }

    public function test_half_certificates_variant_takes_half_of_sales_and_pays_cert_visits_from_other_half(): void
    {
        $this->fixedExpenses(); // постоянные 1900
        $when = Carbon::create(2026, 9, 10, 12);
        $anna = $this->master();
        $service = $this->service();

        // Продали сертификат за 300 → в прибыль 150.
        $cert = Certificate::create([
            'number' => '901', 'type' => CertificateType::Money, 'status' => CertificateStatus::Active,
            'initial_amount' => 300, 'remaining_amount' => 200,
            'sold_at' => Carbon::create(2026, 9, 5), 'expires_at' => Carbon::create(2027, 9, 5),
        ]);

        // Визит за деньги 1000 → зарплата 500, из прибыли.
        $this->visit($anna, $service, 1000, $when);
        // Визит по нашему сертификату на 100 → зарплата 50, из второй половины серта.
        Visit::create([
            'master_id' => $anna->id, 'service_id' => $service->id, 'certificate_id' => $cert->id,
            'base_price' => 100, 'service_price' => 100, 'paid_amount' => 0,
            'payment_type' => PaymentType::Certificate, 'performed_at' => $when,
        ]);
        // Визит по старому сертификату из Excel на 80 → зарплата 40, из прибыли.
        Visit::create([
            'master_id' => $anna->id, 'service_id' => $service->id, 'external_certificate_number' => 'X-1',
            'base_price' => 80, 'service_price' => 80, 'paid_amount' => 0,
            'payment_type' => PaymentType::CertificateExternal, 'performed_at' => $when,
        ]);

        $f = MonthlyFinance::for(2026, 9);

        // Основной расчёт не меняется: 1000 + 300 − 590 − 1900.
        $this->assertSame(590.0, $f->salary_total);
        $this->assertSame(-1190.0, $f->profit);

        $h = $f->half;
        $this->assertSame(150.0, $h->certs);
        $this->assertSame(50.0, $h->cert_salary);
        $this->assertSame(1150.0, $h->revenue);
        $this->assertSame(540.0, $h->salary);
        $this->assertSame(2440.0, $h->costs);
        $this->assertSame(-1290.0, $h->profit);
    }

    public function test_total_since_sums_months_up_to_current(): void
    {
        $this->fixedExpenses(); // постоянные 1900 в месяц
        Carbon::setTestNow('2026-10-15');
        $anna = $this->master();
        $service = $this->service();

        $this->visit($anna, $service, 1000, Carbon::create(2026, 7, 10, 12)); // июль — не в счёт
        $this->visit($anna, $service, 1000, Carbon::create(2026, 8, 10, 12));
        $this->visit($anna, $service, 2000, Carbon::create(2026, 10, 10, 12));

        $t = MonthlyFinance::totalSince(2026, 8);

        // Август, сентябрь, октябрь: касса 3000, зарплата 1500, постоянные 3 × 1900.
        $this->assertSame(3, $t->months);
        $this->assertSame(3000.0, $t->revenue_visits);
        $this->assertSame(1500.0, $t->half->salary);
        $this->assertSame(5700.0, $t->fixed_total);
        $this->assertSame(-4200.0, $t->half->profit);

        Carbon::setTestNow();
    }
}
