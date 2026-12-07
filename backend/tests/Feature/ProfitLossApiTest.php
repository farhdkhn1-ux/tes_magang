<?php

namespace Tests\Feature;

use App\Models\Coa;
use App\Models\CoaCategory;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfitLossApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_return_401_json(): void
    {
        $this->get('/api/coa-categories')
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_user_can_register_and_access_protected_routes(): void
    {
        $res = $this->postJson('/api/register', [
            'name' => 'Farhad Uji',
            'email' => 'farhad.uji@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertCreated()
            ->assertJsonStructure(['message', 'data' => ['token', 'token_type', 'user' => ['id', 'name', 'email']]]);

        $token = $res->json('data.token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'farhad.uji@example.com');

        $this->postJson('/api/register', [
            'name' => 'Duplikat',
            'email' => 'farhad.uji@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_login_check_me_and_logout(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonStructure(['message', 'data' => ['token', 'token_type', 'user' => ['id', 'name', 'email']]]);

        $token = $loginResponse->json('data.token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin@example.com');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_coa_category_crud_and_delete_protection(): void
    {
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::first());

        $salary = CoaCategory::where('name', 'Salary')->firstOrFail();

        $this->deleteJson("/api/coa-categories/{$salary->id}")
            ->assertStatus(422);

        $created = $this->postJson('/api/coa-categories', [
            'name' => 'Bonus',
            'type' => 'income',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Bonus');

        $id = $created->json('data.id');

        $this->putJson("/api/coa-categories/{$id}", [
            'name' => 'Bonus Tahunan',
            'type' => 'income',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Bonus Tahunan');

        $this->deleteJson("/api/coa-categories/{$id}")
            ->assertOk();
    }

    public function test_coa_crud_unique_code_and_delete_protection(): void
    {
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::first());

        $salary = CoaCategory::where('name', 'Salary')->firstOrFail();
        $usedCoa = Coa::where('code', '401')->firstOrFail();

        $this->postJson('/api/coas', [
            'code' => '401',
            'name' => 'Duplicate Code',
            'coa_category_id' => $salary->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        $this->deleteJson("/api/coas/{$usedCoa->id}")
            ->assertStatus(422);

        $created = $this->postJson('/api/coas', [
            'code' => '409',
            'name' => 'Dividen',
            'coa_category_id' => $salary->id,
        ])->assertCreated();

        $id = $created->json('data.id');

        $this->putJson("/api/coas/{$id}", [
            'code' => '409',
            'name' => 'Dividen Saham',
            'coa_category_id' => $salary->id,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Dividen Saham');

        $this->deleteJson("/api/coas/{$id}")
            ->assertOk();
    }

    public function test_transaction_validation_enforces_exclusive_debit_or_credit(): void
    {
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::first());

        $coa = Coa::where('code', '602')->firstOrFail();

        $this->postJson('/api/transactions', [
            'transaction_date' => '2022-04-01',
            'coa_id' => $coa->id,
            'description' => 'Invalid both filled',
            'debit' => 100000,
            'credit' => 50000,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['debit', 'credit']);

        $this->postJson('/api/transactions', [
            'transaction_date' => '2022-04-01',
            'coa_id' => $coa->id,
            'description' => 'Invalid both zero',
            'debit' => 0,
            'credit' => 0,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['debit']);

        $created = $this->postJson('/api/transactions', [
            'transaction_date' => '2022-04-01',
            'coa_id' => $coa->id,
            'description' => 'Bensin April',
            'debit' => 125000,
            'credit' => 0,
        ])->assertCreated()
            ->assertJsonPath('data.debit', 125000);

        $id = $created->json('data.id');

        $this->getJson('/api/transactions?start_date=2022-04-01&end_date=2022-04-30')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/transactions/{$id}")
            ->assertOk();

        $this->assertDatabaseMissing('transactions', ['id' => $id]);
    }

    public function test_profit_loss_report_matches_seeded_monthly_figures(): void
    {
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::first());

        $response = $this->getJson('/api/reports/profit-loss?start=2022-01&end=2022-03')
            ->assertOk();

        $data = $response->json('data');

        $this->assertSame(['2022-01', '2022-02', '2022-03'], $data['months']);

        $incomeByName = collect($data['income']['categories'])->keyBy('name');
        $expenseByName = collect($data['expense']['categories'])->keyBy('name');

        $this->assertEquals([
            '2022-01' => 12000000,
            '2022-02' => 12000000,
            '2022-03' => 12000000,
        ], $incomeByName['Salary']['amounts']);

        $this->assertEquals([
            '2022-01' => 5500000,
            '2022-02' => 6000000,
            '2022-03' => 3500000,
        ], $incomeByName['Other Income']['amounts']);

        $this->assertEquals([
            '2022-01' => 500000,
            '2022-02' => 3500000,
            '2022-03' => 4500000,
        ], $expenseByName['Family Expense']['amounts']);

        $this->assertEquals([
            '2022-01' => 200000,
            '2022-02' => 250000,
            '2022-03' => 225000,
        ], $expenseByName['Transport Expense']['amounts']);

        $this->assertEquals([
            '2022-01' => 150000,
            '2022-02' => 300000,
            '2022-03' => 175000,
        ], $expenseByName['Meal Expense']['amounts']);

        $this->assertEquals([
            '2022-01' => 17500000,
            '2022-02' => 18000000,
            '2022-03' => 15500000,
        ], $data['income']['totals']);

        $this->assertEquals([
            '2022-01' => 850000,
            '2022-02' => 4050000,
            '2022-03' => 4900000,
        ], $data['expense']['totals']);

        $this->assertEquals([
            '2022-01' => 16650000,
            '2022-02' => 13950000,
            '2022-03' => 10600000,
        ], $data['net_income']['amounts']);
    }

    public function test_profit_loss_excel_export_downloads_valid_xlsx(): void
    {
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::first());

        $response = $this->get('/api/reports/profit-loss/export?start=2022-01&end=2022-03');

        $response->assertOk();
        $this->assertStringContainsString(
            'profit-loss-2022-01-to-2022-03.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        $binary = file_get_contents($response->getFile()->getPathname());
        $this->assertStringStartsWith('PK', $binary);
    }

    public function test_newly_registered_user_starts_with_zero_data_and_is_isolated(): void
    {
        $this->seed(DatabaseSeeder::class);
        $adminCategory = CoaCategory::firstOrFail();
        $adminCoa = Coa::firstOrFail();
        $adminTx = Transaction::firstOrFail();

        $reg = $this->postJson('/api/register', [
            'name' => 'Akun Baru',
            'email' => 'akunbaru@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertCreated();

        $token = $reg->json('data.token');

        $this->withToken($token)->getJson('/api/coa-categories')->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($token)->getJson('/api/coas')->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($token)->getJson('/api/transactions')->assertOk()->assertJsonCount(0, 'data');

        $report = $this->withToken($token)
            ->getJson('/api/reports/profit-loss?start=2022-01&end=2022-03')
            ->assertOk()
            ->json('data');

        $this->assertEquals(0, $report['income']['grand_total']);
        $this->assertEquals(0, $report['expense']['grand_total']);
        $this->assertEquals(0, $report['net_income']['grand_total']);

        // Cannot access or mutate another user's records.
        $this->withToken($token)->getJson("/api/coa-categories/{$adminCategory->id}")->assertNotFound();
        $this->withToken($token)->getJson("/api/coas/{$adminCoa->id}")->assertNotFound();
        $this->withToken($token)->getJson("/api/transactions/{$adminTx->id}")->assertNotFound();

        // New user can reuse the same category name and COA code independently.
        $ownCat = $this->withToken($token)->postJson('/api/coa-categories', [
            'name' => 'Salary',
            'type' => 'income',
        ])->assertCreated();

        $this->withToken($token)->postJson('/api/coas', [
            'code' => '401',
            'name' => 'Gaji Pribadi',
            'coa_category_id' => $ownCat->json('data.id'),
        ])->assertCreated();
    }
}
