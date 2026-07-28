<?php

namespace Tests\Feature;

use App\Livewire\Requester\PurchaseRequests\Create;
use App\Livewire\Requester\PurchaseRequests\Edit;
use App\Livewire\Requester\PurchaseRequests\Index;
use App\Livewire\Requester\PurchaseRequests\Show;
use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\PurchaseRequestOptions;
use App\Support\UserRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RequesterPurchaseRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_requester_routes_require_authentication_and_the_requester_role(): void
    {
        $this->get('/purchase-requests')->assertRedirect('/login');

        $requester = $this->requester();
        $this->actingAs($requester)->get('/purchase-requests')->assertOk();

        $administrator = User::factory()->create([
            'department_id' => null,
            'role' => UserRoles::ADMINISTRATOR,
        ]);

        $this->actingAs($administrator)->get('/purchase-requests')->assertForbidden();

        foreach ([UserRoles::PURCHASING, UserRoles::COST_CONTROL] as $role) {
            $operationalUser = User::factory()->create(['role' => $role]);
            $this->actingAs($operationalUser)->get('/purchase-requests')->assertForbidden();
        }
    }

    public function test_inactive_requester_is_logged_out_of_requester_pages(): void
    {
        $requester = $this->requester();
        $requester->update(['is_active' => false]);

        $this->actingAs($requester)
            ->get('/purchase-requests')
            ->assertRedirect('/login')
            ->assertSessionHas('error', 'Your account is inactive. Please contact an administrator.');

        $this->assertGuest();
    }

    public function test_requester_navigation_is_only_shown_to_requesters(): void
    {
        $requester = $this->requester();
        $administrator = User::factory()->create([
            'department_id' => null,
            'role' => UserRoles::ADMINISTRATOR,
        ]);

        $this->actingAs($requester)
            ->get('/dashboard')
            ->assertSee('Purchase Requests')
            ->assertSee('/purchase-requests', false);

        $this->actingAs($administrator)
            ->get('/dashboard')
            ->assertDontSee('/purchase-requests', false);
    }

    public function test_requester_without_a_department_cannot_open_the_create_page(): void
    {
        $requester = User::factory()->create([
            'department_id' => null,
            'role' => UserRoles::REQUESTER,
        ]);
        $this->actingAs($requester);

        Livewire::test(Create::class)
            ->assertRedirect('/purchase-requests')
            ->assertSessionHas(
                'error',
                'A department must be assigned to your account before you can create a Purchase Request.',
            );
    }

    public function test_requester_can_save_a_multiple_item_draft_with_server_derived_ownership(): void
    {
        $requester = $this->requester();
        $this->actingAs($requester);

        Livewire::test(Create::class)
            ->set('title', '  Guest room linen  ')
            ->set('date_needed', today()->addWeek()->toDateString())
            ->set('priority', PurchaseRequestOptions::URGENT)
            ->set('remarks', '  Needed before occupancy  ')
            ->set('items.0.name', 'Bath towel')
            ->set('items.0.specification', 'White, 700 gsm')
            ->set('items.0.qty', '24.5')
            ->set('items.0.unit', 'piece')
            ->call('addItem')
            ->set('items.1.name', 'Bed sheet')
            ->set('items.1.qty', '12')
            ->set('items.1.unit', 'set')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $purchaseRequest = PurchaseRequest::query()->sole();

        $this->assertSame($requester->id, $purchaseRequest->requester_id);
        $this->assertSame($requester->department_id, $purchaseRequest->department_id);
        $this->assertSame('Guest room linen', $purchaseRequest->title);
        $this->assertSame('Needed before occupancy', $purchaseRequest->remarks);
        $this->assertSame(PurchaseRequestOptions::DRAFT, $purchaseRequest->status);
        $this->assertSame(2, $purchaseRequest->items()->count());
        $this->assertSame('24.500', $purchaseRequest->items()->where('name', 'Bath towel')->sole()->qty);
        $this->assertSame(
            [PurchaseRequestOptions::DRAFT],
            $purchaseRequest->items()->distinct()->pluck('status')->all(),
        );
        $this->assertSame('PR-'.str_pad((string) $purchaseRequest->id, 6, '0', STR_PAD_LEFT), $purchaseRequest->reference());
    }

    public function test_create_validates_request_details_item_count_quantity_and_allowed_values(): void
    {
        $this->actingAs($this->requester());

        Livewire::test(Create::class)
            ->set('title', '   ')
            ->set('date_needed', today()->subDay()->toDateString())
            ->set('priority', 'critical')
            ->set('items.0.name', '')
            ->set('items.0.qty', '0')
            ->set('items.0.unit', '')
            ->call('saveDraft')
            ->assertHasErrors([
                'title' => 'required',
                'date_needed' => 'after_or_equal',
                'priority' => 'in',
                'items.0.name' => 'required',
                'items.0.qty' => 'gt',
                'items.0.unit' => 'required',
            ]);

        Livewire::test(Create::class)
            ->set('items', [])
            ->call('saveDraft')
            ->assertHasErrors(['items' => 'required']);
    }

    public function test_a_purchase_request_cannot_contain_more_than_fifty_items(): void
    {
        $this->actingAs($this->requester());
        $items = array_fill(0, 51, [
            'id' => null,
            'name' => 'Water bottle',
            'specification' => '',
            'qty' => '1',
            'unit' => 'piece',
            'upload' => null,
            'file_path' => null,
            'remove_file' => false,
            'reuse_source_item_id' => null,
            'has_reusable_file' => false,
            'reuse_file' => false,
        ]);

        Livewire::test(Create::class)
            ->set('title', 'Oversized request')
            ->set('date_needed', today()->addDay()->toDateString())
            ->set('items', $items)
            ->call('saveDraft')
            ->assertHasErrors(['items' => 'max']);
    }

    public function test_requester_can_create_and_directly_submit_a_purchase_request(): void
    {
        $requester = $this->requester();
        $this->actingAs($requester);

        Livewire::test(Create::class)
            ->set('title', 'Kitchen supplies')
            ->set('date_needed', today()->addDays(3)->toDateString())
            ->set('items.0.name', 'Chef knife')
            ->set('items.0.qty', '2')
            ->set('items.0.unit', 'piece')
            ->call('submitToPurchasing')
            ->assertHasNoErrors();

        $purchaseRequest = PurchaseRequest::query()->sole();
        $this->assertSame(PurchaseRequestOptions::PENDING_PURCHASING, $purchaseRequest->status);
        $this->assertSame(PurchaseRequestOptions::PENDING_PURCHASING, $purchaseRequest->items()->sole()->status);
    }

    public function test_list_search_and_status_filter_are_scoped_to_the_signed_in_requester(): void
    {
        $requester = $this->requester();
        $other = $this->requester();
        $matching = $this->purchaseRequest($requester, [
            'title' => 'Pool towels',
            'status' => PurchaseRequestOptions::DRAFT,
        ]);
        $this->purchaseRequest($requester, [
            'title' => 'Office paper',
            'status' => PurchaseRequestOptions::PENDING_PURCHASING,
        ]);
        $this->purchaseRequest($other, ['title' => 'Pool towels owned by another user']);
        $this->actingAs($requester);

        Livewire::test(Index::class)
            ->set('search', $matching->reference())
            ->set('status', PurchaseRequestOptions::DRAFT)
            ->assertSee('Pool towels')
            ->assertDontSee('Office paper')
            ->assertDontSee('Pool towels owned by another user');
    }

    public function test_requesters_can_only_view_and_edit_their_own_drafts(): void
    {
        $owner = $this->requester();
        $other = $this->requester();
        $draft = $this->purchaseRequest($owner);
        Item::factory()->for($draft)->create();
        $submitted = $this->purchaseRequest($owner, ['status' => PurchaseRequestOptions::PENDING_PURCHASING]);
        Item::factory()->for($submitted)->create(['status' => PurchaseRequestOptions::PENDING_PURCHASING]);

        $this->actingAs($other)->get(route('purchase-requests.show', $draft))->assertForbidden();
        $this->actingAs($other)->get(route('purchase-requests.edit', $draft))->assertForbidden();
        $this->assertTrue(Gate::forUser($other)->denies('submit', $draft));
        $this->assertTrue(Gate::forUser($other)->denies('delete', $draft));

        $this->actingAs($owner)->get(route('purchase-requests.show', $submitted))->assertOk();
        $this->actingAs($owner)->get(route('purchase-requests.edit', $submitted))->assertForbidden();
    }

    public function test_requester_can_edit_item_rows_and_removed_files_are_cleaned_up(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('purchase-request-items/old-one.pdf', 'old-one');
        Storage::disk('local')->put('purchase-request-items/old-two.pdf', 'old-two');
        $requester = $this->requester();
        $purchaseRequest = $this->purchaseRequest($requester);
        $keptItem = Item::factory()->for($purchaseRequest)->create(['file' => 'purchase-request-items/old-one.pdf']);
        Item::factory()->for($purchaseRequest)->create(['file' => 'purchase-request-items/old-two.pdf']);
        $this->actingAs($requester);

        Livewire::test(Edit::class, ['purchaseRequest' => $purchaseRequest])
            ->set('title', 'Updated draft title')
            ->set('items.0.name', 'Updated item')
            ->set('items.0.specification', 'Updated specification')
            ->set('items.0.qty', '7.25')
            ->set('items.0.unit', 'box')
            ->set('items.0.upload', UploadedFile::fake()->create('replacement.pdf', 100, 'application/pdf'))
            ->call('removeItem', 1)
            ->call('saveDraft')
            ->assertHasNoErrors();

        $purchaseRequest->refresh();
        $this->assertSame('Updated draft title', $purchaseRequest->title);
        $this->assertSame(1, $purchaseRequest->items()->count());
        $savedItem = $purchaseRequest->items()->sole();
        $this->assertSame('Updated item', $savedItem->name);
        $this->assertNotSame('purchase-request-items/old-one.pdf', $savedItem->file);
        Storage::disk('local')->assertExists($savedItem->file);
        Storage::disk('local')->assertMissing('purchase-request-items/old-one.pdf');
        Storage::disk('local')->assertMissing('purchase-request-items/old-two.pdf');
    }

    public function test_tampered_foreign_item_ids_cannot_be_attached_to_a_draft(): void
    {
        $requester = $this->requester();
        $other = $this->requester();
        $draft = $this->purchaseRequest($requester);
        Item::factory()->for($draft)->create();
        $foreignRequest = $this->purchaseRequest($other);
        $foreignItem = Item::factory()->for($foreignRequest)->create();
        $this->actingAs($requester);

        Livewire::test(Edit::class, ['purchaseRequest' => $draft])
            ->set('items.0.id', $foreignItem->id)
            ->call('saveDraft')
            ->assertForbidden();

        $this->assertSame($foreignRequest->id, $foreignItem->fresh()->purchase_request_id);
    }

    public function test_requester_can_add_and_remove_items_while_editing_a_draft(): void
    {
        $requester = $this->requester();
        $draft = $this->purchaseRequest($requester);
        $first = Item::factory()->for($draft)->create(['name' => 'Keep me']);
        Item::factory()->for($draft)->create(['name' => 'Remove me']);
        $this->actingAs($requester);

        Livewire::test(Edit::class, ['purchaseRequest' => $draft])
            ->call('removeItem', 1)
            ->call('addItem')
            ->set('items.1.name', 'New item')
            ->set('items.1.qty', '3.125')
            ->set('items.1.unit', 'box')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertSame([$first->id], $draft->items()->where('name', 'Keep me')->pluck('id')->all());
        $this->assertDatabaseMissing('items', ['purchase_request_id' => $draft->id, 'name' => 'Remove me']);
        $this->assertDatabaseHas('items', [
            'purchase_request_id' => $draft->id,
            'name' => 'New item',
            'qty' => '3.125',
        ]);
    }

    public function test_a_draft_can_be_submitted_once_and_all_item_statuses_are_updated(): void
    {
        $requester = $this->requester();
        $draft = $this->purchaseRequest($requester);
        Item::factory()->count(2)->for($draft)->create();
        $this->actingAs($requester);

        Livewire::test(Show::class, ['purchaseRequest' => $draft])
            ->call('submitToPurchasing')
            ->assertRedirect(route('purchase-requests.show', $draft));

        $this->assertSame(PurchaseRequestOptions::PENDING_PURCHASING, $draft->fresh()->status);
        $this->assertSame(
            [PurchaseRequestOptions::PENDING_PURCHASING],
            $draft->items()->distinct()->pluck('status')->all(),
        );

        $purchaseRequestCount = PurchaseRequest::query()->count();
        $itemCount = Item::query()->count();

        Livewire::test(Show::class, ['purchaseRequest' => $draft->fresh()])
            ->call('submitToPurchasing')
            ->assertSessionHas('error', 'This Purchase Request has already been submitted.');

        $this->assertSame($purchaseRequestCount, PurchaseRequest::query()->count());
        $this->assertSame($itemCount, Item::query()->count());
    }

    public function test_only_a_draft_can_be_deleted_and_its_private_files_are_removed(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('purchase-request-items/delete-me.pdf', 'file');
        $requester = $this->requester();
        $draft = $this->purchaseRequest($requester);
        Item::factory()->for($draft)->create(['file' => 'purchase-request-items/delete-me.pdf']);
        $this->actingAs($requester);

        Livewire::test(Show::class, ['purchaseRequest' => $draft])
            ->call('deleteDraft')
            ->assertRedirect('/purchase-requests');

        $this->assertDatabaseMissing('purchase_requests', ['id' => $draft->id]);
        $this->assertDatabaseMissing('items', ['purchase_request_id' => $draft->id]);
        Storage::disk('local')->assertMissing('purchase-request-items/delete-me.pdf');

        $submitted = $this->purchaseRequest($requester, ['status' => PurchaseRequestOptions::PENDING_PURCHASING]);
        Item::factory()->for($submitted)->create(['status' => PurchaseRequestOptions::PENDING_PURCHASING]);

        Livewire::test(Show::class, ['purchaseRequest' => $submitted])
            ->call('deleteDraft')
            ->assertForbidden();

        $this->assertDatabaseHas('purchase_requests', ['id' => $submitted->id]);
    }

    public function test_supporting_file_uploads_are_private_and_restricted_by_type_and_size(): void
    {
        Storage::fake('local');
        $requester = $this->requester();
        $this->actingAs($requester);

        Livewire::test(Create::class)
            ->set('title', 'Request with file')
            ->set('date_needed', today()->addDay()->toDateString())
            ->set('items.0.name', 'Custom sign')
            ->set('items.0.qty', '1')
            ->set('items.0.unit', 'piece')
            ->set('items.0.upload', UploadedFile::fake()->create('drawing.pdf', 100, 'application/pdf'))
            ->call('saveDraft')
            ->assertHasNoErrors();

        $item = Item::query()->sole();
        Storage::disk('local')->assertExists($item->file);
        $this->assertStringStartsWith('purchase-request-items/', $item->file);

        Livewire::test(Create::class)
            ->set('title', 'Bad file type')
            ->set('date_needed', today()->addDay()->toDateString())
            ->set('items.0.name', 'Unsafe file')
            ->set('items.0.qty', '1')
            ->set('items.0.unit', 'piece')
            ->set('items.0.upload', UploadedFile::fake()->create('payload.exe', 100, 'application/x-msdownload'))
            ->call('saveDraft')
            ->assertHasErrors(['items.0.upload']);

        Livewire::test(Create::class)
            ->set('title', 'Oversized file')
            ->set('date_needed', today()->addDay()->toDateString())
            ->set('items.0.name', 'Large drawing')
            ->set('items.0.qty', '1')
            ->set('items.0.unit', 'piece')
            ->set('items.0.upload', UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf'))
            ->call('saveDraft')
            ->assertHasErrors(['items.0.upload' => 'max']);
    }

    public function test_supporting_file_download_requires_ownership_and_an_existing_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('purchase-request-items/quotation.pdf', 'quotation');
        $owner = $this->requester();
        $other = $this->requester();
        $purchaseRequest = $this->purchaseRequest($owner);
        $item = Item::factory()->for($purchaseRequest)->create(['file' => 'purchase-request-items/quotation.pdf']);

        $this->actingAs($owner)
            ->get(route('purchase-requests.items.file', $item))
            ->assertOk()
            ->assertDownload('supporting-file.pdf');

        $this->actingAs($other)
            ->get(route('purchase-requests.items.file', $item))
            ->assertForbidden();

        Storage::disk('local')->delete($item->file);
        $this->actingAs($owner)
            ->get(route('purchase-requests.items.file', $item))
            ->assertNotFound();
    }

    public function test_item_suggestions_are_private_unique_recent_and_exclude_the_edited_request(): void
    {
        $requester = $this->requester();
        $other = $this->requester();
        $oldRequest = $this->purchaseRequest($requester);
        Item::factory()->for($oldRequest)->create([
            'name' => 'Bath Towel',
            'specification' => 'Old specification',
            'created_at' => now()->subDays(2),
        ]);
        Item::factory()->for($oldRequest)->create([
            'name' => ' bath towel ',
            'specification' => 'Newest specification',
            'created_at' => now()->subDay(),
        ]);
        $otherRequest = $this->purchaseRequest($other);
        Item::factory()->for($otherRequest)->create(['name' => 'Bath towel private']);
        $currentDraft = $this->purchaseRequest($requester);
        Item::factory()->for($currentDraft)->create(['name' => 'Bath towel current']);
        $this->actingAs($requester);

        $component = Livewire::test(Edit::class, ['purchaseRequest' => $currentDraft])
            ->set('items.0.name', 'b')
            ->call('loadSuggestions', 0);

        $this->assertSame([], $component->get('suggestions.0'));

        $component->set('items.0.name', 'bath')->call('loadSuggestions', 0);
        $suggestions = $component->get('suggestions.0');

        $this->assertCount(1, $suggestions);
        $this->assertSame(' bath towel ', $suggestions[0]['name']);
        $this->assertSame('Newest specification', $suggestions[0]['specification']);
    }

    public function test_selecting_a_previous_item_autofills_fields_and_can_copy_its_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('purchase-request-items/source.pdf', 'source contents');
        $requester = $this->requester();
        $sourceRequest = $this->purchaseRequest($requester);
        $source = Item::factory()->for($sourceRequest)->create([
            'name' => 'Coffee beans',
            'specification' => 'Arabica, medium roast',
            'qty' => '8.500',
            'unit' => 'kilogram',
            'file' => 'purchase-request-items/source.pdf',
        ]);
        $this->actingAs($requester);

        $component = Livewire::test(Create::class)
            ->call('selectSuggestion', 0, $source->id);

        $this->assertSame('Coffee beans', $component->get('items.0.name'));
        $this->assertSame('Arabica, medium roast', $component->get('items.0.specification'));
        $this->assertSame('kilogram', $component->get('items.0.unit'));

        $component
            ->set('title', 'Reuse coffee item')
            ->set('date_needed', today()->addDay()->toDateString())
            ->set('items.0.reuse_file', true)
            ->call('saveDraft')
            ->assertHasNoErrors();

        $copied = Item::query()->whereKeyNot($source->id)->sole();
        $this->assertNotSame($source->file, $copied->file);
        Storage::disk('local')->assertExists($source->file);
        Storage::disk('local')->assertExists($copied->file);
        $this->assertSame(
            Storage::disk('local')->get($source->file),
            Storage::disk('local')->get($copied->file),
        );

        $copiedRequest = $copied->purchaseRequest;
        Livewire::test(Show::class, ['purchaseRequest' => $copiedRequest])
            ->call('deleteDraft')
            ->assertRedirect('/purchase-requests');

        Storage::disk('local')->assertExists($source->file);
        Storage::disk('local')->assertMissing($copied->file);
    }

    public function test_a_requester_cannot_select_another_users_item_as_a_reuse_source(): void
    {
        $requester = $this->requester();
        $other = $this->requester();
        $otherRequest = $this->purchaseRequest($other);
        $foreignItem = Item::factory()->for($otherRequest)->create();
        $this->actingAs($requester);

        Livewire::test(Create::class)
            ->call('selectSuggestion', 0, $foreignItem->id)
            ->assertNotFound();
    }

    public function test_public_registration_remains_unavailable(): void
    {
        $this->get('/register')->assertNotFound();
    }

    private function requester(): User
    {
        return User::factory()->create([
            'role' => UserRoles::REQUESTER,
            'is_active' => true,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function purchaseRequest(User $requester, array $attributes = []): PurchaseRequest
    {
        return PurchaseRequest::factory()->create(array_merge([
            'department_id' => $requester->department_id,
            'requester_id' => $requester->id,
            'date_needed' => today()->addWeek(),
            'status' => PurchaseRequestOptions::DRAFT,
        ], $attributes));
    }
}
