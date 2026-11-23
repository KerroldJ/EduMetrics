<?php

use App\Models\EvaluationForm;
use App\Models\EvaluationPeriod;
use App\Models\SchoolYear;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function templateFirstAdmin(): User
{
    test()->seed(DemoAccountSeeder::class);
    SchoolYear::factory()->create(['name' => '2026-2027']);

    return User::where('email', 'admin@edumetric.test')->firstOrFail();
}

function scheduledPeriodData(): array
{
    return ['name' => 'First semester', 'school_year' => '2026-2027', 'opens_at' => now()->subHour()->toIso8601String(), 'closes_at' => now()->addDay()->toIso8601String(), 'minimum_responses' => 3];
}

function independentTemplateData(): array
{
    return ['name' => 'Teaching questionnaire', 'description' => 'Rate each practice.', 'scale_min' => 1, 'scale_max' => 5, 'is_active' => true, 'criteria' => [['prompt' => 'Explains clearly', 'weight' => 1]]];
}

test('administrators create a template first then assign it when creating a period', function () {
    $this->freezeTime();
    $this->actingAs(templateFirstAdmin())->post(route('forms.store'), independentTemplateData())->assertSessionHasNoErrors();
    $form = EvaluationForm::firstOrFail();
    expect($form->criteria->sole()->prompt)->toBe('Explains clearly');
    $this->assertDatabaseCount('evaluation_periods', 0);
    $this->get(route('forms.index'))->assertInertia(fn (Assert $page) => $page->has('forms', 1)->where('forms.0.periods_count', 0)->where('forms.0.is_locked', false));

    $this->post(route('periods.store'), [...scheduledPeriodData(), 'evaluation_form_id' => $form->id])->assertSessionHasNoErrors();
    $period = EvaluationPeriod::firstOrFail();
    expect($period->evaluation_form_id)->toBe($form->id);
    expect($period->status)->toBe('draft');
    $this->get(route('periods.index'))->assertInertia(fn (Assert $page) => $page->where('periods.0.form.id', $form->id)->where('periods.0.form.version', 1));
    $this->post(route('periods.transition', $period), ['action' => 'open'])->assertSessionHasNoErrors();
    expect($period->fresh()->status)->toBe('open');
});

test('period creation requires an existing active template with questions', function (string $case) {
    $this->actingAs(templateFirstAdmin());
    $form = EvaluationForm::factory()->create(['is_active' => $case !== 'retired']);
    if ($case === 'retired') {
        $form->criteria()->create(['prompt' => 'Question', 'weight' => 1, 'position' => 1]);
    }
    $payload = [...scheduledPeriodData(), 'evaluation_form_id' => match ($case) {
        'missing' => null, 'unknown' => 999999, default => $form->id
    }];

    $this->post(route('periods.store'), $payload)->assertSessionHasErrors('evaluation_form_id');
    $this->assertDatabaseCount('evaluation_periods', 0);
})->with(['missing', 'unknown', 'empty', 'retired']);

test('saving a template never assigns it to a period supplied as an extra field', function () {
    $this->actingAs(templateFirstAdmin());
    $period = EvaluationPeriod::factory()->create(['status' => 'open']);
    $originalId = $period->evaluation_form_id;

    $this->post(route('forms.store'), [...independentTemplateData(), 'evaluation_period_id' => $period->id])->assertSessionHasNoErrors();
    $form = EvaluationForm::latest('id')->firstOrFail();
    expect($period->fresh()->evaluation_form_id)->toBe($originalId);
    expect($form->periods()->count())->toBe(0);
    $this->assertDatabaseCount('evaluation_periods', 1);
});

test('new template versions can be prepared before a new period exists', function () {
    $this->actingAs(templateFirstAdmin())->post(route('forms.store'), independentTemplateData())->assertSessionHasNoErrors();
    $original = EvaluationForm::firstOrFail();
    $this->post(route('periods.store'), [...scheduledPeriodData(), 'evaluation_form_id' => $original->id])->assertSessionHasNoErrors();
    $period = EvaluationPeriod::firstOrFail();
    $this->post(route('periods.transition', $period), ['action' => 'open'])->assertSessionHasNoErrors();

    $this->post(route('forms.store'), [...independentTemplateData(), 'source_form_id' => $original->id, 'criteria' => [['prompt' => 'Updated question', 'weight' => 2]]])->assertSessionHasNoErrors();
    $next = EvaluationForm::latest('id')->firstOrFail();
    expect($next->version)->toBe(2);
    expect($next->periods()->count())->toBe(0);
    expect($period->fresh()->evaluation_form_id)->toBe($original->id);
    expect($original->fresh()->criteria->sole()->prompt)->toBe('Explains clearly');
    $this->assertDatabaseCount('evaluation_periods', 1);
});

test('existing unassigned drafts require a template before opening or saving changes', function () {
    $this->actingAs(templateFirstAdmin());
    $period = EvaluationPeriod::factory()->create(['evaluation_form_id' => null]);
    $this->get(route('periods.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('periods.0.form', null));
    $this->post(route('periods.transition', $period), ['action' => 'open'])->assertSessionHasErrors('period');
    $this->put(route('periods.update', $period), scheduledPeriodData())->assertSessionHasErrors('evaluation_form_id');
    $this->post(route('forms.store'), independentTemplateData())->assertSessionHasNoErrors();
    $form = EvaluationForm::firstOrFail();

    $this->put(route('periods.update', $period), [...scheduledPeriodData(), 'evaluation_form_id' => $form->id])->assertSessionHasNoErrors();
    $this->post(route('periods.transition', $period), ['action' => 'open'])->assertSessionHasNoErrors();
    expect($period->fresh()->evaluation_form_id)->toBe($form->id);
    expect($period->fresh()->status)->toBe('open');
});

test('invalid template questions never partially save a standalone template', function () {
    $this->actingAs(templateFirstAdmin())->post(route('forms.store'), [...independentTemplateData(), 'criteria' => []])->assertSessionHasErrors('criteria');
    $this->assertDatabaseCount('evaluation_forms', 0);
    $this->assertDatabaseCount('evaluation_periods', 0);
});

test('template management permission allows preparing templates without period management access', function () {
    templateFirstAdmin();
    $manager = User::factory()->create();
    $manager->givePermissionTo('forms.manage');

    $this->actingAs($manager)->post(route('forms.store'), independentTemplateData())->assertSessionHasNoErrors();
    $form = EvaluationForm::firstOrFail();
    $this->post(route('periods.store'), [...scheduledPeriodData(), 'evaluation_form_id' => $form->id])->assertForbidden();
    $this->assertDatabaseCount('evaluation_periods', 0);
    expect($form->criteria->sole()->prompt)->toBe('Explains clearly');
});

test('opening a period automatically closes the previous one across all schedules and school years', function (string $case) {
    $this->freezeTime();
    $this->actingAs(templateFirstAdmin())->post(route('forms.store'), independentTemplateData())->assertSessionHasNoErrors();
    $form = EvaluationForm::firstOrFail();
    SchoolYear::factory()->create(['name' => '2027-2028']);
    $existing = EvaluationPeriod::factory()->create([
        'evaluation_form_id' => $form->id,
        'school_year' => $case === 'other school year' ? '2027-2028' : '2026-2027',
        'status' => 'open',
        'opens_at' => $case === 'future' ? now()->addDay() : now()->subDays(2),
        'closes_at' => $case === 'expired' ? now()->subDay() : now()->addDays(2),
    ]);
    $draft = EvaluationPeriod::factory()->create(['evaluation_form_id' => $form->id, 'school_year' => '2026-2027', 'status' => 'draft', 'closes_at' => now()->addDay()]);

    $this->post(route('periods.transition', $draft), ['action' => 'open'])
        ->assertSessionHasNoErrors()->assertRedirectToRoute('periods.index');

    expect($draft->fresh()->status)->toBe('open');
    expect($existing->fresh()->status)->toBe('closed');
    expect(EvaluationPeriod::where('status', 'open')->sole()->id)->toBe($draft->id);
})->with(['active', 'future', 'expired', 'other school year']);

test('closing the current period allows the next draft to be opened', function () {
    $this->freezeTime();
    $this->actingAs(templateFirstAdmin())->post(route('forms.store'), independentTemplateData())->assertSessionHasNoErrors();
    $form = EvaluationForm::firstOrFail();
    $existing = EvaluationPeriod::factory()->create(['evaluation_form_id' => $form->id, 'status' => 'open']);
    $draft = EvaluationPeriod::factory()->create(['evaluation_form_id' => $form->id, 'status' => 'draft', 'closes_at' => now()->addDay()]);

    $this->post(route('periods.transition', $existing), ['action' => 'close'])->assertSessionHasNoErrors();
    $this->post(route('periods.transition', $draft), ['action' => 'open'])->assertSessionHasNoErrors();

    expect($existing->fresh()->status)->toBe('closed');
    expect($draft->fresh()->status)->toBe('open');
    expect(EvaluationPeriod::where('status', 'open')->sole()->id)->toBe($draft->id);
});

test('closed and released periods do not prevent a new period from opening', function (string $status) {
    $this->freezeTime();
    $this->actingAs(templateFirstAdmin())->post(route('forms.store'), independentTemplateData())->assertSessionHasNoErrors();
    $form = EvaluationForm::firstOrFail();
    EvaluationPeriod::factory()->create(['evaluation_form_id' => $form->id, 'status' => $status]);
    $draft = EvaluationPeriod::factory()->create(['evaluation_form_id' => $form->id, 'status' => 'draft', 'closes_at' => now()->addDay()]);

    $this->post(route('periods.transition', $draft), ['action' => 'open'])->assertSessionHasNoErrors();

    expect(EvaluationPeriod::where('status', 'open')->sole()->id)->toBe($draft->id);
})->with(['closed', 'released']);

test('invalid new periods leave the current period open', function (string $case) {
    $this->freezeTime();
    $this->actingAs(templateFirstAdmin())->post(route('forms.store'), independentTemplateData())->assertSessionHasNoErrors();
    $form = EvaluationForm::firstOrFail();
    $existing = EvaluationPeriod::factory()->create(['evaluation_form_id' => $form->id, 'status' => 'open']);
    $draft = EvaluationPeriod::factory()->create([
        'evaluation_form_id' => match ($case) {
            'missing template' => null,
            'empty template' => EvaluationForm::factory()->create()->id,
            default => $form->id,
        },
        'status' => 'draft',
        'closes_at' => $case === 'expired' ? now()->subMinute() : now()->addDay(),
    ]);

    $this->post(route('periods.transition', $draft), ['action' => 'open'])->assertSessionHasErrors('period');

    expect($draft->fresh()->status)->toBe('draft');
    expect(EvaluationPeriod::where('status', 'open')->sole()->id)->toBe($existing->id);
})->with(['missing template', 'empty template', 'expired']);

test('opening a new period closes all previously open periods', function () {
    $this->freezeTime();
    $this->actingAs(templateFirstAdmin())->post(route('forms.store'), independentTemplateData())->assertSessionHasNoErrors();
    $form = EvaluationForm::firstOrFail();
    $existing = EvaluationPeriod::factory()->count(2)->create(['evaluation_form_id' => $form->id, 'status' => 'open']);
    $draft = EvaluationPeriod::factory()->create(['evaluation_form_id' => $form->id, 'status' => 'draft', 'closes_at' => now()->addDay()]);

    $this->post(route('periods.transition', $draft), ['action' => 'open'])->assertSessionHasNoErrors();

    expect(EvaluationPeriod::where('status', 'open')->sole()->id)->toBe($draft->id);
    expect(EvaluationPeriod::whereKey($existing->modelKeys())->pluck('status')->all())->toBe(['closed', 'closed']);
});
