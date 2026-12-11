<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SignatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(User::SignatureDisk);
    }

    public function test_a_new_signature_replaces_the_previous_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('signature.update'), ['signature' => UploadedFile::fake()->image('firma.png')])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));
        $previousPath = $user->refresh()->signature_path;
        Storage::disk(User::SignatureDisk)->assertExists((string) $previousPath);

        $this->post(route('signature.update'), ['signature' => UploadedFile::fake()->image('firma-nueva.jpg')])
            ->assertSessionHasNoErrors();

        Storage::disk(User::SignatureDisk)->assertMissing((string) $previousPath);
        Storage::disk(User::SignatureDisk)->assertExists((string) $user->refresh()->signature_path);
    }

    public function test_the_signature_must_be_an_image(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('signature.update'), ['signature' => UploadedFile::fake()->create('firma.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors(['signature' => 'La firma debe ser una imagen PNG o JPG.']);

        $this->assertNull($user->refresh()->signature_path);
    }

    public function test_each_one_only_sees_their_own_signature(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('signature.update'), ['signature' => UploadedFile::fake()->image('firma.png')]);

        $this->get(route('signature.show'))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('signature.show'))->assertNotFound();
    }

    public function test_the_signature_can_be_removed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('signature.update'), ['signature' => UploadedFile::fake()->image('firma.png')]);
        $path = (string) $user->refresh()->signature_path;

        $this->delete(route('signature.destroy'))->assertRedirect(route('profile.edit'));

        $this->assertNull($user->refresh()->signature_path);
        Storage::disk(User::SignatureDisk)->assertMissing($path);
    }
}
