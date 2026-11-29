<?php

use App\Models\Business;
use App\Models\Unit;

function dt(array $extra = []): array
{
    return array_replace_recursive([
        'draw' => 3, 'start' => 0, 'length' => 50,
        'search' => ['value' => ''],
        'order' => [['column' => 0, 'dir' => 'asc']],
    ], $extra);
}

it('answers a DataTables request with rows from the current shop only', function () {   // Review Focus 1
    $other = Business::factory()->create();
    Unit::queryForBusiness($other)->create(['business_id' => $other->id, 'name' => 'Foreign unit', 'code' => 'zz']);
    actingInBusiness('owner');
    Unit::create(['name' => 'Metre', 'code' => 'm', 'allows_decimal' => true]);
    Unit::create(['name' => 'Box', 'code' => 'box']);

    $json = $this->getJson('/units?'.http_build_query(dt()))->assertOk()->json();

    expect($json['draw'])->toBe(3)
        ->and($json['recordsTotal'])->toBe(2)
        ->and($json['recordsFiltered'])->toBe(2)
        ->and(collect($json['data'])->pluck('name')->all())->toBe(['Box', 'Metre'])
        ->and(json_encode($json))->not->toContain('Foreign unit');
});

it('searches, sorts descending and pages', function () {
    actingInBusiness('owner');
    foreach (['Alpha', 'Bravo', 'Charlie', 'Delta'] as $i => $n) {
        Unit::create(['name' => $n, 'code' => 'u'.$i]);
    }

    $json = $this->getJson('/units?'.http_build_query(dt(['search' => ['value' => 'a'], 'order' => [['column' => 0, 'dir' => 'desc']], 'start' => 1, 'length' => 2])))->json();

    expect($json['recordsTotal'])->toBe(4)
        ->and($json['recordsFiltered'])->toBe(4)   // every name contains "a"
        ->and(collect($json['data'])->pluck('name')->all())->toBe(['Charlie', 'Bravo']);
});

it('escapes cell text', function () {
    actingInBusiness('owner');
    Unit::create(['name' => '<b>Bold</b>', 'code' => 'bold']);

    expect(json_encode($this->getJson('/units?'.http_build_query(dt()))->json('data.0.name')))->not->toContain('<b>');
});

it('survives tampered requests', function () {   // Review Focus 3
    actingInBusiness('owner');
    foreach (range(1, 120) as $i) {
        Unit::create(['name' => "Unit {$i}", 'code' => "u{$i}"]);
    }

    $json = $this->getJson('/units?'.http_build_query(dt(['length' => 100000, 'start' => 'abc', 'order' => [['column' => 99, 'dir' => 'sideways']]])))->assertOk()->json();
    expect(count($json['data']))->toBe(100);

    $this->getJson('/units?'.http_build_query(['draw' => 1, 'search' => ['value' => '%_\\']]))->assertOk();
});

it('still renders the page for a normal visit', function () {
    actingInBusiness('owner');

    $this->get('/units')->assertOk()->assertSee('data-datatable', false);
});
