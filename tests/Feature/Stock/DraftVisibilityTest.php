<?php

namespace Tests\Feature\Stock;

/** Audit Claude 30-11: akun draf (impor/duplikat) & karantina tidak boleh dibuka atau dibeli publik. */
class DraftVisibilityTest extends StockTestCase
{
    public function test_hidden_or_quarantined_accounts_are_not_public_or_purchasable(): void
    {
        $buyer = \App\Models\User::factory()->create();
        $buyer->assignRole(\Spatie\Permission\Models\Role::findOrCreate('Customer'));

        foreach ([['is_active' => false], ['quarantined_at' => now()]] as $state) {
            $account = $this->account(['status' => 'ready', 'judul' => 'Akun Rahasia Draf'] + $state);

            $this->get(route('account.detail', $account->id))->assertNotFound();
            $this->get('/cari?q=Rahasia')->assertDontSeeText('Akun Rahasia Draf');
            $this->actingAs($buyer)->get(route('payment.checkout', $account->id))->assertNotFound();
            $this->assertFalse($account->fresh()->isPurchasable());
            $account->forceDelete();
        }

        $visible = $this->account(['status' => 'ready', 'is_active' => true]);
        $this->get(route('account.detail', $visible->id))->assertOk();
    }
}
