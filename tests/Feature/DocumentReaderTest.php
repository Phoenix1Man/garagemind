<?php

use App\Ai\Agents\WorkOrderDiagnostician;
use App\Ai\Agents\WorkshopAssistant;
use App\Ai\DocumentReader;
use App\Jobs\AnalyzeWorkOrder;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test("le texte d'un PDF numérique est extrait", function () {
    $document = (new DocumentReader)->read(base_path('tests/fixtures/rapport-obd-208.pdf'));

    expect($document['format'])->toBe('pdf-texte')
        ->and($document['text'])->toContain('Compteur de rates cylindre 2 : 47')
        ->and($document['images'])->toBeEmpty();
});

test('une photo est réduite à 1200 pixels', function () {
    $document = (new DocumentReader)->read(base_path('tests/fixtures/photo-tableau-de-bord.jpg'));
    [$width, $height] = getimagesizefromstring(base64_decode($document['images'][0]));

    expect($document['format'])->toBe('image')
        ->and(max($width, $height))->toBe(DocumentReader::IMAGE_MAX);
});

test('un PDF scanné est converti en image', function () {
    $document = (new DocumentReader)->read(base_path('tests/fixtures/rapport-scanne-clio.pdf'));

    expect($document['format'])->toBe('pdf-scanne')
        ->and($document['images'])->toHaveCount(1);
})->skip(fn () => Process::run([config('services.poppler.pdftoppm'), '-v'])->failed(), "Poppler n'est pas installé");

test('le texte du document joint est envoyé au modèle', function () {
    Storage::fake('local');
    Storage::put('work-order-documents/rapport.pdf', file_get_contents(base_path('tests/fixtures/rapport-obd-208.pdf')));
    WorkOrderDiagnostician::fake([['confidence' => 90, 'probable_causes' => ['Bobine'], 'checks' => ['Permuter'], 'summary' => 'Bobine du cylindre 2.']]);
    WorkshopAssistant::fake();
    $workOrder = WorkOrder::factory()->create(['attachment_path' => 'work-order-documents/rapport.pdf']);

    (new AnalyzeWorkOrder($workOrder))->handle();

    WorkOrderDiagnostician::assertPrompted(fn ($prompt) => $prompt->contains('Compteur de rates cylindre 2 : 47'));
});

test('une photo jointe est envoyée au modèle comme image', function () {
    Storage::fake('local');
    Storage::put('work-order-documents/photo.jpg', file_get_contents(base_path('tests/fixtures/photo-tableau-de-bord.jpg')));
    WorkOrderDiagnostician::fake([['confidence' => 60, 'probable_causes' => ['Huile'], 'checks' => ['Niveau'], 'summary' => 'Pression insuffisante.']]);
    WorkshopAssistant::fake();
    $workOrder = WorkOrder::factory()->create(['attachment_path' => 'work-order-documents/photo.jpg']);

    (new AnalyzeWorkOrder($workOrder))->handle();

    WorkOrderDiagnostician::assertPrompted(fn ($prompt) => $prompt->contains('joint en image')
        && count($prompt->attachments) === 1);
});

test('le personnel peut joindre un PDF, stocké hors du dossier public', function () {
    Storage::fake('local');
    $workOrder = WorkOrder::factory()->create();

    $this->actingAs(User::factory()->mechanic()->create())
        ->post(route('work-orders.attachment', $workOrder), ['attachment' => UploadedFile::fake()->create('rapport.pdf', 100, 'application/pdf')])
        ->assertSessionHasNoErrors();

    $workOrder->refresh();
    expect($workOrder->attachment_name)->toBe('rapport.pdf');
    Storage::disk('local')->assertExists($workOrder->attachment_path);
});

test('un fichier Word est refusé', function () {
    $workOrder = WorkOrder::factory()->create();

    $this->actingAs(User::factory()->mechanic()->create())
        ->post(route('work-orders.attachment', $workOrder), ['attachment' => UploadedFile::fake()->create('rapport.docx', 50)])
        ->assertSessionHasErrors('attachment');
});

test('un client ne peut pas joindre de document', function () {
    $workOrder = WorkOrder::factory()->create();

    $this->actingAs(User::factory()->customer()->create())
        ->post(route('work-orders.attachment', $workOrder), ['attachment' => UploadedFile::fake()->create('rapport.pdf', 100, 'application/pdf')])
        ->assertForbidden();
});
