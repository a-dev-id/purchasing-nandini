<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Item;
use App\Models\ItemVendor;
use App\Models\PrMessage;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_part_two_migrations_run_with_the_exact_domain_tables_and_columns(): void
    {
        $expectedColumns = [
            'departments' => ['id', 'name', 'created_at', 'updated_at'],
            'purchase_requests' => ['id', 'department_id', 'requester_id', 'title', 'date_needed', 'priority', 'remarks', 'status', 'created_at', 'updated_at'],
            'items' => ['id', 'purchase_request_id', 'name', 'file', 'specification', 'qty', 'unit', 'status', 'created_at', 'updated_at'],
            'vendors' => ['id', 'name', 'bank_account', 'created_at', 'updated_at'],
            'item_vendors' => ['id', 'item_id', 'vendor_id', 'file', 'price', 'last_purchase', 'stock', 'payment_method', 'status', 'created_at', 'updated_at'],
            'pr_messages' => ['id', 'purchase_request_id', 'user_id', 'message', 'created_at'],
        ];

        foreach ($expectedColumns as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table));
            $this->assertEqualsCanonicalizing($columns, Schema::getColumnListing($table));
        }

        $this->assertTrue(Schema::hasColumns('users', ['department_id', 'role']));
        $this->assertFalse(Schema::hasColumn('pr_messages', 'updated_at'));
    }

    public function test_a_department_can_have_multiple_users(): void
    {
        $department = Department::factory()->create();
        $users = User::factory()->count(2)->create(['department_id' => $department->id]);

        $this->assertCount(2, $department->users);
        $this->assertTrue($department->users->contains($users[0]));
        $this->assertTrue($department->users->contains($users[1]));
    }

    public function test_a_user_belongs_to_a_department(): void
    {
        $department = Department::factory()->create();
        $user = User::factory()->create(['department_id' => $department->id]);

        $this->assertTrue($user->department->is($department));
        $this->assertSame('requester', $user->role);
    }

    public function test_a_requester_can_create_multiple_purchase_requests(): void
    {
        $department = Department::factory()->create();
        $requester = User::factory()->create(['department_id' => $department->id]);

        PurchaseRequest::factory()->count(2)->create([
            'department_id' => $department->id,
            'requester_id' => $requester->id,
        ]);

        $this->assertCount(2, $requester->purchaseRequests);
    }

    public function test_a_purchase_request_belongs_to_the_correct_requester_and_department(): void
    {
        $department = Department::factory()->create();
        $requester = User::factory()->create(['department_id' => $department->id]);
        $purchaseRequest = PurchaseRequest::factory()->create([
            'department_id' => $department->id,
            'requester_id' => $requester->id,
        ]);

        $this->assertTrue($purchaseRequest->department->is($department));
        $this->assertTrue($purchaseRequest->requester->is($requester));
        $this->assertTrue($department->purchaseRequests->contains($purchaseRequest));
        $this->assertSame('draft', $purchaseRequest->status);
        $this->assertNotNull($purchaseRequest->date_needed);
    }

    public function test_a_purchase_request_can_contain_multiple_items(): void
    {
        $purchaseRequest = PurchaseRequest::factory()->create();
        $items = Item::factory()->count(3)->create(['purchase_request_id' => $purchaseRequest->id]);

        $this->assertCount(3, $purchaseRequest->items);
        $this->assertTrue($items->every(fn (Item $item) => $item->purchaseRequest->is($purchaseRequest)));
    }

    public function test_an_item_can_have_quotations_from_three_different_vendors(): void
    {
        $item = Item::factory()->create();
        $vendors = Vendor::factory()->count(3)->create();

        foreach ($vendors as $vendor) {
            ItemVendor::factory()->create([
                'item_id' => $item->id,
                'vendor_id' => $vendor->id,
            ]);
        }

        $this->assertCount(3, $item->itemVendors);
        $this->assertCount(3, $item->itemVendors->pluck('vendor_id')->unique());
    }

    public function test_the_same_vendor_cannot_be_added_twice_to_one_item(): void
    {
        $item = Item::factory()->create();
        $vendor = Vendor::factory()->create();

        ItemVendor::factory()->create([
            'item_id' => $item->id,
            'vendor_id' => $vendor->id,
        ]);

        $this->expectException(QueryException::class);

        ItemVendor::factory()->create([
            'item_id' => $item->id,
            'vendor_id' => $vendor->id,
        ]);
    }

    public function test_one_vendor_can_quote_different_items(): void
    {
        $vendor = Vendor::factory()->create();
        $items = Item::factory()->count(2)->create();

        foreach ($items as $item) {
            ItemVendor::factory()->create([
                'item_id' => $item->id,
                'vendor_id' => $vendor->id,
            ]);
        }

        $this->assertCount(2, $vendor->itemVendors);
    }

    public function test_a_purchase_request_can_have_messages_from_different_users(): void
    {
        $purchaseRequest = PurchaseRequest::factory()->create();
        $users = User::factory()->count(2)->create();

        foreach ($users as $user) {
            PrMessage::factory()->create([
                'purchase_request_id' => $purchaseRequest->id,
                'user_id' => $user->id,
            ]);
        }

        $this->assertCount(2, $purchaseRequest->prMessages);
        $this->assertCount(2, $purchaseRequest->prMessages->pluck('user_id')->unique());
        $this->assertTrue($users[0]->prMessages->first()->user->is($users[0]));
    }

    public function test_deleting_a_purchase_request_cascades_to_items_quotations_and_messages(): void
    {
        $purchaseRequest = PurchaseRequest::factory()->create();
        $item = Item::factory()->create(['purchase_request_id' => $purchaseRequest->id]);
        $quotation = ItemVendor::factory()->create(['item_id' => $item->id]);
        $message = PrMessage::factory()->create(['purchase_request_id' => $purchaseRequest->id]);

        $purchaseRequest->delete();

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        $this->assertDatabaseMissing('item_vendors', ['id' => $quotation->id]);
        $this->assertDatabaseMissing('pr_messages', ['id' => $message->id]);
        $this->assertDatabaseHas('vendors', ['id' => $quotation->vendor_id]);
    }

    public function test_vendor_bank_account_is_encrypted_at_rest_and_decrypted_by_the_model(): void
    {
        $plainText = 'TEST BANK - 000000999 - Example Vendor';
        $vendor = Vendor::factory()->create(['bank_account' => $plainText]);
        $storedValue = DB::table('vendors')->where('id', $vendor->id)->value('bank_account');

        $this->assertNotSame($plainText, $storedValue);
        $this->assertStringNotContainsString('000000999', $storedValue);
        $this->assertSame($plainText, $vendor->fresh()->bank_account);
    }

    public function test_quantity_stock_and_price_retain_the_required_decimal_precision(): void
    {
        $item = Item::factory()->create(['qty' => '12345.678']);
        $quotation = ItemVendor::factory()->create([
            'item_id' => $item->id,
            'price' => '1234567890.12',
            'stock' => '98765.432',
            'last_purchase' => '2026-07-01',
        ]);

        $this->assertSame('12345.678', $item->fresh()->qty);
        $this->assertSame('1234567890.12', $quotation->fresh()->price);
        $this->assertSame('98765.432', $quotation->fresh()->stock);
        $this->assertSame('2026-07-01', $quotation->fresh()->last_purchase->toDateString());
    }

    public function test_department_and_vendor_names_are_unique(): void
    {
        $department = Department::factory()->create();
        $vendor = Vendor::factory()->create();

        try {
            Department::factory()->create(['name' => $department->name]);
            $this->fail('A duplicate department name was accepted.');
        } catch (QueryException) {
            $this->assertDatabaseCount('departments', 1);
        }

        $this->expectException(QueryException::class);
        Vendor::factory()->create(['name' => $vendor->name]);
    }

    public function test_referenced_departments_requesters_message_authors_and_vendors_cannot_be_deleted(): void
    {
        $department = Department::factory()->create();
        $requester = User::factory()->create(['department_id' => $department->id]);
        $purchaseRequest = PurchaseRequest::factory()->create([
            'department_id' => $department->id,
            'requester_id' => $requester->id,
        ]);
        $item = Item::factory()->create(['purchase_request_id' => $purchaseRequest->id]);
        $vendor = Vendor::factory()->create();
        ItemVendor::factory()->create(['item_id' => $item->id, 'vendor_id' => $vendor->id]);
        PrMessage::factory()->create(['purchase_request_id' => $purchaseRequest->id, 'user_id' => $requester->id]);

        foreach ([$department, $requester, $vendor] as $referencedModel) {
            try {
                $referencedModel->delete();
                $this->fail('A referenced model was deleted.');
            } catch (QueryException) {
                $this->assertTrue($referencedModel->fresh()->exists);
            }
        }
    }
}
